<?php require_once 'login.php'; auth_check(); ?>
<?php
/**
 * index.php - DomainJourney Main Interface
 * Bootstraps server data and handles the application dashboard.
 */

$storageFile = 'storage.json';
$serverData = 'null';

if (file_exists($storageFile)) {
    $content = trim(file_get_contents($storageFile));
    if ($content !== '') {
        $serverData = $content;
    }
}
?>
<script>window.DJ_CSRF_TOKEN = '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';</script>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="favicon.png">
<title>DomainJourney | Portfolio Ledger</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
[x-cloak]{display:none !important}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#f5f6fa;--bg2:#ffffff;--bg3:#f0f1f5;--bg4:#e8e9ed;
  --txt:#1a1d26;--txt2:#5a5f72;--txt3:#8a8fa2;
  --bdr:#d8dae2;--bdr2:#e4e6ec;
  --accent:#6366f1;--accent2:#818cf8;--accentBg:rgba(99,102,241,.08);
  --green:#10b981;--greenBg:rgba(16,185,129,.1);
  --amber:#f59e0b;--amberBg:rgba(245,158,11,.1);
  --red:#ef4444;--redBg:rgba(239,68,68,.1);
  --blue:#3b82f6;--blueBg:rgba(59,130,246,.1);
  --purple:#8b5cf6;--purpleBg:rgba(139,92,246,.1);
  --cyan:#06b6d4;--cyanBg:rgba(6,182,212,.1);
  --gold:#c8a84e;--goldBg:rgba(200,168,78,.1);
  --shadow:0 1px 3px rgba(0,0,0,.06),0 1px 2px rgba(0,0,0,.04);
  --shadow2:0 4px 12px rgba(0,0,0,.08);--shadow3:0 12px 40px rgba(0,0,0,.15);
  --r:8px;--r2:12px;--tr:all .2s ease;--mono:'IBM Plex Mono',monospace;
  --sidebar-w:210px;--sidebar-collapsed-w:68px;--header-h:60px;
  /* Signature Stage Colors */
  --color-inbox: #3b82f6; --color-journey: #8b5cf6; --color-archive: #10b981; --color-trash: #ef4444;
}
[data-palette="emerald"] { --accent: #10b981; --accent2: #34d399; --accentBg: rgba(16,185,129,.1); }
[data-palette="rose"] { --accent: #f43f5e; --accent2: #fb7185; --accentBg: rgba(244,63,94,.1); }
[data-palette="amber"] { --accent: #f59e0b; --accent2: #fbbf24; --accentBg: rgba(245,158,11,.1); }
[data-palette="cyan"] { --accent: #06b6d4; --accent2: #22d3ee; --accentBg: rgba(6,182,212,.1); }
[data-palette="violet"] { --accent: #8b5cf6; --accent2: #a78bfa; --accentBg: rgba(139,92,246,.1); }
[data-palette="indigo"] { --accent: #6366f1; --accent2: #818cf8; --accentBg: rgba(99,102,241,.1); }

[data-theme="dark"]{
  --bg:#0a0f1c;--bg2:#111827;--bg3:#1a2234;--bg4:#1e293b;
  --txt:#f3f4f6;--txt2:#9ca3af;--txt3:#64748b;
  --bdr:#374151;--bdr2:#1f293b;
  --shadow:0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
  --shadow2:0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
  --shadow3:0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
  --accentBg:rgba(59,130,246,.15);--greenBg:rgba(34,197,94,.15);--amberBg:rgba(245,158,11,.15);
  --redBg:rgba(239,68,68,.15);--blueBg:rgba(59,130,246,.15);--purpleBg:rgba(168,85,247,.15);--cyanBg:rgba(6,182,212,.15);--goldBg:rgba(200,168,78,.15);
}
html{font-size:14px;overflow-x:hidden !important;width:100% !important;max-width:100vw !important}
body{font-family:'Inter',-apple-system,system-ui,sans-serif;background:var(--bg);color:var(--txt);line-height:1.5;transition:var(--tr);min-height:100vh;overflow-x:hidden !important;width:100% !important;max-width:100vw !important}
button{font-family:inherit;cursor:pointer;border:none;background:none;color:inherit;font-size:inherit}
input,select,textarea{font-family:inherit;font-size:inherit;color:var(--txt);background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r);padding:7px 12px;outline:none;transition:var(--tr)}
input::placeholder,textarea::placeholder{color:var(--txt3);opacity:.6}
input:focus,select:focus,textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accentBg)}
a{color:var(--accent);text-decoration:none}
.app{display:flex;min-height:100vh;max-width:100vw !important;width:100% !important;overflow-x:hidden !important}

/* HEADER */
.header{display:flex;align-items:center;gap:35px;padding:0 24px;background:var(--bg2);border-bottom:1px solid var(--bdr);height:var(--header-h);position:fixed;top:0;right:0;left:0;z-index:5000;transition:var(--tr)}
.header .logo{font-weight:800;font-size:1.15rem;color:var(--accent);white-space:nowrap;letter-spacing:-.5px;display:flex;align-items:center;gap:8px}
.header .search-box{flex:1;max-width:400px;position:relative}
.header .search-box input{width:100%;padding:8px 12px 8px 36px;border-radius:24px;background:var(--bg3);border:1px solid transparent;font-size:.88rem}
.header .search-box input:focus{background:var(--bg2);border-color:var(--accent)}
.header .search-box::before{content:"🔍";position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:.9rem;opacity:.5}
.header-actions{display:flex;align-items:center;gap:8px;margin-left:auto}

/* SIDEBAR */
.sidebar{width:var(--sidebar-w);background:var(--bg2);border-right:1px solid var(--bdr);position:fixed;top:var(--header-h);bottom:0;left:0;z-index:90;display:flex;flex-direction:column;padding:16px 12px;transition:var(--tr);overflow-x:hidden}
.sidebar.collapsed{width:var(--sidebar-collapsed-w)}
.sidebar .snav{display:flex;align-items:center;gap:12px;padding:10px 14px;font-weight:600;font-size:.88rem;color:var(--txt2);border-radius:var(--r);cursor:pointer;transition:var(--tr);white-space:nowrap;margin-bottom:2px}
.sidebar.collapsed .snav{justify-content:center;padding:10px 0;gap:0}
.sidebar .snav:hover{color:var(--txt);background:var(--bg3)}
.sidebar .snav.active{color:var(--accent);background:var(--accentBg)}
.sidebar .snav .icon{font-size:1.2rem;width:24px;display:flex;justify-content:center}
.sidebar .snav .label{transition:opacity .2s ease}
.sidebar.collapsed .snav .label{display:none;pointer-events:none}
.sidebar .snav .badge{margin-left:auto;display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:10px;font-size:.7rem;font-weight:700;background:var(--bg3);color:var(--txt3);transition:var(--tr)}
.sidebar.collapsed .snav .badge{display:none}
.sidebar .snav.active .badge{background:var(--accent);color:#fff}

/* MAIN CONTENT */
.content{flex:1;height:calc(100vh - var(--header-h));margin-top:var(--header-h);margin-left:var(--sidebar-w);min-width:0;transition:var(--tr);overflow:hidden;position:relative}
.sidebar.collapsed + .content{margin-left:var(--sidebar-collapsed-w)}
.main{height:100%;display:grid;grid-template-rows:auto 1fr;overflow:hidden}
.btn-ghost{background:none;border:none;color:var(--txt3);font-weight:600}.btn-ghost:hover{color:var(--txt);background:var(--bg3)}
.col-vis-menu{position:absolute;top:100%;right:0;background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r);padding:12px;box-shadow:var(--shadow3);z-index:6000;min-width:180px;display:flex;flex-direction:column;gap:6px}
.col-vis-menu label{display:flex;align-items:center;gap:10px;font-size:.82rem;font-weight:600;cursor:pointer;padding:4px 8px;border-radius:4px;transition:var(--tr)}
.col-vis-menu label:hover{background:var(--bg3)}
.col-vis-menu input{width:auto;cursor:pointer}

/* STATS */
.summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:6px;margin-bottom:12px}
.stat-card{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r2);padding:18px 20px;cursor:pointer;transition:all .3s cubic-bezier(0.4, 0, 0.2, 1);box-shadow:var(--shadow);position:relative;overflow:hidden;user-select:none}
.stat-card:hover{border-color:var(--bdr2);transform:translateY(-2.5px);box-shadow:var(--shadow2)}
.stat-card:active{transform:translateY(0)}
.stat-card .label{font-size:.70rem;text-transform:uppercase;letter-spacing:.8px;color:var(--txt3);font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:4px}
.stat-card .value{font-size:1.8rem;font-weight:800;letter-spacing:-.5px;line-height:1;color:var(--txt);transition:color .2s ease}
.stat-card .sub{font-size:.8rem;color:var(--txt3);margin-top:6px;display:flex;align-items:center;gap:4px}
.summary .stat-card{padding:12px 16px;border-radius:var(--r2)}
.summary .stat-card .label{font-size:.65rem;margin-bottom:3px}
.summary .stat-card .value{font-size:1.4rem}
.summary .stat-card .sub{font-size:.72rem;margin-top:4px}

/* Card Bottom Bar Indicator */
/* SUMMARY CARDS */
.stat-card { 
  display: flex !important; flex-direction: column; align-items: center; justify-content: center; text-align: center; 
  padding: 12px; position: relative; min-height: 85px; transition: var(--tr);
}
.stat-card.split-card { flex-direction: row !important; align-items: stretch !important; padding: 0 !important; }
.stat-card.quad-card { display: grid !important; padding: 0 !important; }

.stat-card .label { margin-bottom: 2px; width: 100%; display: flex; justify-content: center; }
.stat-card .value { width: 100%; }
.stat-card .sub { display: flex; align-items: center; justify-content: center; width: 100%; margin-top: 4px; }

.split-side { 
  flex: 1; display: flex !important; flex-direction: column; align-items: center; justify-content: center; 
  text-align: center; padding: 12px 8px; transition: var(--tr); cursor: pointer; 
}
.split-side:hover { background: var(--bg3); }
.split-divider { width: 1px; height: 60%; background: var(--bdr); align-self: center; opacity: 0.6; }

.stat-bar{position:absolute;bottom:0;left:0;height:3.5px;width:0;border-radius:4px 4px 0 0;transition:width .4s cubic-bezier(0.4, 0, 0.2, 1)}
.stat-card:hover .stat-bar{width:100%}

.stat-card.c-blue .value{color:var(--blue)}
.stat-card.c-blue .stat-bar{background:var(--blue)}
.stat-card.c-green .value{color:var(--green)}
.stat-card.c-green .stat-bar{background:var(--green)}
.stat-card.c-amber .value{color:var(--amber)}
.stat-card.c-amber .stat-bar{background:var(--amber)}
.stat-card.c-red .value{color:var(--red)}
.stat-card.c-red .stat-bar{background:var(--red)}
.stat-card.c-purple .value{color:var(--purple)}
.stat-card.c-purple .stat-bar{background:var(--purple)}
.stat-card.c-accent .value{color:var(--accent)}
.stat-card.c-accent .stat-bar{background:var(--accent)}
.stat-card.c-gold .value{color:var(--gold)}
.stat-card.c-gold .stat-bar{background:var(--gold)}
.split-card .label { margin-bottom: 2px !important; justify-content: center; width: 100%; }
.split-card .value { font-size: 1.25rem !important; }
.stat-card { text-align: center; }
.stat-card .label { justify-content: center; }
.stat-card .sub { justify-content: center; }

.a-card .meta-line strong { color: var(--txt3); font-weight: 700; text-transform: uppercase; font-size: 0.61rem; letter-spacing: 0.5px; }

/* ARCHIVE LEDGER 4.0 - PREMIUM REDESIGN */
.archive-card-grid { 
  display: grid; 
  grid-template-columns: repeat(auto-fill, 280px); 
  gap: 24px; 
  margin: 0 24px 24px; 
  align-items: stretch;
}

.a-card { 
  background: var(--bg2); border: 1px solid var(--bdr); border-radius: 16px; 
  box-shadow: var(--shadow); transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); cursor: pointer; 
  display: flex; flex-direction: column; position: relative; overflow: hidden; height: fit-content;
  border-bottom-width: 4px;
}

/* Outcome Bar */
.a-card.is-sold { border-bottom-color: var(--green); background: linear-gradient(180deg, var(--bg2) 0%, var(--greenBg) 100%); }
.a-card.is-dropped { border-bottom-color: var(--txt3); background: linear-gradient(180deg, var(--bg2) 0%, var(--bg3) 100%); }

.a-card:hover { transform: translateY(-5px); box-shadow: var(--shadow3); border-color: var(--accent); }

/* Header: Domain + Badge */
.a-header { padding: 16px 16px 10px; display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
.a-header .name { font-size: 1.1rem; font-weight: 850; color: var(--txt); letter-spacing: -0.6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; }
.a-badge { padding: 4px 8px; border-radius: 6px; font-size: 0.65rem; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }
.a-badge.sold { background: var(--green); color: white; box-shadow: 0 2px 8px rgba(16,185,129,0.3); }
.a-badge.dropped { background: var(--txt3); color: white; opacity: 0.7; }

/* Hero Area: The Result */
.a-hero { padding: 10px 16px 20px; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 110px; }
.a-hero .price { font-size: 2.2rem; font-weight: 900; line-height: 1; margin-bottom: 6px; font-family: var(--mono); }
.a-card.is-sold .a-hero .price { color: var(--green); text-shadow: 0 0 20px rgba(16,185,129,0.1); }
.a-card.is-dropped .a-hero .price { color: var(--txt3); font-size: 1.5rem; letter-spacing: 1px; font-weight: 800; }
.a-hero .date { font-size: 0.72rem; font-weight: 700; color: var(--txt3); opacity: 0.8; }

/* Financial Bar: Stats */
.a-details { display: grid; grid-template-columns: 1fr 1fr 1fr; background: rgba(0,0,0,0.03); border-top: 1px solid rgba(0,0,0,0.05); border-bottom: 1px solid rgba(0,0,0,0.05); }
.a-stat { padding: 10px 4px; display: flex; flex-direction: column; align-items: center; border-right: 1px solid rgba(0,0,0,0.05); }
.a-stat:last-child { border-right: none; }
.a-stat .label { font-size: 0.55rem; font-weight: 800; color: var(--txt3); text-transform: uppercase; margin-bottom: 2px; }
.a-stat .value { font-size: 0.78rem; font-weight: 800; font-family: var(--mono); }
.a-stat.net .value { color: var(--accent); }
.a-card.is-sold .a-stat.roi .value { color: var(--green); }

/* Footer: Metadata */
.a-footer { padding: 12px 16px; display: flex; flex-direction: column; gap: 4px; background: rgba(255,255,255,0.2); }
.a-meta { display: flex; align-items: center; gap: 6px; font-size: 0.7rem; color: var(--txt2); font-weight: 600; }
.a-meta span { color: var(--txt); font-weight: 700; }
.a-meta .icon { opacity: 0.5; font-size: 0.8rem; }

/* ENTITY CARDS (Registrars & Venues) */
.card-grid { display: grid; grid-template-columns: repeat(auto-fill, 240px); gap: 16px; margin: 0 0 24px; }
.entity-card { 
  background: var(--bg2); border: 1px solid var(--bdr); border-radius: var(--r2); padding: 20px; 
  cursor: pointer; transition: var(--tr); overflow: hidden; position: relative;
  display: flex; flex-direction: column; gap: 8px; height: fit-content;
}
.entity-card:hover { border-color: var(--accent); transform: translateY(-3px); box-shadow: var(--shadow3); }
.entity-card .name { font-size: 1.1rem; font-weight: 800; color: var(--accent); margin-bottom: 4px; }
.entity-card .stat { display: flex; justify-content: space-between; font-size: 0.85rem; padding: 4px 0; border-bottom: 1px solid var(--bdr2); }
.entity-card .stat:last-of-type { border-bottom: none; }
.entity-card .stat .label { color: var(--txt3); font-weight: 600; }
.entity-card .stat .value { font-weight: 800; color: var(--txt); }
.entity-card .stat .value.good { color: var(--green); }

/* TOOLBAR & FILTERS */
.toolbar { 
  display: flex !important; flex-wrap: wrap; align-items: center; gap: 15px; 
  padding: 10px 16px; background: var(--bg2); border: 1px solid var(--bdr); 
  border-radius: var(--r); margin: 0 0 2px; box-shadow: var(--shadow); 
}
.filter-group { display: flex; align-items: center; gap: 8px; }
.filter-group label { font-size: 0.72rem; font-weight: 800; color: var(--txt3); text-transform: uppercase; letter-spacing: 0.5px; }
.filter-group select { 
  padding: 6px 12px; font-size: 0.82rem; border-radius: 6px; background: var(--bg3); 
  border: 1px solid var(--bdr); color: var(--txt); cursor: pointer; transition: var(--tr);
}
.filter-group select:hover { border-color: var(--accent); }
.filter-group select:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 2px var(--accentBg); }

/* TABLE */
.table-wrap{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r);overflow:auto;margin:0 24px 24px;min-height:0}
table{width:100%;border-collapse:collapse;border:none}
thead{position:sticky;top:0;z-index:20}
.stationary-top{flex:0 0 auto;background:var(--bg);padding:12px 24px 6px}
.tab-main{flex:1;overflow:auto;padding:24px;display:flex;flex-direction:column;gap:20px}
th{background:var(--bg2);padding:14px 16px;text-align:left;font-size:0.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--txt3);font-weight:800;white-space:nowrap;cursor:pointer;user-select:none;transition:var(--tr)}
th:hover{color:var(--txt)}
th .sort-arrow{margin-left:4px;opacity:.4;font-size:.75rem}
th.sorted .sort-arrow{opacity:1;color:var(--accent)}
td{padding:10px 16px;border-bottom:1px solid var(--bdr2);font-size:.9rem;vertical-align:middle;transition:var(--tr)}
tbody tr:hover{background:var(--bg3)}
tbody tr.selected{background:var(--accentBg)}
tbody tr.locked-row{background:none}
.resize-handle{position:absolute;right:0;top:0;bottom:0;width:4px;cursor:col-resize;z-index:25;transition:var(--tr)}
.resize-handle:hover{background:var(--accent)}
.domain-name{font-weight:700;color:var(--accent) !important;cursor:pointer;display:block;width:100%}
.inline-edit-input{width:100%;background:transparent;border:1px solid transparent;border-radius:4px;padding:4px 8px;font-family:inherit;font-size:inherit;color:var(--txt);transition:var(--tr)}
.inline-edit-input:hover{border-color:var(--bdr)}
.inline-edit-input:focus{border-color:var(--accent);background:var(--bg3);outline:none}
.domain-name.is-locked::before{content:"🔒 ";font-size:.8rem}

/* BADGES & PILLS */
.tag-pill{display:inline-flex;align-items:center;padding:1px 6px;border-radius:6px;font-size:.7rem;font-weight:700;margin:1px;background:var(--bg3);color:var(--txt2);border:1px solid var(--bdr)}
.tag-pill.v-tag-cyan{background:var(--cyanBg);color:var(--cyan);border-color:var(--cyan)}
.tag-pill.v-tag-blue{background:var(--blueBg);color:var(--blue);border-color:var(--blue)}
.tag-pill.v-tag-green{background:var(--greenBg);color:var(--green);border-color:var(--green)}
.tag-pill.v-tag-purple{background:var(--purpleBg);color:var(--purple);border-color:var(--purple)}
.tag-pill.v-tag-gold{background:var(--amberBg);color:var(--amber);border-color:var(--amber)}
.tag-pill.v-tag-red{background:var(--redBg);color:var(--red);border-color:var(--red)}
.badge-pill{display:inline-flex;align-items:center;padding:3px 12px;border-radius:14px;font-size:.75rem;font-weight:700;white-space:nowrap}
.badge-green{background:var(--greenBg);color:var(--green)}
.badge-amber{background:var(--amberBg);color:var(--amber)}
.badge-red{background:var(--redBg);color:var(--red)}
.badge-blue{background:var(--blueBg);color:var(--blue)}
.badge-purple{background:var(--purpleBg);color:var(--purple)}
.badge-cyan{background:var(--cyanBg);color:var(--cyan)}
.badge-gray{background:var(--bg3);color:var(--txt2)}
.badge-gold{background:var(--goldBg);color:var(--gold)}

/* ADVICE */
.advice-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:8px;font-size:.78rem;font-weight:600;border:1px solid transparent}
.advice-urgent{background:var(--redBg);color:var(--red);border-color:var(--red)}
.advice-warn{background:var(--amberBg);color:var(--amber);border-color:var(--amber)}
.advice-action{background:var(--blueBg);color:var(--blue);border-color:var(--blue)}
.advice-good{background:var(--greenBg);color:var(--green);border-color:var(--green)}
.advice-info{background:var(--bg4);color:var(--txt2);border-color:var(--bdr)}
.advice-locked{background:var(--purpleBg);color:var(--purple);border-color:var(--purple)}

/* BUTTONS */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:8px 16px;border-radius:var(--r);font-weight:700;font-size:.88rem;transition:var(--tr);white-space:nowrap;border:1px solid transparent}
.btn:hover{filter:brightness(1.1)}
.btn:active{transform:scale(.98)}
.btn-primary{background:var(--accent);color:#fff}
.btn-primary:hover{background:var(--accent2);box-shadow:0 4px 12px var(--accentBg)}
.btn-secondary{background:var(--bg3);border:1px solid var(--bdr);color:var(--txt)}
.btn-secondary:hover{background:var(--bg4);border-color:var(--txt3)}
.btn-danger{background:var(--red);color:#fff}
.btn-success{background:var(--green);color:#fff}
.btn-sm{padding:6px 12px;font-size:.82rem}
.btn-xs{padding:3px 8px;font-size:.75rem;border-radius:6px}
.icon-btn{width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:var(--r);color:var(--txt2);transition:var(--tr)}
.icon-btn:hover{background:var(--bg3);color:var(--txt)}

/* MODAL */
.modal-overlay{position:fixed;inset:0;background:rgba(10,15,28,0.7);display:flex;align-items:center;justify-content:center;z-index:9000;backdrop-filter:blur(8px);animation:fadeIn .2s ease}
.modal{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r2);width:95%;max-width:550px;max-height:85vh;display:flex;flex-direction:column;box-shadow:var(--shadow3);animation:slideUp .3s ease;overflow:hidden;position:relative;color:var(--txt)}
.modal-header{padding:20px 24px;border-bottom:1px solid var(--bdr);display:flex;justify-content:space-between;align-items:center;background:var(--bg3)}
.modal-body{flex:1;overflow-y:auto;padding:20px 24px}
.modal-footer{padding:16px 24px;border-top:1px solid var(--bdr);display:flex;justify-content:center;background:var(--bg3)}
.modal-close-x{position:absolute;top:16px;right:16px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:var(--bg3);color:var(--txt2);font-size:1.1rem;cursor:pointer;transition:var(--tr);z-index:10}
.modal-close-x:hover{background:var(--red);color:#fff;transform:rotate(90deg)}
.modal h2{font-size:1.3rem;font-weight:800;margin-bottom:20px;letter-spacing:-.5px}

/* DETAIL PANEL */
.detail-overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1500;backdrop-filter:blur(2px)}
.panel-body{flex:1;overflow-y:auto;padding:24px}
.modal .info-card { padding: 10px 14px; margin-bottom: 6px; }
.modal .info-card h4 { margin-bottom: 4px; font-size: 0.6rem; }
.modal-tabs { display: flex; border-bottom: 1px solid var(--bdr); background: var(--bg2); padding: 0 10px; gap: 4px; }
.mtab { padding: 10px 16px; font-size: 0.82rem; font-weight: 700; color: var(--txt3); border-bottom: 2px solid transparent; transition: var(--tr); }
.mtab:hover { color: var(--txt); }
.mtab.active { color: var(--accent); border-bottom-color: var(--accent); }
.detail-domain-name{font-size:1.5rem;font-weight:800;letter-spacing:-.8px;word-break:break-all}
.info-card{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r);padding:14px 16px;margin-bottom:12px;box-shadow:var(--shadow)}
.info-card h4{font-size:.65rem;text-transform:uppercase;letter-spacing:1px;color:var(--txt3);margin-bottom:10px;font-weight:800}
.info-row{display:flex;justify-content:space-between;padding:4px 0;font-size:.85rem;align-items:center;gap:12px}
.info-row .label{color:var(--txt3);font-weight:600;white-space:nowrap;flex:1}
.info-row .value{color:var(--txt);font-weight:700;font-family:var(--mono)}
.info-row input, .info-row select{border:none;background:var(--bg3);border-radius:4px;padding:3px 8px;font-size:0.85rem;color:var(--txt);text-align:right;width:140px;max-width:140px;transition:var(--tr);font-family:inherit}
.info-row input:focus, .info-row select:focus{background:var(--bg4);outline:none;box-shadow:0 0 0 1px var(--accent)}

/* FORMS */
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:.82rem;font-weight:700;margin-bottom:6px;color:var(--txt2)}
.form-group input, .form-group select, .form-group textarea{width:100%}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px}
.form-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:16px}
.form-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px}
.multi-check{display:flex;flex-wrap:wrap;gap:8px}
.multi-check label{padding:6px 12px;background:var(--bg3);border:1px solid var(--bdr);border-radius:18px;font-size:.8rem;cursor:pointer;font-weight:600;transition:var(--tr)}
.multi-check label.checked{background:var(--accent);color:#fff;border-color:var(--accent)}
.multi-check input{display:none}

/* TIMELINE */
.timeline{margin-top:12px;display:flex;flex-direction:column;gap:16px}
.timeline-event{display:flex;gap:12px}
.timeline-dot{width:8px;height:8px;border-radius:50%;margin-top:6px;flex-shrink:0}
.timeline-dot.green{background:var(--green)}.timeline-dot.amber{background:var(--amber)}.timeline-dot.blue{background:var(--blue)}.timeline-dot.purple{background:var(--purple)}.timeline-dot.gold{background:var(--gold)}.timeline-dot.gray{background:var(--txt3)}
.timeline-content{flex:1}
.timeline-header{display:flex;justify-content:space-between;margin-bottom:4px}
.timeline-title{font-weight:700;font-size:.88rem}
.timeline-date{font-size:.75rem;color:var(--txt3)}
.timeline-meta{font-size:.78rem;color:var(--txt2);display:flex;gap:8px;flex-wrap:wrap}
.timeline-notes{margin-top:6px;font-size:.82rem;color:var(--txt2);padding:6px 10px;background:var(--bg3);border-radius:6px}

/* CARDS */
.card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}
.entity-card{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r2);padding:20px;box-shadow:var(--shadow);transition:var(--tr)}
.entity-card:hover{border-color:var(--accent);transform:translateY(-2px)}
.entity-card .name{font-size:1.1rem;font-weight:800;margin-bottom:12px}
.entity-card .stat{display:flex;justify-content:space-between;font-size:.82rem;padding:3px 0}
.entity-card .label{color:var(--txt3)}
.entity-card .value{font-weight:700;font-family:var(--mono)}

/* LEDGER HUB LAYOUT */
.ledger-hub { display: grid; grid-template-columns: 60% 40%; gap: 32px; height: calc(100vh - var(--header-h) - 48px); align-items: stretch; padding: 0 40px 24px; box-sizing: border-box; margin-top: 24px; }
.ledger-main { min-width: 0; height: 100%; display: flex; flex-direction: column; overflow: hidden; }
.ledger-main .history-feed { flex: 1; overflow-y: scroll; padding-right: 12px; }
.ledger-side { height: 100%; display: flex; flex-direction: column; min-width: 0; overflow: hidden; }
/* Make scrollbars more prominent in Ledger */
.ledger-main .history-feed::-webkit-scrollbar-thumb, 
.alias-list::-webkit-scrollbar-thumb { background: var(--txt3); border: 2px solid var(--bg2); }
@media (max-width: 1100px) { .ledger-hub { grid-template-columns: 1fr; height: auto; padding: 20px; } .ledger-side { position: static; height: auto; } }

.history-feed{display:flex;flex-direction:column;gap:12px}
.history-entry{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r);padding:14px 16px;display:flex;gap:16px;box-shadow:var(--shadow)}
.history-dot{width:4px;border-radius:2px;flex-shrink:0}
.history-body{flex:1}
.history-top{display:flex;justify-content:space-between;margin-bottom:6px}
.history-domain{font-weight:800;cursor:pointer;color:var(--accent)}
.history-date{font-size:.75rem;color:var(--txt3)}
.history-details{display:flex;gap:12px;font-size:.82rem;font-weight:600;color:var(--txt2)}
.history-notes{margin-top:8px;font-size:.82rem;color:var(--txt3);padding-top:8px;border-top:1px solid var(--bdr2)}

/* MISC */
.rdap-progress{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r);padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;gap:16px;box-shadow:var(--shadow)}
.rdap-bar{flex:1;height:6px;background:var(--bg3);border-radius:3px;overflow:hidden}
.rdap-bar-fill{height:100%;background:var(--accent);transition:width .3s ease}
.empty-state{padding:60px 20px;text-align:center;background:var(--bg2)}
.empty-state .icon{font-size:2.8rem;margin-bottom:12px;opacity:.2}
.empty-state .msg{font-weight:800;color:var(--txt2);font-size:1.1rem;margin-bottom:4px}
.venue-dropdown{background:var(--bg2);border:1px solid var(--bdr);border-radius:var(--r);padding:8px;box-shadow:var(--shadow3);display:flex;flex-direction:column;gap:4px}
.venue-dropdown label{padding:6px 12px;font-size:.82rem;font-weight:600;display:flex;align-items:center;gap:8px;cursor:pointer;border-radius:4px}
.venue-dropdown label:hover{background:var(--bg3)}
.venue-dropdown input{width:auto}
.toast-container{position:fixed;bottom:24px;right:24px;z-index:2000;display:flex;flex-direction:column;gap:8px}
.toast{padding:12px 20px;background:var(--bg2);border:1px solid var(--bdr);border-left:4px solid var(--accent);border-radius:var(--r);box-shadow:var(--shadow3);font-size:.88rem;font-weight:700;animation:toastIn .3s ease}
.toast-success{border-left-color:var(--green)}.toast-error{border-left-color:var(--red)}.toast-warning{border-left-color:var(--amber)}
.toast-exit{opacity:0;transform:translateX(20px);transition:all .3s ease}

@keyframes fadeIn{from{opacity:0}to{opacity:1}}
@keyframes slideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
@keyframes slideLeft{from{opacity:0;transform:translateX(100%)}to{opacity:1;transform:translateX(0)}}
@keyframes toastIn{from{opacity:0;transform:translateX(50px)}to{opacity:1;transform:translateX(0)}}
::-webkit-scrollbar{width:8px;height:8px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:var(--bdr);border-radius:4px}
::-webkit-scrollbar-thumb:hover{background:var(--txt3)}
.mono{font-family:var(--mono)}.text-sm{font-size:.82rem}.text-muted{color:var(--txt3)}
.flex{display:flex}.items-center{align-items:center}.justify-between{justify-content:space-between}.gap-4{gap:16px}.gap-2{gap:8px}
.alias-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;margin-top:16px}
.alias-grid.is-locked{gap:8px 12px;margin-top:12px}
.alias-card{background:var(--bg3);border:1px solid var(--bdr);border-radius:var(--r);padding:12px;display:flex;flex-direction:column;gap:8px;transition:var(--tr);position:relative;border-left:4px solid var(--accent)}
.alias-card.is-locked{padding:6px 12px;gap:0;border-left-width:2px}
.alias-card:hover{border-color:var(--accent);box-shadow:var(--shadow2);transform:translateY(-1px)}
.alias-card-edit{background:var(--bg2);border:1px solid var(--accent);box-shadow:var(--shadow3)}
.alias-card .mapping{display:flex;align-items:center;gap:8px;font-size:.88rem;font-weight:700}
.alias-card.is-locked .mapping{font-size:.82rem}
.alias-card .mapping .orig{color:var(--txt3);font-family:var(--mono);font-size:.75rem;text-decoration:line-through;opacity:.7}
.alias-card.is-locked .mapping .orig{font-size:.7rem}
.alias-card .mapping .arrow{color:var(--accent);font-size:1rem}
.alias-card.is-locked .mapping .arrow{font-size:.8rem}
.alias-card .mapping .alias{color:var(--txt)}
.alias-card .controls{display:flex;justify-content:flex-end;gap:6px;margin-top:4px}
.alias-card .edit-form{display:flex;flex-direction:column;gap:8px}
.alias-card .edit-form input{font-size:.8rem;padding:4px 8px}
.inline-select{background:none;border:none;padding:0;font-weight:600;color:var(--accent);cursor:pointer;font-size:.82rem}
.inline-select:focus{box-shadow:none;text-decoration:underline}
.mobile-only { display: none; }
.desktop-only { display: block; }
.desktop-only.flex { display: flex; }
.desktop-only.grid { display: grid; }

@media (max-width: 1024px) {
  :root { --sidebar-w: 68px; }
  .sidebar .slabel, .sidebar .label, .sidebar .badge { display: none; }
  .content { margin-left: var(--sidebar-w); }
}

@media (max-width: 768px) {
  :root { --sidebar-w: 0px; --header-h: 56px; }
  html { font-size: 13px; }
  .header { padding: 0 12px; }
  .header { gap: 8px; overflow: visible !important; }
  .header .logo { font-size: 1rem; flex-shrink: 0; }
  .header .search-box { display: none !important; }
  .header-actions { flex-shrink: 0; gap: 6px !important; }
  .header-actions .btn span { display: none; }
  .header-actions .btn { padding: 6px; }
  
  .sidebar {
    top: auto; bottom: 0; left: 0; right: 0; width: 100% !important; height: 60px;
    flex-direction: row; padding: 0; border-top: 1px solid var(--bdr); border-right: none;
    justify-content: flex-start; align-items: center; z-index: 1000; overflow-x: auto !important; -webkit-overflow-scrolling: touch;
  }
  .sidebar::-webkit-scrollbar { display: none; }
  .sidebar .snav-container { display: flex; width: max-content; transition: none; flex-wrap: nowrap; flex-shrink: 0; }
  .sidebar .snav { flex-direction: column; gap: 4px; padding: 8px; flex: 1 0 20%; border-radius: 0; margin-bottom: 0; min-width: 0; border: none; }
  .sidebar .snav .icon { font-size: 1.4rem; }
  .sidebar .slabel, .sidebar .badge, .sidebar .label { display: none !important; }
  .sidebar .snav.active { background: none; color: var(--accent); position: relative; }
  .sidebar .snav.active::after { content: ""; position: absolute; top: 0; left: 50%; transform: translateX(-50%); width: 24px; height: 3px; background: var(--accent); border-radius: 0 0 4px 4px; }
  
  .content { margin-left: 0 !important; padding-bottom: 60px; }
  .stationary-top { padding: 4px 12px 2px; height: auto !important; min-height: 0; }
  .tab-main { padding: 0 12px 20px; display: flex !important; flex-direction: column !important; gap: 2px !important; overflow-y: auto; scrollbar-width: none; -ms-overflow-style: none; }
  .tab-main::-webkit-scrollbar { display: none; }
  
  /* 8 CARDS IN 4 COLUMNS (4x2) - PROFESSIONAL HUD */
  .summary { display: grid !important; grid-template-columns: repeat(4, 1fr) !important; gap: 2px !important; margin-bottom: 0; width: 100% !important; max-width: 350px; margin-left: auto; margin-right: auto; justify-content: center; box-sizing: border-box; }
  .summary .stat-card { padding: 8px 0; text-align: center; border-radius: 6px; background: var(--bg2); border: 1px solid var(--bdr); min-width: 0; min-height: 3.5rem; display: flex !important; flex-direction: column; justify-content: center; align-items: center; box-sizing: border-box; transition: var(--tr); }
  .summary .stat-card .label { font-size: .55rem; margin-bottom: 2px; line-height: 1; height: auto; display: block; word-break: break-all; color: var(--txt3); text-transform: uppercase; font-weight: 700; opacity: 1 !important; transform: none !important; }
  .summary .stat-card .value { font-size: 1.0rem; font-weight: 800; color: var(--txt); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding: 0 1px; flex: none; line-height: 1; }
  .summary .stat-card.c-red .value { color: var(--red); }
  .summary .stat-card.c-green .value { color: var(--green); }
  .summary .stat-card.c-accent .value { color: var(--accent); }
  .summary .stat-card .sub { display: none !important; }

  .table-wrap { display: none; } /* Hide table on mobile */
  
  /* RESPONSIVE VISIBILITY - CLEAN */
  .mobile-only { display: flex; }
  .desktop-only { display: none; }
  
  /* MOBILE TOOLBAR - STABLE GRID */
  .toolbar { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; padding: 10px 10px; gap: 8px; width: 100%; max-width: 350px; margin: 0 auto; }
  .mobile-toolbar-wrap { overflow: hidden; transition: max-height 0.3s ease; border-bottom: none; background: var(--bg2); margin-bottom: 0; position: relative; z-index: 200; }
  .toolbar::-webkit-scrollbar { display: none; }
  .toolbar .filter-group { flex: 1 1 auto; width: 100% !important; min-width: 0; }
  .toolbar .filter-group { background: var(--bg3); padding: 8px 12px; border-radius: var(--r); border: none; display: flex !important; justify-content: space-between; align-items: center; }
  .toolbar .filter-group label { display: none; }
  .toolbar select { border: none; padding: 0; background: transparent; font-weight: 700; color: var(--accent); font-size: .85rem; width: 100%; }
  .toolbar .btn { width: 100%; justify-content: center; font-weight: 700; height: 34px; background: var(--bg3); border-radius: var(--r); }
  
  .modal-header { padding: 16px 20px; border-bottom: 1px solid var(--bdr); background: var(--bg2); }
  .modal-body { padding: 12px 12px 20px; }
  .info-card { padding: 12px; margin-bottom: 10px; }
  .info-card h4 { margin-top: 0; margin-bottom: 8px; font-size: 0.6rem; }
  .modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px; }
  .info-row { flex-direction: column; gap: 1px; border: none; padding: 0; align-items: flex-start; }
  .info-row .label { font-size: 0.65rem; text-transform: uppercase; font-weight: 700; opacity: 0.7; }
  .info-row .value { font-size: 0.95rem; }
  .info-row input, .info-row select { font-size: 0.95rem; padding: 4px 0; border: none; border-bottom: 1px solid var(--bdr); border-radius: 0; background: transparent; width: 100%; }
  .info-row input:focus, .info-row select:focus { background: transparent; border-bottom-color: var(--accent); box-shadow: none; }
  .multi-check { gap: 4px; }
  .multi-check label { padding: 4px 10px; font-size: 0.75rem; border-radius: 6px; }
  .timeline { gap: 10px; }
  .timeline-event { gap: 10px; }
  .timeline-notes { font-size: 0.78rem; padding: 4px 8px; }
  .modal-overlay { align-items: flex-start; }
  .detail-panel { width: 100%; max-width: none; }
}


/* MOBILE CARDS - PROFESSIONAL LIST */
.m-card { background: var(--bg2); border: 1px solid var(--bdr); border-radius: var(--r2); padding: 14px 12px; margin-bottom: 4px; box-shadow: var(--shadow); position: relative; width: 100%; max-width: 350px; margin-left: auto; margin-right: auto; }
.m-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; overflow: hidden; }
.m-card-title { font-size: 1.0rem; font-weight: 800; color: var(--txt); letter-spacing: -0.2px; }
.m-card-stats { display: flex; gap: 8px; font-size: 1.0rem; font-weight: 800; color: var(--txt); padding-top: 8px; border-top: 1px solid var(--bdr2); margin-top: 8px; }
.m-card-stats .dot { color: var(--txt3); font-weight: 400; padding: 0 2px; }
.m-card-badges { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 8px; padding-top: 4px; }
.badge-pill, .advice-pill, .tag-pill { border: none !important; font-weight: 800 !important; border-radius: 4px !important; }
.tag-pill { background: var(--bg3) !important; color: var(--txt2) !important; }
.m-card-actions { margin-top: 10px; display: flex; gap: 8px; justify-content: flex-end; }
.m-card-actions .btn { padding: 4px 10px; font-size: 11px; }
/* COMPACT QUAD-CARD (2x2 GRID) */
.quad-card { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; gap: 0; padding: 0 !important; overflow: hidden; position: relative; }
.quad-card .quad-side { padding: 6px 4px; display: flex !important; flex-direction: column; align-items: center; justify-content: center; cursor: pointer; transition: var(--tr); border: 1px solid transparent; min-height: 48px; text-align: center; }
.quad-card .quad-side:hover { background: var(--bg4); }
.quad-card .quad-side .label { font-size: 0.65rem; font-weight: 700; opacity: 0.8; margin-bottom: 1px; text-transform: uppercase; letter-spacing: 0.3px; }
.quad-card .quad-side .value { font-size: 1rem; font-weight: 800; line-height: 1.1; }
.quad-border-r { border-right: 1px solid var(--bdr2) !important; }
.quad-border-b { border-bottom: 1px solid var(--bdr2) !important; }

/* NAVBAR TOGGLE */
.nav-arrow { font-size: 1.2rem; opacity: .6; transition: var(--tr); }
.nav-arrow:hover { opacity: 1; transform: scale(1.1); }
/* INSIGHTS DASHBOARD */
.dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; }
.stat-sub-card { transition: var(--tr); }
.stat-sub-card:hover { background: var(--bg4) !important; transform: translateY(-2px); box-shadow: var(--shadow); }
.space-between { justify-content: space-between; }
.align-center { align-items: center; }
.mt-10 { margin-top: 10px; }
.mt-15 { margin-top: 15px; }
.mb-5 { margin-bottom: 5px; }
.p-20 { padding: 20px; }
.text-lg { font-size: 1.2rem; }
.letter-spacing-sm { letter-spacing: 0.5px; }
</style>
</head>
<body x-data="app()" x-init="init()" :data-theme="theme" :data-palette="palette || 'indigo'" x-cloak>
<script>window.SERVER_DATA = <?php echo $serverData; ?>;</script>

<div class="app">
  <!-- HEADER -->
  <header class="header">
    <div class="logo" @click="sidebarCollapsed=!sidebarCollapsed; persist()" style="cursor:pointer" title="Toggle Sidebar">
      <img src="favicon.png" style="width:32px; height:32px; object-fit:contain" alt="Logo">
      <span x-show="!sidebarCollapsed" x-transition>DomainJourney</span>
    </div>
    <div class="search-box desktop-only">
      <input type="text" :placeholder="mainTab==='history'?'Search history...':'Search domains, notes...'" x-model="search" @input.debounce.300ms="persist()">
    </div>
    <div class="header-actions">
      <div class="palette-picker desktop-only" style="display:flex;gap:6px;margin-right:12px;padding:4px;background:var(--bg3);border-radius:20px">
        <template x-for="p in ['indigo','emerald','rose','amber','cyan','violet']">
          <div @click="setPalette(p)" 
               :style="'width:14px;height:14px;border-radius:50%;cursor:pointer;background:' + {indigo:'#6366f1',emerald:'#10b981',rose:'#f43f5e',amber:'#f59e0b',cyan:'#06b6d4',violet:'#8b5cf6'}[p]"
               :class="{'palette-active':palette===p}"></div>
        </template>
      </div>
      <button class="btn btn-secondary btn-sm desktop-only" @click="showBulkAdd=true">➕ Add</button>
      <button class="btn btn-secondary btn-sm desktop-only" @click="showImportCSV=true">⤓ Import</button>
      <button class="btn btn-secondary btn-sm desktop-only" @click="exportCSV()">⤒ Export</button>
      <div style="position:relative" class="mobile-only">
        <button class="icon-btn" @click="showColVis=!showColVis" :class="{active:showColVis}" style="font-size:1.15rem">▦</button>
        <div class="col-vis-menu" x-show="showColVis" @click.outside="showColVis=false" x-transition style="right:0;top:120%">
          <label><input type="checkbox" :checked="showNumbers" @change="showNumbers=!showNumbers;persist()"> <span>Row Numbers</span></label>
          <label><input type="checkbox" :checked="showCheckboxes" @change="showCheckboxes=!showCheckboxes;persist()"> <span>Checkboxes</span></label>
          <div style="border-top:1px solid var(--bdr);margin:4px 0"></div>
          <template x-for="col in allColumns" :key="col.key">
            <label><input type="checkbox" :checked="col.visible" @change="col.visible=!col.visible;persist()"> <span x-text="col.label"></span></label>
          </template>
        </div>
      </div>
      <button class="icon-btn mobile-only" @click="showMobileFilters=!showMobileFilters" :class="{active:showMobileFilters}" style="font-size:1.2rem">▽</button>
      <button class="icon-btn" @click="showPasswordModal=true" title="Security / Change Password">🔒</button>
      <button class="icon-btn" @click="toggleTheme()" :title="theme==='dark'?'Light':'Dark'" x-text="theme==='dark'?'☀️':'🌙'"></button>
      <a href="login.php?logout=1" class="icon-btn" title="Logout" style="color:var(--red);margin-left:4px">✕</a>
    </div>
  </header>

  <!-- SIDEBAR (TRANSFORMS TO BOTTOM NAV) -->
  <aside class="sidebar" :class="{'collapsed':sidebarCollapsed}">
    
    <!-- DESKTOP VIEW (Excluding Search) -->
    <template x-if="!isMobile">
      <div style="display:contents">
        <template x-for="item in navItems.filter(i => i.id !== 'search')" :key="item.id">
          <div class="snav" :class="{active:isNavActive(item.id)}" @click="goto(item.id)">
            <span class="icon" x-text="item.icon"></span>
            <span class="label" x-text="item.label"></span>
          </div>
        </template>
      </div>
    </template>

    <!-- MOBILE VIEW (Sliding with Search Item) -->
    <template x-if="isMobile">
      <div class="snav-container" :style="'transform: translateX(-'+(mobileNavPage*100)+'%)'">
        <!-- Page 1 (Inbox, Journey, SEARCH, Archive + Next) -->
        <div style="display:flex;min-width:100%;flex-shrink:0">
          <template x-for="item in navItems.slice(0,4)" :key="item.id">
            <div class="snav" :class="{active:(stage===item.stage || (item.id==='search' && stage==='search'))}" 
                 @click="if(item.id==='search'){stage='search'; mainTab='domains'} else {goto(item.id)}">
              <span class="icon" x-text="item.icon"></span>
            </div>
          </template>
          <div class="snav" @click="mobileNavPage=1" style="flex:1 0 20%"><span class="icon">›</span></div>
        </div>
        <!-- Page 2 (Trash, Registrars, Venues, etc + Back) -->
        <div style="display:flex;min-width:100%;flex-shrink:0">
          <div class="snav" @click="mobileNavPage=0" style="flex:1 0 16.6%"><span class="icon">‹</span></div>
          <template x-for="item in navItems.slice(4)" :key="item.id">
            <div class="snav" :class="{active:isNavActive(item.id)}" @click="goto(item.id)" style="flex:1 0 16.6%">
              <span class="icon" x-text="item.icon"></span>
            </div>
          </template>
        </div>
      </div>
    </template>

    <div style="flex:1" class="desktop-only"></div>
  </aside>

  <!-- CONTENT -->
  <div class="content">

    <!-- ===== DOMAINS TAB ===== -->
    <template x-if="mainTab==='domains'">
    <div class="main">
      <template x-if="rdapProgress.active">
        <div class="rdap-progress">
          <span x-text="'📡 Fetching ' + (rdapProgress.done + (rdapProgress.done < rdapProgress.total ? 1 : 0)) + '/' + rdapProgress.total + ' domains'"></span>
          <div class="rdap-bar"><div class="rdap-bar-fill" :style="'width:'+rdapProgress.pct+'%'"></div></div>
          <span class="text-muted text-sm" x-text="'currently fetching ' + rdapProgress.current"></span>
        </div>
      </template>

      <div class="stationary-top">
        <div class="summary">
          <!-- ROW 1: PERFORMANCE KPIs -->
          <div class="stat-card c-accent" @click="resetFilters()" style="grid-column: span 1">
            <div class="label">Current Stage</div>
            <div class="value" x-text="stage"></div>
            <template x-if="stage!=='Trash'"><div class="sub" x-text="countStage(stage) + ' domains'"></div></template>
            <div class="stat-bar"></div>
          </div>

          <div class="stat-card" @click="goto('insights')" style="grid-column: span 1">
            <div class="label">Snapshot</div>
            <div class="value" x-text="getTripleTotals().active"></div>
            <div class="sub" style="font-weight:800; font-size:0.9rem; letter-spacing:1px; margin-top:8px">
              <span style="color:var(--color-inbox)" x-text="countStage('Inbox')"></span> 
              <span style="opacity:0.3; margin:0 2px">/</span> 
              <span style="color:var(--color-journey)" x-text="countStage('Journey')"></span> 
              <span style="opacity:0.3; margin:0 2px">/</span> 
              <span style="color:var(--color-archive)" x-text="countStage('Archive')"></span>
            </div>
            <div class="stat-bar" style="background:var(--accent)"></div>
          </div>

          <div class="stat-card c-gold" style="grid-column: span 1">
            <div class="label">Invested</div>
            <div class="value" x-text="fmtCurrency(totalInvested())"></div>
            <div class="sub" x-text="investedCount() + ' names'"></div>
            <div class="stat-bar"></div>
          </div>

          <div class="stat-card c-green" style="grid-column: span 1">
            <div class="label">Sold</div>
            <div class="value" x-text="fmtCurrency(totalRevenue())"></div>
            <div class="sub" x-text="soldCount() + ' sold'"></div>
            <div class="stat-bar"></div>
          </div>

          <!-- ROW 2: OPERATIONAL STATUS -->
          <div class="stat-card c-purple split-card" style="grid-column: span 1">
            <div class="split-side" @click="resetFilters(); filterStatus='Aligned'; persist()">
              <div class="label">Aligned</div>
              <div class="value" x-text="countStatus('Aligned')"></div>
            </div>
            <div class="split-divider"></div>
            <div class="split-side" @click="resetFilters(); filterStatus='Pending'; persist()">
              <div class="label">Pending</div>
              <div class="value" x-text="countStatus('Partial') + countStatus('Pending')"></div>
            </div>
            <div class="stat-bar"></div>
          </div>

          <div class="stat-card c-blue split-card" style="grid-column: span 1">
            <div class="split-side" @click="resetFilters(); filterPlan='Sell'; filterState='Listing'; stage='Journey'; persist()">
              <div class="label">Listing</div>
              <div class="value" x-text="countPlanState('Sell', 'Listing')"></div>
            </div>
            <div class="split-divider"></div>
            <div class="split-side" @click="resetFilters(); filterPlan='Sell'; filterState='Auction'; stage='Journey'; persist()">
              <div class="label">Auction</div>
              <div class="value" x-text="countPlanState('Sell', 'Auction')"></div>
            </div>
            <div class="stat-bar"></div>
          </div>

          <div class="stat-card c-cyan split-card" style="grid-column: span 1">
            <div class="split-side" @click="resetFilters(); filterPlan='Park'; stage='Journey'; persist()">
              <div class="label">Parking</div>
              <div class="value" x-text="countPlanState('Park', 'Parking')"></div>
            </div>
            <div class="split-divider"></div>
            <div class="split-side" @click="resetFilters(); filterPlan='Develop'; stage='Journey'; persist()">
              <div class="label">Develop</div>
              <div class="value" x-text="countPlan('Develop')"></div>
            </div>
            <div class="stat-bar"></div>
          </div>

          <div class="stat-card quad-card" style="grid-column: span 1">
            <div class="quad-side quad-border-r quad-border-b" @click="resetFilters(); filterExpiry='urgent'; persist()">
              <div class="label" style="color:var(--red)">≤30d</div>
              <div class="value" x-text="countExpiry(0,30)"></div>
            </div>
            <div class="quad-side quad-border-b" @click="resetFilters(); filterExpiry='warning'; persist()">
              <div class="label" style="color:var(--amber)">≤90d</div>
              <div class="value" x-text="countExpiry(31,90)"></div>
            </div>
            <div class="quad-side quad-border-r" @click="resetFilters(); filterExpiry='safe'; persist()">
              <div class="label" style="color:var(--green)">>90d</div>
              <div class="value" x-text="countExpiry(91,365)"></div>
            </div>
            <div class="quad-side" @click="resetFilters(); filterExpiry='far'; persist()">
              <div class="label" style="color:var(--cyan)">>365d</div>
              <div class="value" x-text="countExpiry(366,99999)"></div>
            </div>
            <div class="stat-bar" style="background:var(--red)"></div>
          </div>
        </div>

        <div class="mobile-toolbar-wrap" :style="isMobile && !showMobileFilters ? 'max-height:0;border:none;overflow:hidden' : 'max-height:350px'">
          <div class="toolbar">
            <div class="filter-group"><label>Registrar:</label>
              <select :value="filterRegistrar" @change="filterRegistrar=$event.target.value;persist()"><option value="">All</option><template x-for="r in uniqueRegistrars" :key="r"><option :value="r" x-text="r"></option></template></select>
            </div>
            <div class="filter-group"><label>Venue:</label>
              <select :value="filterVenue" @change="filterVenue=$event.target.value;persist()"><option value="">All</option><template x-for="v in uniqueVenues" :key="v"><option :value="v" x-text="v"></option></template></select>
            </div>
            <div class="filter-group"><label>Expiry:</label>
              <select :value="filterExpiry" @change="filterExpiry=$event.target.value;persist()"><option value="all">Any</option><option value="urgent">≤30d</option><option value="warning">31–90d</option><option value="safe">91–365d</option><option value="far">>365d</option></select>
            </div>
            <div class="filter-group"><label>Status:</label>
              <select :value="filterStatus" @change="filterStatus=$event.target.value;persist()"><option value="">All Status</option><option value="Aligned">Aligned</option><option value="Partial">Partial</option><option value="Pending">Pending</option></select>
            </div>
            <div class="filter-group"><label>TLD:</label>
              <select :value="filterTLD" @change="filterTLD=$event.target.value;persist()">
                <option value="">All</option>
                <template x-for="t in uniqueTLDs" :key="t"><option :value="t" x-text="t"></option></template>
              </select>
            </div>
            <div class="filter-group"><label>Age:</label>
              <select :value="filterAge" @change="filterAge=$event.target.value;persist()">
                <option value="">All Ages</option>
                <option value="<1y">&lt;1 year</option>
                <option value="1-3y">1-3 years</option>
                <option value="3-5y">3-5 years</option>
                <option value="5-10y">5-10 years</option>
                <option value="10y+">10+ years</option>
              </select>
            </div>
            <div class="spacer"></div>
            
            <div class="filter-group" style="gap:4px">
              <select style="padding:4px 8px;font-size:.75rem" :value="perPage" @change="perPage=$event.target.value==='all'?'all':parseInt($event.target.value); currentPage=1; persist()">
                <option value="50">50</option><option value="100">100</option><option value="200">200</option><option value="all">All</option>
              </select>
              <div x-show="totalPages() > 1" class="flex gap-1 items-center" style="margin-left:4px">
                <button class="btn btn-xs btn-secondary" style="padding:2px 6px" :disabled="currentPage===1" @click="currentPage--">‹</button>
                <span style="font-size:.75rem;font-weight:800;white-space:nowrap;margin:0 4px" x-text="currentPage + '/' + totalPages()"></span>
                <button class="btn btn-xs btn-secondary" style="padding:2px 6px" :disabled="currentPage>=totalPages()" @click="currentPage++">›</button>
              </div>
            </div>

            <template x-if="stage!=='Archive'">
              <div style="position:relative" class="desktop-only text-right">
                <button class="btn btn-sm btn-secondary" @click="showColVis=!showColVis">▦ Columns</button>
                <div class="col-vis-menu" x-show="showColVis" @click.outside="showColVis=false" x-transition>
                  <label><input type="checkbox" :checked="showNumbers" @change="showNumbers=!showNumbers;persist()"> <span>Row Numbers</span></label>
                  <label><input type="checkbox" :checked="showCheckboxes" @change="showCheckboxes=!showCheckboxes;persist()"> <span>Checkboxes</span></label>
                  <div style="border-top:1px solid var(--bdr);margin:4px 0"></div>
                  <template x-for="(col, idx) in allColumns" :key="col.key">
                    <div style="display:flex;align-items:center;gap:8px;padding:2px 8px">
                      <div style="display:flex;flex-direction:column;gap:2px">
                        <button @click.stop="moveCol(idx, -1)" class="icon-btn" style="width:16px;height:14px;font-size:8px">▲</button>
                        <button @click.stop="moveCol(idx, 1)" class="icon-btn" style="width:16px;height:14px;font-size:8px">▼</button>
                      </div>
                      <label style="flex:1;margin:0;padding:2px 0">
                        <input type="checkbox" :checked="col.visible" @change="col.visible=!col.visible;persist()"> <span x-text="col.label"></span>
                      </label>
                    </div>
                  </template>
                </div>
              </div>
            </template>
          </div>
        </div>

        <div x-show="selected.length>0" x-transition style="display:none;margin:0 24px 10px">
          <div class="toolbar" style="background:var(--accentBg);padding:10px 16px;border-radius:var(--r);gap:16px">
            <span style="font-size:.82rem;font-weight:800;color:var(--accent)" x-text="selected.length+' selected'"></span>
            <button class="btn btn-xs btn-primary" x-show="selected.length < filteredDomains().length" @click="selected = filteredDomains().map(d=>d.id)" style="box-shadow:var(--shadow)">📋 Select All <span x-text="filteredDomains().length"></span> Matches</button>
            <div class="flex gap-2">
              <template x-if="stage==='Inbox'"><button class="btn btn-xs btn-primary" @click="bulkMove('Journey')">→ Journey</button></template>
              <template x-if="stage==='Inbox'"><button class="btn btn-xs btn-secondary" @click="bulkFetchRDAP()">📡 RDAP</button></template>
              <template x-if="stage==='Journey'"><button class="btn btn-xs btn-primary" @click="bulkMove('Inbox')">↩ Inbox</button></template>
              <template x-if="stage==='Journey'"><button class="btn btn-xs btn-secondary" @click="bulkFetchRDAP()">📡 RDAP</button></template>
              <template x-if="stage==='Archive'"><button class="btn btn-xs btn-secondary" @click="bulkMove('Journey')">↩ Journey</button></template>
              <template x-if="stage!=='Trash'"><button class="btn btn-xs btn-danger" @click="bulkMove('Trash')">🗑 Delete</button></template>
              <template x-if="stage==='Trash'"><button class="btn btn-xs btn-danger" @click="bulkPermanentDelete()">🛑 Permanent Delete</button></template>
            </div>
            <div class="filter-group"><label>Set Plan:</label><select style="padding:4px 8px;font-size:11px" @change="bulkSetPlan($event.target.value); $event.target.value=''"><option value="">— Choose —</option><template x-for="p in planOptions" :key="p"><option :value="p" x-text="p"></option></template></select></div>
            <div class="filter-group"><label>Set State:</label><select style="padding:4px 8px;font-size:11px" @change="bulkSetState($event.target.value); $event.target.value=''"><option value="">— Choose —</option><template x-for="e in execOptions" :key="e"><option :value="e" x-text="e"></option></template></select></div>
            <div class="filter-group"><label>Set Venue:</label><select style="padding:4px 8px;font-size:11px" @change="bulkSetVenue($event.target.value); $event.target.value=''"><option value="">— Choose —</option><template x-for="v in venueOptions" :key="v"><option :value="v" x-text="v"></option></template></select></div>
            <button class="btn btn-xs btn-secondary" @click="bulkCopy()">📋 Copy Names</button>
            <button class="btn btn-sm btn-ghost" @click="selected=[]">✕ Clear</button>
          </div>
        </div>
      </div>

      <template x-if="stage!=='Archive'">
        <div class="table-wrap desktop-only">
          <table>
            <thead>
              <tr>
                <th x-show="showCheckboxes" style="width:40px"><input type="checkbox" @change="toggleSelectAll($event)" :checked="allSelected()"></th>
                <th x-show="showNumbers" style="width:34px">#</th>
                <template x-for="col in visibleColumns" :key="col.key">
                  <th @click="sortBy(col.key)" :class="{sorted:sortCol===col.key}" :style="'width:'+col.w+';position:relative'">
                    <span x-text="col.label"></span><span class="sort-arrow" x-text="sortCol===col.key?(sortDir==='asc'?'▲':'▼'):'⇅'"></span>
                    <div class="resize-handle" @mousedown.stop.prevent="startResize($event, col)"></div>
                  </th>
                </template>
                <th style="width:80px;text-align:center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <template x-if="paginatedDomains().length===0">
                <tr>
                  <td :colspan="colspan()" style="text-align:center; padding: 60px 20px">
                    <div class="empty-state">
                      <div class="icon" x-text="stageIcon(stage)"></div>
                      <div class="msg">No matches found in <strong x-text="stage"></strong></div>
                      <div style="margin-top:10px; font-size:0.85rem; color:var(--txt3)">
                        Try adjusting your filters or <a href="#" @click.prevent="resetFilters()" style="color:var(--accent); text-decoration:underline; font-weight:700">Clear all filters</a>
                      </div>
                    </div>
                  </td>
                </tr>
              </template>
              <template x-for="(d,i) in paginatedDomains()" :key="d.id">
                <tr :class="{selected:selected.includes(d.id),'locked-row':d.locked}" @click="if(!['INPUT','SELECT','BUTTON','A'].includes($event.target.tagName)) toggleSelect(d.id)">
                  <td x-show="showCheckboxes"><input type="checkbox" :value="d.id" :checked="selected.includes(d.id)" @change="toggleSelect(d.id)"></td>
                  <td x-show="showNumbers" style="color:var(--txt3);font-size:.76rem" x-text="(perPage === 'all' ? 0 : (currentPage - 1) * perPage) + i + 1"></td>
                  <template x-for="col in visibleColumns" :key="col.key">
                    <td :style="'width:'+col.w">
                      <template x-if="col.key==='name'"><input type="text" class="inline-edit-input domain-name" :class="{'is-locked':d.locked}" :value="d.name" @change="setField(d,'name',$event.target.value)" :disabled="d.locked"></template>
                      <template x-if="col.key==='registrar'"><span x-text="applyAlias(d.registrar)||'—'" :class="{'badge-pill badge-gray':!d.registrar}" :style="(d.registrar ? 'color:var(--txt);font-weight:600' : 'font-size:.72rem')"></span></template>
                      <template x-if="col.key==='age'"><div style="text-align:right;color:var(--txt);font-weight:500" x-text="d.age!=null?(Math.floor(d.age)+'y '+(Math.round((d.age%1)*12))+'m'):'—'"></div></template>
                      <template x-if="col.key==='regDate'"><div class="mono text-xs" x-text="d.regDate||'—'"></div></template>
                      <template x-if="col.key==='expiryDays'"><div style="text-align:right"><span x-show="d.expiryDays!=null" class="badge-pill" :class="urgencyClass(d.expiryDays)" x-text="d.expiryDays+'d'"></span><span x-show="d.expiryDays==null">—</span></div></template>
                      <template x-if="col.key==='expDate'"><div class="mono text-xs" x-text="d.expDate||'—'"></div></template>
                      <template x-if="col.key==='cost'"><input type="number" class="inline-edit-input" style="text-align:right;font-family:var(--mono);font-size:.8rem;font-weight:700" :value="((d.acquiredCost||0)+(d.acquiredFee||0))" @change="setField(d,'acquiredCost',parseFloat($event.target.value)-(d.acquiredFee||0))" :disabled="d.locked" :readonly="d.acquiredCost > 0" :title="d.acquiredCost > 0 ? 'Locked. Edit via View Details for safety.' : 'Input cost basis'" step="0.01"></template>
                      <template x-if="col.key==='fee'"><input type="number" class="inline-edit-input" style="text-align:right;font-family:var(--mono);font-size:.8rem" :value="d.acquiredFee" @change="setField(d,'acquiredFee',parseFloat($event.target.value))" :disabled="d.locked" step="0.01"></template>
                      <template x-if="col.key==='targetPrice'"><input type="number" class="inline-edit-input" style="text-align:right;font-family:var(--mono);font-size:.8rem;color:var(--accent)" :value="d.targetPrice" @change="setField(d,'targetPrice',parseFloat($event.target.value))" :disabled="d.locked" step="0.01"></template>
                      <template x-if="col.key==='liqPrice'"><input type="number" class="inline-edit-input" style="text-align:right;font-family:var(--mono);font-size:.8rem;color:var(--amber)" :value="d.liquidationPrice" @change="setField(d,'liquidationPrice',parseFloat($event.target.value))" :disabled="d.locked" step="0.01"></template>
                      <template x-if="col.key==='nameserver'"><div style="font-size:.76rem;color:var(--txt2);max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" :title="d.nameserver" x-text="applyAlias(d.nameserver)||'—'"></div></template>
                      <template x-if="col.key==='plan'"><select class="inline-select" :value="d.plan" :disabled="d.locked" @change="setField(d,'plan',$event.target.value)"><template x-for="p in planOptions" :key="p"><option :value="p" :selected="d.plan===p" x-text="p"></option></template></select></template>
                      <template x-if="col.key==='state'"><select class="inline-select" :value="d.state" :disabled="d.locked" @change="setField(d,'state',$event.target.value)"><template x-for="e in execOptions" :key="e"><option :value="e" :selected="d.state===e" x-text="e"></option></template></select></template>
                      <template x-if="col.key==='venues'"><div class="venue-trigger" @click.stop="openVenueEditor(d,$event)" style="display:flex;flex-wrap:wrap;gap:2px;min-height:22px"><template x-for="v in (d.venues||[])" :key="v"><span class="tag-pill" :class="getVenueClass(v)" x-text="v"></span></template><span x-show="!d.venues||!d.venues.length||d.venues[0]==='Not Set'" class="text-muted text-sm">+ venue</span></div></template>
                      <template x-if="col.key==='status'"><span class="badge-pill" :class="statusBadge(d)" x-text="getStatus(d)"></span></template>
                      <template x-if="col.key==='advice'"><span class="advice-pill" :class="adviceClass(d)" x-text="getAdvice(d)"></span></template>
                    </td>
                  </template>
                  <td class="col-actions">
                    <div class="qa-group" style="justify-content:center">
                      <button class="btn btn-xs btn-secondary" @click="openDetail(d)" title="View Details">📋</button>
                      <button x-show="d.stage!=='Inbox'" class="btn btn-xs" @click="toggleLock(d)" :title="d.locked?'Unlock Domain':'Lock Domain'" x-text="d.locked?'🔒':'🔓'"></button>
                      <template x-if="d.stage==='Inbox'&&!d.locked"><button class="btn btn-xs btn-primary" @click="moveTo(d,'Journey')" title="Move to Journey">→</button></template>
                      <template x-if="d.stage==='Trash'"><button class="btn btn-xs btn-success" @click="moveTo(d,'Inbox')" title="Restore to Inbox">↩</button><button class="btn btn-xs btn-danger" @click="permanentDelete(d)" title="Delete Forever">✕</button></template>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </template>

      <!-- Archive Card View (Desktop Only Stage) -->
      <template x-if="stage==='Archive'">
        <div class="archive-card-grid desktop-only grid" style="margin-top:10px">
          <template x-for="d in paginatedDomains()" :key="d.id">
            <div class="a-card" :class="d.salePrice > 0 ? 'is-sold' : 'is-dropped'" @click="openArchiveDetail(d)">
              <div class="a-header">
                <div class="name" x-text="d.name"></div>
                <div class="a-badge" :class="d.salePrice > 0 ? 'sold' : 'dropped'" x-text="d.salePrice > 0 ? 'SOLD' : 'DROPPED'"></div>
              </div>
              
              <div class="a-hero">
                <div class="price" x-text="d.salePrice > 0 ? fmtCurrency(d.salePrice) : 'RELEASED'"></div>
                <div class="date" x-text="d.saleDate"></div>
              </div>
              
              <div class="a-details">
                <div class="a-stat">
                  <div class="label">Basis</div>
                  <div class="value" x-text="fmtCurrency((parseFloat(d.acquiredCost)||0)+(parseFloat(d.acquiredFee||0)))"></div>
                </div>
                <div class="a-stat net">
                  <div class="label">Net profit</div>
                  <div class="value" x-text="fmtCurrency(domainNet(d))"></div>
                </div>
                <div class="a-stat roi">
                  <div class="label">ROI</div>
                  <div class="value" x-text="calcROI(d).toFixed(1) + '%'"></div>
                </div>
              </div>
              
              <div class="a-footer">
                <div class="a-meta"><span class="icon">⏳</span> Hold: <span x-text="fmtHold(d)"></span></div>
                <div class="a-meta"><span class="icon">🛤</span> Path: <span x-text="d.plan + ' → ' + d.state + ' → ' + (d.saleVenue||'—')"></span></div>
                <div class="a-meta"><span class="icon">🏢</span> Reg: <span x-text="applyAlias(d.registrar)||'—'"></span></div>
              </div>
            </div>
          </template>
        </div>
      </template>

      <!-- MOBILE CARD VIEW -->
      <div class="tab-main mobile-only" style="padding-top:0">
        <template x-if="paginatedDomains().length===0"><div class="empty-state"><div class="icon" x-text="stageIcon(stage)"></div><div class="msg">No domains here</div></div></template>
        <template x-for="d in paginatedDomains()" :key="d.id">
          <div class="m-card" @click="if(!['INPUT','SELECT','BUTTON','A'].includes($event.target.tagName)) openDetail(d)">
            <div class="m-card-header">
              <div class="m-card-title" x-text="d.name"></div>
              <div class="flex gap-2">
                 <button class="btn btn-xs btn-secondary" style="padding:4px" @click.stop="fetchOneRDAP(d)" :disabled="d.locked">📡</button>
                 <template x-if="d.stage!=='Inbox'"><button class="icon-btn" style="width:28px;height:28px" @click.stop="toggleLock(d)" x-text="d.locked?'🔒':'🔓'"></button></template>
                 <template x-if="d.stage==='Inbox'"><button class="btn btn-xs btn-primary" style="height:28px;padding:0 8px;font-weight:800" @click.stop="moveTo(d,'Journey')">→ Journey</button></template>
                 <template x-if="d.stage==='Trash'"><button class="btn btn-xs btn-success" style="height:28px;padding:0 8px" @click.stop="moveTo(d,'Inbox')">↩</button></template>
                 <template x-if="d.stage==='Trash'"><button class="btn btn-xs btn-danger" style="height:28px;padding:0 8px" @click.stop="permanentDelete(d)">✕</button></template>
              </div>
            </div>
            
            <div class="m-card-stats">
              <template x-if="stage!=='Archive'">
                <div class="flex items-center gap-2" style="width:100%">
                  <span :class="d.expiryDays!=null?urgencyClass(d.expiryDays):''" x-text="d.expiryDays!=null?d.expiryDays+'d':'—'"></span>
                  <span class="dot">•</span>
                  <span x-text="applyAlias(d.registrar)||'—'"></span>
                  <span class="dot">•</span>
                  <span x-text="d.age!=null?(Math.floor(d.age)+'y '+(Math.round((d.age%1)*12))+'m'):'—'"></span>
                  <template x-if="d.targetPrice">
                    <span style="color:var(--accent);margin-left:auto;font-weight:800" x-text="'$'+d.targetPrice"></span>
                  </template>
                </div>
              </template>
              <template x-if="stage==='Archive'">
                <div class="flex items-center justify-between" style="width:100%">
                  <div class="flex flex-col">
                    <span x-text="d.saleDate" class="mono text-xs" style="color:var(--txt3)"></span>
                    <span x-text="d.saleVenue||'—'" class="text-xs font-bold"></span>
                  </div>
                  <div class="text-right">
                    <span style="font-weight:900;font-size:1.1rem;color:var(--green)" x-show="d.salePrice > 0" x-text="fmtCurrency(d.salePrice)"></span>
                    <span style="font-weight:900;color:var(--txt3);opacity:0.6" x-show="d.salePrice <= 0">RELEASED</span>
                  </div>
                </div>
              </template>
            </div>

            <div class="m-card-badges">
               <template x-if="stage!=='Archive'">
                 <div class="flex gap-1 flex-wrap">
                   <span class="badge-pill" :class="statusBadge(d)" style="font-size:9px;padding:2px 6px" x-text="d.plan"></span>
                   <span class="advice-pill" style="font-size:9px;padding:2px 6px" :class="adviceClass(d)" x-text="getStatus(d)"></span>
                   <template x-for="v in (d.venues||[]).slice(0,3)" :key="v">
                     <span class="tag-pill" style="font-size:9px;padding:1px 4px;border:none;background:var(--bg3)" :class="getVenueClass(v)" x-text="v"></span>
                   </template>
                 </div>
               </template>
               <template x-if="stage==='Archive'">
                 <div class="flex gap-2 items-center" style="width:100%">
                   <span class="badge-pill" :class="d.salePrice > 0 ? 'badge-green' : 'badge-red'" x-text="d.salePrice > 0 ? 'SOLD' : 'DROPPED'"></span>
                   <span class="text-xs text-muted" x-text="d.plan + ' → ' + d.state"></span>
                   <span style="margin-left:auto" class="badge-pill" :class="domainNet(d) >= 0 ? 'badge-green' : 'badge-red'" x-text="'Net: ' + fmtCurrency(domainNet(d))"></span>
                 </div>
               </template>
            </div>
          </div>
        </template>
      </div>
    </div>
    </template>

    <!-- ===== REGISTRARS TAB ===== -->
    <template x-if="mainTab==='registrars'">
      <div class="tab-main">
        <div style="margin-bottom:4px"><h2 style="font-size:1.6rem;font-weight:800;letter-spacing:-1px">Registrars</h2><p class="text-muted" x-text="uniqueRegistrars.length+' registrars'"></p></div>
        <div class="card-grid">
          <template x-for="(r,i) in registrarStats()" :key="r.name">
            <div class="entity-card" :style="'animation-delay:'+(i*0.04)+'s'" @click="viewFilteredDomains('registrar', r.name)">
              <div class="name" x-text="r.name"></div>
              <div class="stat"><span class="label">Domains</span><span class="value" x-text="r.count"></span></div>
              <div class="stat"><span class="label">Invested</span><span class="value" x-text="fmtCurrency(r.totalCost)"></span></div>
              <div class="stat"><span class="label">Sold</span><span class="value good" x-text="r.sold"></span></div>
              <div class="stat"><span class="label">Revenue</span><span class="value good" x-text="fmtCurrency(r.revenue)"></span></div>
            </div>
          </template>
        </div>
      </div>
    </template>

    <!-- ===== VENUES TAB ===== -->
    <template x-if="mainTab==='venues'">
      <div class="tab-main">
        <div style="margin-bottom:4px"><h2 style="font-size:1.6rem;font-weight:800;letter-spacing:-1px">Venues</h2><p class="text-muted" x-text="uniqueVenues.length+' active venues'"></p></div>
        <div class="card-grid">
          <template x-for="(v,i) in venueStats()" :key="v.name">
            <div class="entity-card" :style="'animation-delay:'+(i*0.04)+'s'" @click="viewFilteredDomains('venue', v.name)">
              <div class="name" x-text="v.name"></div>
              <div class="stat"><span class="label">Domains</span><span class="value" x-text="v.count"></span></div>
              <div class="stat"><span class="label">Sold</span><span class="value good" x-text="v.sold"></span></div>
              <div class="stat"><span class="label">Revenue</span><span class="value good" x-text="fmtCurrency(v.revenue)"></span></div>
            </div>
          </template>
        </div>
      </div>
    </template>

    <!-- ===== LEDGER HUB (HISTORY + ALIASES) ===== -->
    <template x-if="mainTab==='history'">
      <div class="ledger-hub">
        <!-- LEFT: ACTIVITY FEED (70%) -->
        <div class="ledger-main">
          <div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center">
            <div><h2 style="font-size:1.5rem;font-weight:850; letter-spacing:-0.5px">Activity Ledger</h2><p class="text-muted text-sm" x-text="filteredEvents().length + ' actions in view'"></p></div>
            <button class="btn btn-primary" @click="showAddHistory=true">📝 Log Action</button>
          </div>

          <div class="toolbar" style="margin-bottom:20px; padding: 12px 20px; gap: 20px">
            <div class="filter-group" style="flex:1">
              <label>Search Feed:</label>
              <input type="text" x-model="historySearch" placeholder="Keywords (e.g. Afternic, DNS)..." style="font-size:.82rem">
            </div>
            <div class="filter-group">
              <label>Category:</label>
              <select x-model="historyTypeFilter" style="font-size:.82rem; font-weight:700">
                <option value="">All Categories</option>
                <template x-for="t in ['sold','listed','auction','renewed','transferred','added','note']"><option :value="t" x-text="t.toUpperCase()"></option></template>
              </select>
            </div>
          </div>

          <div class="history-feed">
            <template x-for="(e,i) in filteredEvents()" :key="e._key">
              <div class="history-entry" style="border-left: 4px solid; cursor:default" :style="{'border-left-color': 'var(--'+eventDotColor(e.type)+')'}">
                 <div style="font-size: 1.5rem; width: 40px; display:flex; align-items:center; justify-content:center; opacity: 0.8">
                   <span x-text="e.type==='sold'?'💰':(e.type==='renewed'?'🔄':(e.type==='listed'?'🏷':(e.type==='auction'?'🔨':(e.type==='transferred'?'↗':'📝'))))"></span>
                 </div>
                 <div class="history-body">
                   <div class="history-top">
                     <div style="display:flex; flex-direction:column">
                       <span class="history-domain" @click="openDetailById(e.domainId)" style="font-size: 1rem; font-weight:900" x-text="e.domainName"></span>
                       <span style="font-weight:800; font-size: 0.65rem; color: var(--txt3); text-transform: uppercase; letter-spacing: 0.5px" x-text="eventLabel(e.type)"></span>
                     </div>
                     <div style="text-align: right">
                       <span class="history-date" style="font-weight:700" x-text="e.date"></span>
                       <template x-if="e.cost">
                          <div style="font-weight: 800; font-size: 0.9rem; margin-top:2px" :class="e.cost < 0 ? 'text-green' : 'text-red'" x-text="(e.cost < 0 ? '+' : '-') + fmtCurrency(Math.abs(e.cost))"></div>
                       </template>
                     </div>
                   </div>
                   <div class="history-notes" x-show="e.notes" style="background: var(--bg3); padding: 10px 14px; border-radius: 8px; border: 1px solid var(--bdr2); font-style: italic" x-text="e.notes"></div>
                 </div>
              </div>
            </template>
          </div>
        </div>

        <!-- RIGHT: GLOBAL ALIASES (40%) -->
        <div class="ledger-side">
          <div class="info-card" style="height: 100%; max-height: 100%; display: flex; flex-direction: column; overflow: hidden">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-shrink: 0">
              <h4 style="margin-bottom:0">Global Aliases</h4>
              <button class="icon-btn" style="width:28px; height:28px" @click="aliasesLocked = !aliasesLocked; persist();">
                <span x-text="aliasesLocked ? '🔓' : '🔒'"></span>
              </button>
            </div>
            
            <div x-show="!aliasesLocked" class="flex flex-col gap-2" style="background:var(--bg3); padding:10px; border-radius:var(--r); border:1px solid var(--bdr); margin-bottom:12px; flex-shrink: 0" x-transition>
              <input type="text" x-ref="aliasOrig" placeholder="Text to replace..." style="font-size:.8rem">
              <input type="text" x-ref="aliasNew" placeholder="Alias (Short name)..." style="font-size:.8rem">
              <button class="btn btn-primary btn-sm" style="width:100%" @click="if($refs.aliasOrig.value){ aliases.push({original:$refs.aliasOrig.value, alias:$refs.aliasNew.value}); $refs.aliasOrig.value=''; $refs.aliasNew.value=''; persist(); }">Add Alias</button>
            </div>

            <div class="alias-list" :class="{'is-locked': aliasesLocked}" style="flex:1; overflow-y:scroll; padding-right: 8px">
              <template x-for="(a, idx) in aliases" :key="idx">
                <div class="alias-item" style="padding: 10px; border-bottom: 1px solid var(--bdr2); display:flex; justify-content:space-between; align-items:center">
                  <div style="display:flex; flex-direction:column; gap:2px">
                    <span class="text-xs text-muted" x-text="a.original"></span>
                    <span class="font-bold text-sm" x-text="a.alias || '—'"></span>
                  </div>
                  <div x-show="!aliasesLocked" class="flex gap-1">
                    <button class="icon-btn" style="padding:4px" @click="if(confirm('Delete?')) { aliases.splice(idx,1); persist(); }">✕</button>
                  </div>
                </div>
              </template>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- ===== INSIGHTS TAB ===== -->
    <template x-if="mainTab==='insights'">
      <div class="main p-20">
        <div class="dashboard-grid">
          <!-- Triple Totals Counter -->
          <div class="info-card" style="grid-column: 1 / -1; background: var(--bg2); border: 1px solid var(--bdr); display: flex; gap: 20px; padding: 24px;">
            <div style="flex: 1;">
              <div class="text-xs text-muted uppercase font-bold tracking-wider mb-5">Active Inventory</div>
              <div style="font-size: 2rem; font-weight: 900; line-height: 1;" x-text="getTripleTotals().active"></div>
              <div class="text-xs text-muted mt-5">Inbox + Journey</div>
            </div>
            <div style="width: 1px; background: var(--bdr);"></div>
            <div style="flex: 1;">
              <div class="text-xs text-muted uppercase font-bold tracking-wider mb-5">Lifetime Portfolio</div>
              <div style="font-size: 2rem; font-weight: 900; line-height: 1;" x-text="getTripleTotals().lifetime"></div>
              <div class="text-xs text-muted mt-5">Excludes Trash</div>
            </div>
            <div style="width: 1px; background: var(--bdr);"></div>
            <div style="flex: 1;">
              <div class="text-xs text-muted uppercase font-bold tracking-wider mb-5">Total Registry</div>
              <div style="font-size: 2rem; font-weight: 900; line-height: 1;" x-text="getTripleTotals().db"></div>
              <div class="text-xs text-muted mt-5">Full database history</div>
            </div>
          </div>

          <!-- Financial Projection -->
          <div class="info-card">
            <h4>Financial Intelligence</h4>
            <div class="row align-center space-between mt-10">
              <div>
                <div class="text-sm text-muted">Total Basis</div>
                <div class="font-bold" x-text="fmtCurrency(totalInvested())"></div>
              </div>
              <div class="text-right">
                <div class="text-sm text-muted">Est. Revenue</div>
                <div class="font-bold text-green" x-text="fmtCurrency(calculateProjectedRevenue())"></div>
              </div>
            </div>
            <div class="progress-container mt-15" style="height: 8px; background: var(--bg3); border-radius: 4px; overflow: hidden;">
              <div :style="'width: ' + Math.min(100, (totalInvested() / (calculateProjectedRevenue()||1) * 100)) + '%; height: 100%; background: var(--accent)'"></div>
            </div>
            <div class="text-xs text-muted mt-5">Investment is <span x-text="Math.round(totalInvested() / (calculateProjectedRevenue()||1) * 100)"></span>% of projected exit value.</div>
          </div>

          <!-- TLD Distribution -->
          <div class="info-card">
            <h4>TLD Concentration</h4>
            <div class="mt-10" style="display: flex; flex-direction: column; gap: 8px;">
              <template x-for="tld in getInsightStats().tlds.slice(0, 5)">
                <div class="row align-center space-between">
                  <div style="display: flex; align-items: center; gap: 10px; flex: 1;">
                    <div style="width: 45px; font-weight: 800; font-family: var(--mono); font-size: 0.8rem;" x-text="tld.name"></div>
                    <div style="flex: 1; height: 6px; background: var(--bg3); border-radius: 3px; overflow: hidden;">
                      <div :style="'width: ' + (tld.count / getTripleTotals().lifetime * 100) + '%; height: 100%; background: var(--purple)'"></div>
                    </div>
                  </div>
                  <div class="text-sm font-bold ml-10" x-text="tld.count"></div>
                </div>
              </template>
            </div>
          </div>

          <!-- Strategy Outlook -->
          <div class="info-card">
            <h4>Strategy Distribution</h4>
            <div class="mt-10" style="display: flex; flex-direction: column; gap: 8px;">
              <template x-for="plan in getInsightStats().plans">
                <div class="row align-center space-between">
                  <div style="display: flex; align-items: center; gap: 10px; flex: 1;">
                    <div style="width: 80px; font-weight: 700; font-size: 0.75rem;" x-text="plan.name"></div>
                    <div style="flex: 1; height: 6px; background: var(--bg3); border-radius: 3px; overflow: hidden;">
                      <div :style="'width: ' + (plan.count / getTripleTotals().lifetime * 100) + '%; height: 100%; background: var(--green)'"></div>
                    </div>
                  </div>
                  <div class="text-sm font-bold ml-10" x-text="plan.count"></div>
                </div>
              </template>
            </div>
          </div>

          <!-- Health Matrix -->
          <div class="info-card">
            <h4>Portfolio Health</h4>
            <div class="mt-10" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
              <div class="stat-sub-card" style="background: var(--bg3); padding: 12px; border-radius: 8px; text-align: center; cursor: pointer;" @click="filterPlan='Undecided'; mainTab='domains'; stage='all'; persist()">
                <div class="text-xs text-muted uppercase font-bold">Unplanned</div>
                <div class="font-bold text-lg" x-text="countPlan('Undecided')"></div>
              </div>
              <div class="stat-sub-card" style="background: var(--bg3); padding: 12px; border-radius: 8px; text-align: center; cursor: pointer;" @click="filterStatus='Pending'; mainTab='domains'; stage='all'; persist()">
                <div class="text-xs text-muted uppercase font-bold">Pending</div>
                <div class="font-bold text-lg" x-text="countStatus('Pending') + countStatus('Partial')"></div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </template>

  </div><!-- /content -->

  <!-- MODALS PORTAL -->
  <!-- Venue Dropdown Portal -->
  <div x-show="venueDropdown.open" x-transition @click.outside="venueDropdown.open=false" class="venue-dropdown" 
    :style="'position:fixed; left:'+venueDropdown.x+'px; z-index:9100; ' + (venueDropdown.position === 'up' ? 'bottom:' + (window.innerHeight - venueDropdown.y) + 'px;' : 'top:'+venueDropdown.y+'px;')">
    <div style="font-size:0.65rem; font-weight:800; color:var(--txt3); margin-bottom:4px; padding:0 4px; text-transform:uppercase">Execution Venues</div>
    <template x-for="v in getFilteredVenues(venueDropdown.domain)" :key="v">
      <label @click="toggleVenueOnDomain(venueDropdown.domain,v)">
        <input type="checkbox" :checked="venueDropdown.domain&&(venueDropdown.domain.venues||[]).includes(v)">
        <span x-text="v"></span>
      </label>
    </template>
  </div>

  <!-- Detail Modal -->
  <template x-if="detailDomain">
    <div class="modal-overlay" @click.self="detailDomain=null">
      <div class="modal" x-transition>
        <div class="modal-header" style="display:flex; justify-content:space-between; align-items:flex-start">
          <div style="flex:1">
            <div style="font-size:1.5rem;font-weight:900;letter-spacing:-1px;line-height:1" x-text="detailDomain.name"></div>
            <div style="margin-top:6px;display:flex;gap:8px;align-items:center">
              <span class="badge-pill" :class="statusBadge(detailDomain)" x-text="getStatus(detailDomain)"></span>
              <span class="text-muted text-sm" x-text="detailDomain.registrar"></span>
            </div>
          </div>
          <div style="display:flex; gap:8px; align-items:center; margin-left:16px">
            <button class="btn btn-sm btn-ghost" style="color:var(--red); font-weight:700" 
                    @click="if(confirm('Delete this domain?')){ permanentDelete(detailDomain); detailDomain=null; }">🗑 Delete</button>
            <template x-if="detailDomain.stage==='Journey'">
              <button class="btn btn-sm btn-primary" style="font-weight:700" 
                      @click="activeDetailTab='outcome'; archiveForm.price=detailDomain.targetPrice||0;">🚀 Finish Journey</button>
            </template>
            <div style="width:1px; height:24px; background:var(--bdr); margin:0 4px"></div>
            <button class="modal-close-x" style="position:static; padding:0; width:32px; height:32px" @click="detailDomain=null" title="Close">✕</button>
          </div>
        </div>
        
        <div class="modal-tabs">
          <button class="mtab" :class="{active: activeDetailTab==='overview'}" @click="activeDetailTab='overview'">Overview</button>
          <button class="mtab" :class="{active: activeDetailTab==='history'}" @click="activeDetailTab='history'">Notes & Activity</button>
          <template x-if="detailDomain.stage==='Journey'">
            <button class="mtab" :class="{active: activeDetailTab==='outcome'}" @click="activeDetailTab='outcome'">Journey Outcome</button>
          </template>
        </div>
        
        <div class="modal-body">
          <!-- OVERVIEW TAB -->
          <div x-show="activeDetailTab==='overview'" x-transition>
            <div class="info-card">
              <h4>Strategy</h4>
              <div class="form-row" style="margin-bottom:0">
                <div class="info-row"><span class="label">Plan</span><select :value="detailDomain.plan" @change="setField(detailDomain,'plan',$event.target.value)"><template x-for="p in planOptions"><option :value="p" x-text="p"></option></template></select></div>
                <div class="info-row"><span class="label">State</span><select :value="detailDomain.state" @change="setField(detailDomain,'state',$event.target.value)"><template x-for="e in execOptions"><option :value="e" x-text="e"></option></template></select></div>
              </div>
            </div>

            <div class="info-card">
              <h4>Registry & Timeline</h4>
              <div class="form-row" style="margin-bottom:8px">
                <div class="info-row"><span class="label">Registrar</span><input type="text" :value="detailDomain.registrar" @change="setField(detailDomain,'registrar',$event.target.value)" placeholder="Registrar"></div>
                <div class="info-row"><span class="label">NS</span><input type="text" :value="detailDomain.nameserver" @change="setField(detailDomain,'nameserver',$event.target.value)" placeholder="Nameservers"></div>
              </div>
              <div class="form-row" style="margin-bottom:0">
                <div class="info-row"><span class="label">Registered</span><input type="date" :value="detailDomain.regDate" @change="setField(detailDomain,'regDate',$event.target.value)"></div>
                <div class="info-row"><span class="label">Expires</span><input type="date" :value="detailDomain.expDate" @change="setField(detailDomain,'expDate',$event.target.value)"></div>
              </div>
            </div>

            <div class="info-card">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px">
                <h4>Financial Performance</h4>
                <div style="font-size:0.7rem; font-weight:800; color:var(--txt3)">Basis: <span style="color:var(--txt)" x-text="fmtCurrency((detailDomain.acquiredCost||0)+(detailDomain.acquiredFee||0))"></span></div>
              </div>
              <div class="form-row" style="margin-bottom:8px">
                 <div class="info-row"><span class="label">Acquired Cost</span><input type="number" step="0.01" :value="detailDomain.acquiredCost" @change="setField(detailDomain,'acquiredCost',parseFloat($event.target.value))"></div>
                 <div class="info-row"><span class="label">Renewal Fee</span><input type="number" step="0.01" :value="detailDomain.acquiredFee" @change="setField(detailDomain,'acquiredFee',parseFloat($event.target.value))"></div>
              </div>
              <div class="form-row" style="margin-bottom:0">
                 <div class="info-row"><span class="label">Target Price</span><input type="number" step="0.01" style="color:var(--accent);font-weight:800" :value="detailDomain.targetPrice" @change="setField(detailDomain,'targetPrice',parseFloat($event.target.value))"></div>
                 <div class="info-row"><span class="label">Liquidation</span><input type="number" step="0.01" style="color:var(--amber)" :value="detailDomain.liquidationPrice" @change="setField(detailDomain,'liquidationPrice',parseFloat($event.target.value))"></div>
              </div>
            </div>

            <div class="info-card" style="margin-bottom:0">
              <h4>Active Listings</h4>
              <div class="multi-check" style="margin-top:4px">
                <template x-for="v in getFilteredVenues(detailDomain)">
                  <label :class="{checked: (detailDomain.venues||[]).includes(v)}">
                     <input type="checkbox" :checked="(detailDomain.venues||[]).includes(v)" @change="toggleVenueOnDomain(detailDomain,v)"> 
                     <span x-text="v"></span>
                  </label>
                </template>
              </div>
            </div>
          </div>

          <!-- HISTORY TAB -->
          <div x-show="activeDetailTab==='history'" x-transition>
            <div class="info-card">
               <h4>Management Notes</h4>
               <textarea style="width:100%; min-height:120px; padding:12px; font-size:.85rem; background:var(--bg3); border:none; border-radius:8px; line-height:1.5" :value="detailDomain.notes" @change="setField(detailDomain,'notes',$event.target.value)" placeholder="Enter history or strategy notes..."></textarea>
            </div>

            <div class="info-card" style="margin-bottom:0">
              <h4>Activity Feed</h4>
              <div class="timeline" style="margin-top:8px">
                <template x-if="!(detailDomain.events||[]).length"><div class="text-muted text-sm" style="padding:20px 0; text-align:center">No activity recorded yet</div></template>
                <template x-for="e in [...(detailDomain.events||[])].reverse()">
                  <div class="timeline-event">
                    <div class="timeline-dot" :class="eventDotColor(e.type)" style="margin-top:4px"></div>
                    <div class="timeline-content">
                      <div class="timeline-header"><span style="font-weight:800;font-size:0.8rem" x-text="eventLabel(e.type)"></span><span x-text="e.date" style="font-size:0.7rem;opacity:0.6"></span></div>
                      <div class="timeline-notes" x-show="e.notes" x-text="e.notes"></div>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </div>

          <!-- JOURNEY OUTCOME TAB -->
          <div x-show="activeDetailTab==='outcome'" x-transition>
            <div class="info-card" style="background:var(--accentBg); border-color:var(--accent)">
              <h4 style="color:var(--accent)">Capture Results</h4>
              <div style="display:flex; gap:8px; margin-bottom:16px">
                <button class="btn btn-xs" style="flex:1; height:32px" :class="archiveForm.outcome==='sold'?'btn-primary':'btn-secondary'" @click="archiveForm.outcome='sold'">💰 Sold</button>
                <button class="btn btn-xs" style="flex:1; height:32px" :class="archiveForm.outcome==='dropped'?'btn-primary':'btn-secondary'" @click="archiveForm.outcome='dropped'">🗑 Dropped</button>
                <button class="btn btn-xs" style="flex:1; height:32px" :class="archiveForm.outcome==='developed'?'btn-primary':'btn-secondary'" @click="archiveForm.outcome='developed'">🛠 Developed</button>
              </div>

              <template x-if="archiveForm.outcome==='sold'">
                <div class="flex flex-col gap-3">
                  <div class="info-row"><span class="label">Sold Price</span><input type="number" step="0.01" x-model="archiveForm.price"></div>
                  <div class="info-row"><span class="label">Sale Venue</span>
                    <select x-model="archiveForm.venue">
                      <template x-for="v in venueOptions"><option :value="v" x-text="v"></option></template>
                    </select>
                  </div>
                </div>
              </template>

              <div class="form-group" style="margin-top:12px; margin-bottom:0">
                <label>Closing Note</label>
                <textarea x-model="archiveForm.note" style="min-height:60px; width:100%" placeholder="Final strategy highlights..."></textarea>
              </div>
            </div>

              <div style="margin-top:20px; border-top:1px solid var(--bdr); padding-top:20px">
                <button class="btn btn-primary" style="width:100%; height:48px; font-size:1rem; font-weight:800; border-radius:12px" @click="confirmArchive()">✓ Confirm & Save to Archive</button>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </template>

  <!-- Archive Detail Modal (Dedicated Editor) -->
  <template x-if="archiveDetailDomain">
    <div class="modal-overlay" @click.self="archiveDetailDomain=null">
      <div class="modal" x-transition style="border-top: 4px solid var(--accent)">
        <button class="modal-close-x" @click="archiveDetailDomain=null" title="Close">✕</button>
        
        <div class="modal-header" style="padding-bottom:15px">
          <div>
            <div class="text-xs text-muted font-bold uppercase tracking-wider" style="margin-bottom:4px">Archive Editor</div>
            <div style="font-size:1.8rem;font-weight:900;letter-spacing:-1.2px;line-height:1" x-text="archiveDetailDomain.name"></div>
            <div style="margin-top:8px;display:flex;gap:8px;align-items:center">
              <span class="a-badge" :class="archiveDetailDomain.salePrice > 0 ? 'sold' : 'dropped'" x-text="archiveDetailDomain.salePrice > 0 ? 'SOLD' : 'DROPPED'"></span>
              <span class="text-muted text-sm mono" x-text="archiveDetailDomain.saleDate"></span>
            </div>
          </div>
        </div>

        <div class="modal-body" style="padding-top:10px">
          <!-- Primary Results Card -->
          <div class="info-card" style="background:var(--accentBg); border-color:var(--accent)">
            <h4 style="color:var(--accent)">Outcome Metrics</h4>
            <div class="form-row">
               <div class="info-row"><span class="label">Sale Price</span><input type="number" step="0.01" :value="archiveDetailDomain.salePrice" @change="setField(archiveDetailDomain,'salePrice',parseFloat($event.target.value))"></div>
               <div class="info-row"><span class="label">Sale Venue</span>
                 <select :value="archiveDetailDomain.saleVenue" @change="setField(archiveDetailDomain,'saleVenue',$event.target.value)">
                   <template x-for="v in venueOptions"><option :value="v" x-text="v" :selected="archiveDetailDomain.saleVenue===v"></option></template>
                 </select>
               </div>
            </div>
            <div class="form-row" style="margin-top:12px">
               <div class="info-row"><span class="label">Net Profit</span><div class="font-bold" :class="domainNet(archiveDetailDomain) >= 0 ? 'text-green' : 'text-red'" x-text="fmtCurrency(domainNet(archiveDetailDomain))"></div></div>
               <div class="info-row"><span class="label">ROI (%)</span><div class="font-bold" x-text="calcROI(archiveDetailDomain).toFixed(1) + '%'"></div></div>
            </div>
          </div>

          <!-- Strategy History -->
          <div class="info-card">
            <h4>Journey Strategy</h4>
            <div class="form-row">
              <div class="info-row"><span class="label">Plan</span><select :value="archiveDetailDomain.plan" @change="setField(archiveDetailDomain,'plan',$event.target.value)"><template x-for="p in planOptions"><option :value="p" x-text="p" :selected="archiveDetailDomain.plan===p"></option></template></select></div>
              <div class="info-row"><span class="label">Execution</span><select :value="archiveDetailDomain.state" @change="setField(archiveDetailDomain,'state',$event.target.value)"><template x-for="e in execOptions"><option :value="e" x-text="e" :selected="archiveDetailDomain.state===e"></option></template></select></div>
            </div>
            <div class="form-row" style="margin-top:12px">
              <div class="info-row"><span class="label">Cost Basis</span><input type="number" step="0.01" :value="archiveDetailDomain.acquiredCost" @change="setField(archiveDetailDomain,'acquiredCost',parseFloat($event.target.value))"></div>
              <div class="info-row"><span class="label">Fees</span><input type="number" step="0.01" :value="archiveDetailDomain.acquiredFee" @change="setField(archiveDetailDomain,'acquiredFee',parseFloat($event.target.value))"></div>
            </div>
            <div class="form-row" style="margin-top:12px">
              <div class="info-row"><span class="label">Registrar</span><input type="text" :value="archiveDetailDomain.registrar" @change="setField(archiveDetailDomain,'registrar',$event.target.value)"></div>
              <div class="info-row"><span class="label">Acquired Date</span><input type="date" :value="archiveDetailDomain.regDate" @change="setField(archiveDetailDomain,'regDate',$event.target.value)"></div>
            </div>
          </div>

          <!-- Notes -->
          <div class="info-card" style="margin-bottom:0">
            <h4>Management Notes</h4>
            <textarea style="width:100%; min-height:100px; padding:12px; font-size:.85rem; background:var(--bg3); border:none; border-radius:8px; line-height:1.5" :value="archiveDetailDomain.notes" @change="setField(archiveDetailDomain,'notes',$event.target.value)" placeholder="Journey result notes..."></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn btn-danger" @click="if(confirm('Delete permanently?')){ permanentDelete(archiveDetailDomain); archiveDetailDomain=null; }">🗑 Delete</button>
          <div style="flex:1"></div>
          <button class="btn btn-secondary" @click="archiveDetailDomain=null" style="padding:0 30px; height:44px">Done</button>
        </div>
      </div>
    </div>
  </template>

  <!-- MOBILE SEARCH INPUT (Appears above bar when active) -->
  <template x-if="isMobile && stage==='search'">
    <div style="position:fixed;bottom:60px;left:0;right:0;padding:12px;background:var(--bg2);border-top:1px solid var(--bdr);z-index:1001;box-shadow:0 -4px 12px rgba(0,0,0,0.2)">
      <div style="max-width:350px;margin:0 auto;position:relative">
        <input type="text" x-model="search" placeholder="Search domains..." style="width:100%;background:var(--bg);border-radius:20px;padding:10px 16px 10px 36px;font-size:1.0rem;border:1px solid var(--accent)" x-init="$el.focus()">
        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);opacity:.5">🔍</span>
      </div>
    </div>
  </template>

  <!-- MOBILE BOTTOM NAV -->
  <aside class="sidebar mobile-only" style="overflow-x:auto; -webkit-overflow-scrolling:touch; width:100% !important; max-width:100% !important; padding: 0">
     <div class="snav-container" style="display:flex; width:max-content; padding: 0 10px">
        <template x-for="item in navItems" :key="item.id">
           <button @click="if(item.id==='search'){stage='search'; mainTab='domains'} else {goto(item.id)}"
             style="flex: 0 0 auto; width: 70px; display: flex; flex-direction: column; align-items: center; background:transparent; padding: 10px 0; gap: 2px"
             class="snav" :class="((stage===item.stage && mainTab===item.tab) || (item.id==='search' && stage==='search'))?'active':''">
              <div class="icon" x-text="item.icon" style="font-size:1.3rem"></div>
              <div class="label" x-text="item.label" style="font-size:0.6rem; font-weight:700"></div>
           </button>
        </template>
     </div>
  </aside>

  <!-- Import Modal (File Upload) -->
  <div class="modal-overlay" x-show="showImportCSV" x-transition @click.self="showImportCSV=false" style="display:none">
    <div class="modal house" style="max-width:550px">
      <div class="modal-header">
        <div style="display:flex; align-items:center; gap:12px">
          <div style="background:var(--accentBg); color:var(--accent); width:36px; height:36px; display:flex; align-items:center; justify-content:center; border-radius:10px; font-size:1.2rem">⤓</div>
          <h2 style="margin:0">Import Portfolio</h2>
        </div>
        <button class="icon-btn" @click="showImportCSV=false">✕</button>
      </div>
      <div class="modal-body" style="padding:24px">
        <div style="display:flex; flex-direction:column; gap:20px">
          <!-- CSV Upload -->
          <div class="info-card" style="margin-bottom:0; border-style:dashed; border-width:2px; background:var(--accentBg); border-color:var(--accent); text-align:center; padding:30px">
            <h4 style="color:var(--accent); font-size:0.9rem">Step 1: Choose Your Portfolio File</h4>
            <p class="text-sm text-muted" style="margin-bottom:20px">Upload domain list, registrars, and prices in CSV format.</p>
            <input type="file" accept=".csv" @change="handleCSVFile($event)" id="csv-upload" style="display:none">
            <button class="btn btn-primary" style="width:200px; margin:0 auto" @click="document.getElementById('csv-upload').click()">
              <span x-show="!csvInput">📁 Choose CSV File</span>
              <span x-show="csvInput">🔄 Change File</span>
            </button>
            <div style="margin-top:15px">
              <a href="#" class="text-xs" style="text-decoration:underline; font-weight:700" @click.prevent="downloadSampleCSV()">Download Sample Template (Updated)</a>
            </div>
          </div>

          <!-- Status Indicator -->
          <div x-show="csvInput" style="padding:15px; border-radius:12px; background:var(--bg3); border:1px solid var(--bdr); animation: fadeIn 0.3s ease">
            <div style="display:flex; justify-content:space-between; align-items:center">
              <div style="font-size:0.85rem; font-weight:800; color:var(--txt)">
                <span x-show="!csvPreview.length" style="color:var(--red)">⚠️ No valid domains found</span>
                <span x-show="csvPreview.length" style="color:var(--green)">✅ <span x-text="csvPreview.length"></span> domains ready to import</span>
              </div>
              <button class="btn btn-xs btn-ghost" @click="csvInput=''; csvPreview=[]; document.getElementById('csv-upload').value=''">✕ Clear</button>
            </div>
            
            <div x-show="csvPreview.length" style="margin-top:12px; border-top:1px solid var(--bdr2); padding-top:12px">
              <div class="text-xs text-muted" style="margin-bottom:8px; font-weight:700; text-transform:uppercase">Preview (First 5):</div>
              <div style="background:var(--bg2); padding:10px; border-radius:8px; font-family:var(--mono); font-size:0.75rem; color:var(--txt2); line-height:1.6; border:1px solid var(--bdr2)">
                <template x-for="d in csvPreview.slice(0,5)" :key="d.name">
                  <div style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-bottom:4px; display:flex; gap:8px">
                    <span style="color:var(--accent); font-weight:700; width:120px" x-text="d.name"></span>
                    <span style="width:80px" x-text="d.registrar"></span>
                    <span style="width:70px; color:var(--amber)" x-text="d.acquiredCost ? fmtCurrency(d.acquiredCost) : '--'"></span>
                    <span style="width:70px" x-text="d.regDate || '--'"></span>
                    <span style="opacity:0.6" x-text="d.state"></span>
                  </div>
                </template>
                <div x-show="csvPreview.length > 5" style="opacity:0.5; margin-top:4px" x-text="'... and ' + (csvPreview.length - 5) + ' more'"></div>
              </div>
            </div>
          </div>

          <!-- JSON Upload -->
          <div x-show="!csvInput" class="info-card" style="margin-bottom:0; border-style:dashed; border-width:2px; background:var(--bg3); opacity:0.7">
            <h4>Restore Backup (JSON)</h4>
            <p class="text-xs text-muted" style="margin-bottom:12px">Full system restore from .json file.</p>
            <input type="file" accept=".json" @change="importJSON($event)" id="json-upload" style="display:none">
            <button class="btn btn-secondary btn-sm" style="width:100%" @click="document.getElementById('json-upload').click()">Choose JSON File</button>
          </div>
        </div>
      </div>
      <div class="modal-footer" style="background:var(--bg2)">
        <button class="btn btn-primary" style="width:100%; height:48px; font-size:1rem" 
          :disabled="!csvPreview.length" 
          @click="importCSV()">
          <span x-show="!csvPreview.length">Waiting for valid CSV data...</span>
          <span x-show="csvPreview.length">Process Import (<span x-text="csvPreview.length"></span> Domains)</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Bulk Add Modal -->
  <div class="modal-overlay" x-show="showBulkAdd" x-transition @click.self="showBulkAdd=false" style="display:none">
    <div class="modal house" style="max-width:500px">
      <div class="modal-header">
        <h2 style="margin:0">➕ Bulk Domain Addition</h2>
        <button class="icon-btn" @click="showBulkAdd=false">✕</button>
      </div>
      <div class="modal-body" style="padding:24px">
        <!-- Input Toolbar -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px">
          <div style="font-size:0.75rem; font-weight:700; color:var(--txt3); text-transform:uppercase; letter-spacing:0.5px">Enter Domains (one per line)</div>
          <div class="flex gap-2">
            <button class="btn btn-xs btn-secondary" @click="pasteFromClipboard()">📋 Paste</button>
            <button class="btn btn-xs btn-ghost" @click="clearBulkInput()">Clear</button>
          </div>
        </div>

        <textarea x-model="bulkInput" 
          placeholder="example.com&#10;domain2.io&#10;https://another.net" 
          style="width:100%; min-height:180px; font-family:var(--mono); font-size:0.9rem; padding:16px; background:var(--bg3); border:1px solid var(--bdr); border-radius:12px; line-height:1.6; resize:vertical"></textarea>

        <div style="margin-top:20px; display:flex; flex-direction:column; gap:12px">
           <label style="display:flex; align-items:center; gap:10px; cursor:pointer; padding:8px 0">
             <input type="checkbox" x-model="bulkAutoRDAP" style="width:18px; height:18px; accent-color:var(--accent)">
             <div style="flex:1">
               <div style="font-size:0.88rem; font-weight:700">Auto-fetch domain info (RDAP)</div>
               <div style="font-size:0.75rem; color:var(--txt3)">Automatically find registrar and expiry dates after adding.</div>
             </div>
           </label>
        </div>
      </div>
      <div class="modal-footer" style="padding-top:0; border:none">
        <button class="btn btn-primary" style="width:100%; height:48px; font-size:1rem" @click="bulkAdd()">Add to Portfolio</button>
      </div>
    </div>
  </div>

  <!-- TOASTS -->
  <div class="toast-container"><template x-for="t in toasts" :key="t.id"><div class="toast" :class="'toast-'+t.type" :id="'toast-'+t.id" x-text="t.msg"></div></template></div>
</div>

<script src="https://unpkg.com/alpinejs@3.13.3/dist/cdn.min.js" defer></script>
<script src="app.js"></script>
<script>
  // Emergency Visibility Fallback: If Alpine fails to remove x-cloak after 2s, force it.
  setTimeout(() => {
    const b = document.body;
    if (b.hasAttribute('x-cloak')) {
      console.warn('Emergency x-cloak removal triggered.');
      b.removeAttribute('x-cloak');
    }
  }, 2000);
</script>
  <!-- Change Password Modal -->
  <template x-if="showPasswordModal">
    <div class="modal-overlay" @click.self="showPasswordModal=false">
      <div class="modal" style="max-width:400px" x-transition>
        <button class="modal-close-x" @click="showPasswordModal=false">✕</button>
        <div class="modal-header">
          <div class="text-xs text-muted font-bold uppercase" style="margin-bottom:4px">Security Settings</div>
          <div style="font-size:1.5rem; font-weight:900">Change Password</div>
        </div>
        <div class="modal-body" style="padding-top:10px">
          <div style="display:flex; flex-direction:column; gap:16px">
            <div class="form-group">
              <label>Current Password</label>
              <input type="password" x-model="currPass" placeholder="••••••••">
            </div>
            <div style="height:1px; background:var(--bdr2); margin:4px 0"></div>
            <div class="form-group">
              <label>New Password</label>
              <input type="password" x-model="newPass" placeholder="••••••••">
            </div>
            <div class="form-group">
              <label>Confirm New Password</label>
              <input type="password" x-model="confPass" placeholder="••••••••">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" style="flex:1" @click="showPasswordModal=false">Cancel</button>
          <button class="btn btn-primary" style="flex:2" @click="updatePassword(); if(!currPass && !newPass) showPasswordModal=false;">Update Access</button>
        </div>
      </div>
    </div>
  </template>
</body>
</html>
