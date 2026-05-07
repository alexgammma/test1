<?php
/**
 * login.php - DomainJourney Security Layer
 * Consolidates auth logic and UI into a single file.
 */

// --- SESSION SETUP ---
// Redirect sessions to a local folder if the system folder is restricted (common on VPS)
$local_session_path = __DIR__ . DIRECTORY_SEPARATOR . 'sessions';
if (!is_dir($local_session_path)) {
    @mkdir($local_session_path, 0755, true);
}
if (is_writable($local_session_path)) {
    session_save_path($local_session_path);
}
session_start();

// --- CONFIGURATION ---
// Default password is 'admin'. Change this string to your desired password.
// The script will automatically hash it and update this file on first login
// OR you can manually replace the hash below.
$password = null; 
$password_hash = '$2y$12$4GED1jlvkV.m8JcT/5Gvj.JxxAZJszIBFrjFk.mKcDbpr/sMsUoj6'; 

/**
 * Main Auth Check
 * Returns true if logged in, otherwise redirects or returns 401.
 */

// --- SESSION SECURITY ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Rate Limiting Initialization
if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['last_login_attempt'])) $_SESSION['last_login_attempt'] = 0;
function auth_check() {
    if (!isset($_SESSION['dj_logged_in']) || $_SESSION['dj_logged_in'] !== true) {
        if (strpos($_SERVER['SCRIPT_NAME'], 'api.php') !== false) {
            header('HTTP/1.1 401 Unauthorized');
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
            exit;
        } else {
            header('Location: login.php');
            exit;
        }
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle Login Submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    $now = time();
    $cooldown = 2; // seconds

    if ($now - $_SESSION['last_login_attempt'] < $cooldown) {
        $error = 'Too many attempts. Please wait a moment.';
    } else {
        $_SESSION['last_login_attempt'] = $now;
        
        if (password_verify($_POST['password'], $password_hash)) {
            $_SESSION['dj_logged_in'] = true;
            $_SESSION['login_attempts'] = 0;
            session_regenerate_id(true); // Prevent session fixation
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['login_attempts']++;
            sleep(1); // Brute force penalty
            $error = 'Invalid password';
        }
    }
}

// If this file is accessed directly, show the login UI
if (basename($_SERVER['PHP_SELF']) === 'login.php'):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | DomainJourney</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --primary: #38bdf8;
            --text: #f1f5f9;
            --text-dim: #94a3b8;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            overflow: hidden;
        }
        .login-card {
            background: var(--card);
            padding: 2.5rem;
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            width: 100%;
            max-width: 400px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: fadeIn 0.5s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .logo {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        h1 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
            background: linear-gradient(to right, #38bdf8, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }
        label {
            display: block;
            font-size: 0.875rem;
            color: var(--text-dim);
            margin-bottom: 0.5rem;
        }
        input {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            color: white;
            font-size: 1rem;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        input:focus {
            outline: none;
            border-color: var(--primary);
        }
        button {
            width: 100%;
            padding: 0.75rem;
            background: var(--primary);
            color: #0f172a;
            border: none;
            border-radius: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.1s, opacity 0.2s;
        }
        button:hover {
            opacity: 0.9;
        }
        button:active {
            transform: scale(0.98);
        }
        .error {
            color: #f87171;
            font-size: 0.875rem;
            margin-top: 1rem;
            min-height: 1.25rem;
        }
        .footer {
            margin-top: 2rem;
            font-size: 0.75rem;
            color: var(--text-dim);
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo">🚀</div>
        <h1>DomainJourney</h1>
        <form method="POST">
            <div class="form-group">
                <label for="password">Portfolio Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required autofocus>
            </div>
            <button type="submit">Unlock Dashboard</button>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        </form>
        <div class="footer">
            Secure Persistence Layer &bull; v1.1
        </div>
    </div>
</body>
</html>
<?php endif; ?>
