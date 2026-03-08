<?php
session_start();

// ── Database ─────────────────────────────────────────────
$pdo = new PDO('mysql:host=localhost;dbname=car_rental_db;charset=utf8', 'root', '', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// ── Helpers ───────────────────────────────────────────────
function loggedIn()  { return isset($_SESSION['user']); }
function isAdmin()   { return ($_SESSION['user']['role'] ?? '') === 'admin'; }
function guard()     { if (!loggedIn()) { header('Location: login.php'); exit; } }
function adminOnly() { guard(); if (!isAdmin()) { header('Location: dashboard.php'); exit; } }

function flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function showFlash() {
    if (!isset($_SESSION['flash'])) return '';
    $f = $_SESSION['flash']; unset($_SESSION['flash']);
    $color = $f['type'] === 'success' ? '#27ae60' : '#c0392b';
    return "<p style='color:{$color};font-size:.88rem;margin-bottom:12px;'>{$f['msg']}</p>";
}

// ── Shared HTML pieces ────────────────────────────────────
function navbar() {
    $u = $_SESSION['user']['username'] ?? '';
    $r = $_SESSION['user']['role'] ?? '';
    $p = basename($_SERVER['PHP_SELF']);
    $links = [
        'dashboard.php' => 'Dashboard',
        'cars.php'      => 'Cars',
        'rentals.php'   => 'Rentals',
    ];
    if ($r === 'admin') $links['users.php'] = 'Users';

    $out = '<nav>';
    $out .= '<a href="dashboard.php" class="brand">fastLANE</a><div class="nav-links">';
    foreach ($links as $href => $label) {
        $active = $p === $href ? ' active' : '';
        $out .= "<a href='{$href}' class='nl{$active}'>{$label}</a>";
    }
    $out .= '</div>';
    $out .= '<form method="POST" action="dashboard.php" style="margin:0">
               <button name="logout">Logout</button>
             </form>';
    $out .= '</nav>';
    return $out;
}

// ── Common CSS ────────────────────────────────────────────
function baseCSS($extra = '') { return "
<link href='https://fonts.googleapis.com/css2?family=Fira+Sans:wght@400;600;700&display=swap' rel='stylesheet'>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Fira Sans',sans-serif;background:#f4f4f4;min-height:100vh}
a{text-decoration:none;color:inherit}

/* Nav */
nav{background:#c0392b;padding:14px 28px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:99}
.brand{color:#fff;font-size:1.3rem;font-weight:700}
.nav-links{display:flex;gap:4px}
.nl{color:rgba(255,255,255,.75);padding:6px 14px;border-radius:4px;font-size:.9rem}
.nl:hover,.nl.active{background:rgba(255,255,255,.18);color:#fff}
nav button{background:transparent;border:1px solid #fff;color:#fff;padding:6px 16px;
           border-radius:4px;cursor:pointer;font-family:inherit;font-size:.9rem}
nav button:hover{background:rgba(255,255,255,.18)}

/* Page wrapper */
.wrap{max-width:960px;margin:0 auto;padding:28px 20px}

/* Auth card */
.auth-card{background:#fff;padding:36px;border-radius:8px;
           box-shadow:0 2px 12px rgba(0,0,0,.1);width:100%;max-width:380px;
           margin:80px auto}
.auth-card h1{text-align:center;font-size:1.8rem;color:#c0392b;margin-bottom:4px}
.auth-card .sub{text-align:center;color:#888;font-size:.85rem;margin-bottom:20px}

/* Forms */
label{display:block;font-size:.85rem;color:#555;margin-bottom:4px}
input[type=text],input[type=email],input[type=password],
input[type=number],input[type=date],select,textarea{
    width:100%;padding:9px 12px;margin-bottom:14px;border:1px solid #ccc;
    border-radius:5px;font-family:inherit;font-size:.92rem;outline:none;background:#fff}
input:focus,select:focus,textarea:focus{border-color:#c0392b}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}
.remember{display:flex;align-items:center;gap:6px;font-size:.85rem;color:#888;margin-bottom:16px}
.remember input{width:auto;margin:0}

/* Buttons */
.btn{background:#c0392b;color:#fff;border:none;border-radius:5px;
     padding:10px 18px;font-family:inherit;font-size:.92rem;font-weight:600;cursor:pointer}
.btn:hover{background:#a93226}
.btn-w{width:100%}
.btn-sm{padding:5px 12px;font-size:.82rem;border-radius:4px}
.btn-outline{background:transparent;border:1px solid #c0392b;color:#c0392b}
.btn-outline:hover{background:#fdf2f2}
.btn-gray{background:transparent;border:1px solid #ccc;color:#888}
.btn-gray:hover{background:#f5f5f5}

/* Box / table card */
.box{background:#fff;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08);overflow:hidden;margin-bottom:20px}
.box-head{padding:12px 20px;font-size:.82rem;font-weight:700;text-transform:uppercase;
          letter-spacing:.8px;border-bottom:1px solid #f0f0f0;
          display:flex;justify-content:space-between;align-items:center;
          background:#fdf2f2;color:#c0392b}

table{width:100%;border-collapse:collapse;font-size:.88rem}
th{padding:10px 16px;text-align:left;color:#888;font-size:.78rem;
   text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #eee;background:#fafafa}
td{padding:10px 16px;border-bottom:1px solid #f5f5f5;color:#333}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.empty{padding:28px;text-align:center;color:#bbb;font-size:.88rem}

/* Badge */
.badge{display:inline-block;padding:2px 10px;border-radius:20px;font-size:.75rem;font-weight:600}
.b-available,.b-completed,.b-active{background:#d4f8e8;color:#1a7a47}
.b-rented,.b-pending{background:#fff4d4;color:#9a6a00}
.b-maintenance,.b-cancelled,.b-danger{background:#fde8e8;color:#a93226}
.b-admin{background:#fde8e8;color:#a93226}
.b-user{background:#f0f0f0;color:#666}

/* Stat row */
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
.stat{background:#fff;border-radius:8px;padding:18px 20px;
      box-shadow:0 2px 12px rgba(0,0,0,.08);border-left:4px solid #c0392b}
.stat .lbl{font-size:.75rem;color:#888;text-transform:uppercase;letter-spacing:.5px}
.stat .val{font-size:1.8rem;font-weight:700;color:#222;margin-top:2px}
.stat.g{border-color:#27ae60}.stat.b{border-color:#2980b9}.stat.o{border-color:#e67e22}

/* Info rows (session/cookie boxes) */
.info-head{padding:11px 20px;font-size:.82rem;font-weight:700;text-transform:uppercase;
           letter-spacing:.8px;border-bottom:1px solid #f0f0f0}
.info-head.blue{background:#eaf4fb;color:#2980b9}
.info-head.orange{background:#fef6ec;color:#e67e22}
.info-row{display:flex;justify-content:space-between;padding:9px 20px;
          border-bottom:1px solid #f9f9f9;font-size:.87rem}
.info-row:last-child{border-bottom:none}
.info-row .k{color:#888}.info-row .v{font-weight:600;color:#222}
.no-data{padding:12px 20px;font-size:.85rem;color:#bbb}

/* Modal */
.modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:200;
          align-items:center;justify-content:center}
.modal-bg.open{display:flex}
.modal{background:#fff;border-radius:8px;width:100%;max-width:460px;
       box-shadow:0 8px 32px rgba(0,0,0,.18);overflow:hidden}
.modal-head{padding:14px 20px;font-weight:700;font-size:1rem;
            border-bottom:1px solid #f0f0f0;display:flex;justify-content:space-between;align-items:center}
.modal-body{padding:20px}
.modal-foot{padding:12px 20px;border-top:1px solid #f0f0f0;display:flex;justify-content:flex-end;gap:8px}
.close{background:none;border:none;font-size:1.2rem;cursor:pointer;color:#888;line-height:1}
.close:hover{color:#333}

/* Links */
.link{text-align:center;margin-top:14px;font-size:.85rem;color:#888}
.link a,.txt-link{color:#c0392b}
.txt-link:hover{text-decoration:underline}
.hint{text-align:center;margin-top:8px;font-size:.78rem;color:#ccc}

/* Misc */
code{background:#f5f5f5;padding:2px 6px;border-radius:3px;font-size:.82rem}
.preview{background:#eaf4fb;border-left:3px solid #2980b9;padding:9px 14px;
         border-radius:5px;font-size:.87rem;color:#2980b9;margin-bottom:14px;display:none}
{$extra}
@media(max-width:640px){.stats{grid-template-columns:1fr 1fr}.row2{grid-template-columns:1fr}}
</style>
";
}
