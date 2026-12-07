<?php
session_start();
$u_file = __DIR__ . '/users.json';
$users = file_exists($u_file) ? json_decode(file_get_contents($u_file), true) : [];
if (isset($_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
$u = trim($_POST['username']);
$sudata = $users[$u] ?? null;
$shash = is_array($sudata) ? ($sudata['pass'] ?? '') : $sudata;
$srole = is_array($sudata) ? ($sudata['role'] ?? 'admin') : 'admin';
if ($shash && password_verify($_POST['password'], $shash)) {
$_SESSION['dbs_logged_in'] = $u;
$_SESSION['dbs_role'] = $srole;
header('Location: index.php'); exit;
} else { $error = 'Benutzername oder Passwort ist falsch.'; }
}
if (empty($_SESSION['dbs_logged_in'])):
?>
<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>DBS Steinfeld – Login</title>
<style>body{font-family:system-ui,sans-serif;background:#f1f5f9;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}.box{background:#fff;padding:32px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,.1);width:100%;max-width:360px;border-top:5px solid #1565c0}input{width:100%;padding:10px;margin:8px 0 16px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box}button{width:100%;padding:11px;background:#1565c0;color:#fff;border:none;border-radius:6px;font-weight:600;cursor:pointer}.err{color:#dc2626;font-size:14px;margin-bottom:12px}</style>
</head><body><div class="box"><h2 style="margin-top:0">DBS Steinfeld – Verwaltung</h2><?php if($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post"><label>Benutzername</label><input type="text" name="username" required autofocus><label>Passwort</label><input type="password" name="password" required><button type="submit" name="login">Anmelden</button></form>
</div></body></html>
<?php exit; endif; ?>

<?php
$msg = '';
$k_file = '/var/www/html/kollegium.html';
$i_file = '/var/www/html/index.html';
$h_file = '/var/www/html/data/hinweis.json';
$t_file = '/var/www/html/data/termine.json';
$a_file = '/var/www/html/data/archiv.json';
$dl_dir = '/var/www/html/downloads/';

$role = $_SESSION['dbs_role'] ?? 'admin';
$is_admin = ($role === 'admin');
$can_dl = ($role === 'admin' || $role === 'editor');

// 1. Schulausfall-Banner & Hinweis
$hinweis = file_exists($h_file) ? json_decode(file_get_contents($h_file), true) : ['active' => false, 'text' => '', 'emergency' => false];

if ($is_admin && isset($_POST['toggle_schulausfall'])) {
$is_em = !($hinweis['emergency'] ?? false);
if ($is_em) {
$hinweis['active'] = true;
$hinweis['emergency'] = true;
$hinweis['text'] = trim($_POST['ausfall_text']) ?: 'ACHTUNG SCHULAUSFALL: Witterungsbedingt findet heute im Landkreis Vechta kein Unterricht statt. Eine Notbetreuung ist eingerichtet.';
$msg = 'Schulausfall-Banner wurde SOFORT aktiviert!';
} else {
$hinweis['emergency'] = false;
$hinweis['text'] = 'Hinweis: Der Unterricht findet regulär statt. Aktuelle Infos zu Witterungsbedingungen finden Sie hier.';
$msg = 'Schulausfall-Banner wurde deaktiviert (Normalbetrieb).';
}
file_put_contents($h_file, json_encode($hinweis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

if ($is_admin && isset($_POST['save_hinweis'])) {
$hinweis['active'] = isset($_POST['h_active']);
$hinweis['emergency'] = isset($_POST['h_emergency']);
$hinweis['text'] = trim($_POST['h_text']);
file_put_contents($h_file, json_encode($hinweis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$msg = 'Hinweis-Banner gespeichert.';
}

// 2. News (Aktuelles)
if (isset($_POST['add_news'])) {
$nd = trim($_POST['news_date']); $nt = trim($_POST['news_title']); $nx = trim($_POST['news_text']);
$art = "\n<article class=\"news-card\"><div class=\"news-date\">".htmlspecialchars($nd)."</div><h3>".htmlspecialchars($nt)."</h3><p>".htmlspecialchars($nx)."</p><a href=\"#\" class=\"news-link\">Weiterlesen →</a></article>\n";
$idx = file_get_contents($i_file); $np = strpos($idx, 'id="news-grid-container">');
if ($np !== false) { file_put_contents($i_file, substr_replace($idx, $art, $np + 25, 0)); $msg = "Nachricht '$nt' veröffentlicht."; }
}
if (isset($_POST['delete_news'])) {
$dt = $_POST['del_news_title']; $idx = file_get_contents($i_file);
$nidx = preg_replace('/<article class="news-card">.*?<h3>'.preg_quote($dt, '/').'<\/h3>.*?<\/article>/s', '', $idx, 1, $c);
if ($c > 0) { file_put_contents($i_file, $nidx); $msg = "Nachricht '$dt' gelöscht."; }
}

// 3. Termine (Startseite + data/termine.json)
$t_data = file_exists($t_file) ? json_decode(file_get_contents($t_file), true) : ['termine' => []];
if (!isset($t_data['termine'])) $t_data['termine'] = [];

if ($is_admin && isset($_POST['add_termin'])) {
$day = trim($_POST['t_day']); $mon = trim($_POST['t_month']); $tt = trim($_POST['t_title']); $td = trim($_POST['t_desc']);
$fdate = trim($_POST['t_fulldate']) ?: ($day . '. ' . $mon);
$tcat = trim($_POST['t_category']) ?: 'Schulbetrieb';

$titem = "\n<div class=\"termin-item\"><div class=\"termin-date-badge\"><span class=\"day\">".htmlspecialchars($day)."</span><span class=\"month\">".htmlspecialchars($mon)."</span></div><div class=\"termin-details\"><h4>".htmlspecialchars($tt)."</h4><p>".htmlspecialchars($td)."</p></div></div>\n";
$idx = file_get_contents($i_file); $tp = strpos($idx, 'Kommende Termine</h2>');
if ($tp !== false) { file_put_contents($i_file, substr_replace($idx, $titem, $tp + 21, 0)); }

array_unshift($t_data['termine'], [
'date' => $fdate,
'title' => $tt,
'category' => $tcat,
'info' => $td
]);
file_put_contents($t_file, json_encode($t_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$msg = "Termin '$tt' eingetragen (Startseite & Terminkalender).";
}

if ($is_admin && isset($_POST['del_termin_json'])) {
$tidx = (int)$_POST['t_index'];
if (isset($t_data['termine'][$tidx])) {
$removed = $t_data['termine'][$tidx]['title'];
array_splice($t_data['termine'], $tidx, 1);
file_put_contents($t_file, json_encode($t_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$msg = "Termin '$removed' aus dem Kalender entfernt.";
}
}

// 4. Archiv (data/archiv.json)
$a_data = file_exists($a_file) ? json_decode(file_get_contents($a_file), true) : ['archiv' => []];
if (!isset($a_data['archiv'])) $a_data['archiv'] = [];

if ($is_admin && isset($_POST['add_archiv'])) {
$new_arch = [
'date' => trim($_POST['a_date']),
'schuljahr' => trim($_POST['a_schuljahr']) ?: '2026/2027',
'category' => trim($_POST['a_category']) ?: 'Projekte',
'title' => trim($_POST['a_title']),
'image' => trim($_POST['a_image']) ?: './imag/schule-aussen.JPG',
'summary' => trim($_POST['a_summary']),
'content' => trim($_POST['a_content']) ?: trim($_POST['a_summary'])
];
array_unshift($a_data['archiv'], $new_arch);
file_put_contents($a_file, json_encode($a_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$msg = "Beitrag '" . $new_arch['title'] . "' im Archiv gespeichert.";
}

if ($is_admin && isset($_POST['del_archiv'])) {
$aidx = (int)$_POST['a_index'];
if (isset($a_data['archiv'][$aidx])) {
$removed_a = $a_data['archiv'][$aidx]['title'];
array_splice($a_data['archiv'], $aidx, 1);
file_put_contents($a_file, json_encode($a_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$msg = "Archiv-Eintrag '$removed_a' gelöscht.";
}
}

// 5. Kollegium
if ($is_admin && isset($_POST['add_teacher'])) {
$name = trim($_POST['name']); $subj = trim($_POST['subjects']); $role_t = trim($_POST['role']); $room = trim($_POST['room']); $email = trim($_POST['email']); $cat = $_POST['category'];
$p = explode(' ', $name); $ini = strtoupper(substr($p[0],0,1).(isset($p[1])?substr(end($p),0,1):''));
$card = "\n<div class=\"teacher-card\" data-category=\"".htmlspecialchars($cat)."\"><div class=\"avatar-circle\" style=\"background:#e0f2fe;color:#0369a1;\">".htmlspecialchars($ini)."</div><div class=\"teacher-info\"><h3>".htmlspecialchars($name)."</h3>";
if ($subj) $card .= "<p class=\"teacher-subjects\"><strong>Fächer:</strong> ".htmlspecialchars($subj)."</p>";
if ($role_t) $card .= "<span class=\"teacher-role\">".htmlspecialchars($role_t)."</span>";
$card .= "<div class=\"contact-links\">";
if ($room) $card .= "<span class=\"contact-link-item\" style=\"color:#334155;text-decoration:none;cursor:default;\"><i class=\"fas fa-door-open\"></i> ".htmlspecialchars($room)."</span>";
if ($email) $card .= "<a href=\"mailto:".htmlspecialchars($email)."\" class=\"contact-link-item\"><i class=\"fas fa-envelope\"></i> ".htmlspecialchars($email)."</a>";
$card .= "</div></div></div>\n";
$h = file_get_contents($k_file); $pos = strpos($h, '<div class="kollegium-grid">');
if ($pos !== false) { file_put_contents($k_file, substr_replace($h, $card, $pos + 28, 0)); $msg = "Lehrkraft '$name' hinzugefügt."; }
}
if ($is_admin && isset($_POST['delete_teacher'])) {
$dn = $_POST['del_name']; $h = file_get_contents($k_file);
$nh = preg_replace('/<div class="teacher-card"[^>]*>.*?<h3>'.preg_quote($dn, '/').'<\/h3>.*?<\/div>\s*<\/div>\s*<\/div>/s', '', $h, 1, $c);
if ($c > 0) { file_put_contents($k_file, $nh); $msg = "Eintrag '$dn' entfernt."; }
}

// 6. PDF-Verwaltung (Upload & Löschen)
if ($can_dl && isset($_POST['upload_pdf']) && isset($_FILES['pdf_file'])) {
$title = trim($_POST['doc_title']); $jg = $_POST['jahrgang']; $f = $_FILES['pdf_file'];
if ($f['error'] === 0 && strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) === 'pdf') {

