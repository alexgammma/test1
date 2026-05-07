<?php require_once 'login.php'; auth_check(); ?>
<?php
/**
 * api.php - DomainJourney Persistence Engine
 * Handles CRUD operations via JSON storage with auto-initialization.
 */

$storageFile = 'storage.json';

// Auto-initialize storage if it doesn't exist
if (!file_exists($storageFile)) {
    $defaultData = [
        'domains' => [],
        'aliases' => [],
        'settings' => [
            'theme' => 'dark',
            'sidebarCollapsed' => false
        ]
    ];
    file_put_contents($storageFile, json_serialize($defaultData));
    chmod($storageFile, 0664);
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // If RDAP proxy is requested
    if (isset($_GET['rdap'])) {
        $domain = filter_var($_GET['rdap'], FILTER_SANITIZE_URL);
        if (!$domain) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid domain']);
            exit;
        }

        $result = fetch_rdap($domain);
        if ($result) {
            echo $result;
        } else {
            http_response_code(502);
            echo json_encode(['status' => 'error', 'message' => 'RDAP fetch failed']);
        }
        exit;
    }

    // Read and return the current state
    echo file_get_contents($storageFile);
    exit;
}

if ($method === 'POST') {
    // CSRF Validation
    $allHeaders = getallheaders();
    $csrfToken = $allHeaders['X-CSRF-Token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$csrfToken || $csrfToken !== ($_SESSION['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'CSRF validation failed']);
        exit;
    }

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if ($data !== null) {
        // Handle specific actions
        if (isset($data['action'])) {
            if ($data['action'] === 'changePassword') {
                $current = $data['current'] ?? '';
                $new = $data['new'] ?? '';

                if (!$current || !$new) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'Missing password data']);
                    exit;
                }

                require_once 'login.php';
                // Note: The $password_hash variable is global from login.php
                if (password_verify($current, $password_hash)) {
                    $newHash = password_hash($new, PASSWORD_DEFAULT);
                    $loginFile = 'login.php';
                    $loginContent = file_get_contents($loginFile);
                    
                    // Update the hash in the file using a callback to avoid '$' backreference issues
                    $newContent = preg_replace_callback(
                        '/\$password_hash\s*=\s*\'.*?\'\s*;/',
                        function($matches) use ($newHash) {
                            return "\$password_hash = '$newHash';";
                        },
                        $loginContent
                    );
                    
                    // Also clear the plaintext password if it exists
                    $newContent = preg_replace(
                        '/\$password\s*=\s*[\'"].*?[\'"]\s*;/',
                        "\$password = null;",
                        $newContent
                    );

                    if (file_put_contents($loginFile, $newContent)) {
                        echo json_encode(['status' => 'success', 'message' => 'Password updated successfully']);
                    } else {
                        http_response_code(500);
                        echo json_encode(['status' => 'error', 'message' => 'Failed to write to login.php']);
                    }
                } else {
                    http_response_code(401);
                    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Incorrect current password']);
                }
                exit;
            }
        }

        // --- Schema Validation ---
        // Basic check to ensure we aren't overwriting with malformed data
        if (!isset($data['domains']) || !isset($data['settings'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid data schema: Missing root components']);
            exit;
        }

        // Default behavior: save entire state
        if (file_put_contents($storageFile, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX)) {
            echo json_encode(['status' => 'success', 'message' => 'Data saved successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to write to file']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data']);
    }
    exit;
}

/**
 * Fetch RDAP data for a domain
 */
function fetch_rdap($domain) {
    $tld = pathinfo($domain, PATHINFO_EXTENSION);
    $urls = [];

    // 1. Direct Registry Mapping for speed/reliability
    if ($tld === 'info') $urls[] = "https://rdap.afilias.net/rdap/domain/" . urlencode($domain);
    if ($tld === 'io') $urls[] = "https://rdap.nic.io/domain/" . urlencode($domain);
    if ($tld === 'co') $urls[] = "https://rdap.nic.co/domain/" . urlencode($domain);
    if (in_array($tld, ['com', 'net'])) $urls[] = "https://rdap.verisign-grs.com/v1/domain/" . urlencode($domain);
    
    // 2. Standard Redirectors
    $urls[] = "https://rdap.org/domain/" . urlencode($domain);
    $urls[] = "https://rdap-bootstrap.com/domain/" . urlencode($domain);
    
    $mh = curl_multi_init();
    $handles = [];

    foreach ($urls as $url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/rdap+json, application/json']);
        curl_multi_add_handle($mh, $ch);
        $handles[] = $ch;
    }

    $active = null;
    $finalResult = false;

    do {
        $mrc = curl_multi_exec($mh, $active);
        while ($info = curl_multi_info_read($mh)) {
            $ch = $info['handle'];
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $content = curl_multi_getcontent($ch);
            
            if ($httpCode === 200 && !empty($content)) {
                // Quick validation that it's a domain object
                $check = json_decode($content, true);
                if ($check && isset($check['objectClassName']) && $check['objectClassName'] === 'domain') {
                    $finalResult = $content;
                    break 2; // Found a valid result, stop all others
                }
            }
        }
        curl_multi_select($mh);
    } while ($active && $mrc == CURLM_OK);

    // Cleanup all handles
    foreach ($handles as $ch) {
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);

    return $finalResult;
}

/**
 * Custom serialize to handle initial creation
 */
function json_serialize($data) {
    return json_encode($data, JSON_PRETTY_PRINT);
}
