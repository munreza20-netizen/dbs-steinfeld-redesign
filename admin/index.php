<?php
session_start();
if(isset($_GET["check_auth"])){ header("Content-Type: application/json"); $r=$_SESSION["dbs_role"]??""; echo json_encode(["auth"=>!empty($_SESSION["dbs_logged_in"])&&in_array($r,["admin","editor","news"])]); exit; }
if(isset($_GET["quick_restore"])&&!empty($_SESSION["dbs_logged_in"])&&in_array($_SESSION["dbs_role"]??"",["admin","editor","news"])){ $r_idx=(int)$_GET["quick_restore"]; $af=__DIR__ . "/../data/archiv.json"; $ad=file_exists($af)?(json_decode(file_get_contents($af),true)?:["archiv"=>[]]):["archiv"=>[]]; if(isset($ad["archiv"][$r_idx])){ $item=$ad["archiv"][$r_idx]; $art="\n<article class=\"news-card\"><div class=\"news-date\">".htmlspecialchars($item["date"]??date("d.m.Y"))."</div><h3>".htmlspecialchars($item["title"]??"")."</h3><p>".htmlspecialchars($item["content"]??($item["summary"]??""))."</p><a href=\"#\" class=\"news-link\"".$ia.$pa.">Weiterlesen →</a></article>\n"; $idx_html=file_get_contents(__DIR__ . "/../index.html"); $np=strpos($idx_html,"id=\"news-grid-container\">"); if($np!==false){ file_put_contents(__DIR__ . "/../index.html",substr_replace($idx_html,$art,$np+25,0)); array_splice($ad["archiv"],$r_idx,1); file_put_contents($af,json_encode($ad,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); } } header("Location: /archiv.html"); exit; }

$u_file = '/var/www/dbs_users.json';
$users = file_exists($u_file) ? json_decode(file_get_contents($u_file), true) : [];
if (isset($_GET['logout'])) { session_destroy(); if($srole==='schliessfaecher'){header('Location: schliessfaecher.php');exit;}if($srole==='ipads'||$srole==='buecher'){header('Location: ausleihe.php');exit;}header('Location: index.php');exit; }
if(isset($_GET["quick_restore"])&&!empty($_SESSION["dbs_logged_in"])&&in_array($_SESSION["dbs_role"]??"",["admin","editor","news"])){ $r_idx=(int)$_GET["quick_restore"]; $af=__DIR__ . "/../data/archiv.json"; $ad=file_exists($af)?(json_decode(file_get_contents($af),true)?:["archiv"=>[]]):["archiv"=>[]]; if(isset($ad["archiv"][$r_idx])){ $item=$ad["archiv"][$r_idx]; $art="\n<article class=\"news-card\"><div class=\"news-date\">".htmlspecialchars($item["date"]??date("d.m.Y"))."</div><h3>".htmlspecialchars($item["title"]??"")."</h3><p>".htmlspecialchars($item["content"]??($item["summary"]??""))."</p><a href=\"#\" class=\"news-link\">Weiterlesen →</a></article>\n"; $idx_html=file_get_contents(__DIR__ . "/../index.html"); $np=strpos($idx_html,"id=\"news-grid-container\">"); if($np!==false){ file_put_contents(__DIR__ . "/../index.html",substr_replace($idx_html,$art,$np+25,0)); array_splice($ad["archiv"],$r_idx,1); file_put_contents($af,json_encode($ad,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); } } header("Location: /archiv.html"); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
$u = trim($_POST['username']);
$sudata = $users[$u] ?? null;
$shash = is_array($sudata) ? ($sudata['pass'] ?? '') : $sudata;
$srole = is_array($sudata) ? ($sudata['role'] ?? 'admin') : 'admin';
if ($shash && password_verify($_POST['password'], $shash)) {
$_SESSION['dbs_logged_in'] = $u;
$_SESSION['dbs_role'] = $srole;
if($srole==='schliessfaecher'){header('Location: schliessfaecher.php');exit;}if($srole==='ipads'||$srole==='buecher'){header('Location: ausleihe.php');exit;}header('Location: index.php');exit;
} else { $error = 'Benutzername oder Passwort ist falsch.'; }
}
if (empty($_SESSION['dbs_logged_in'])) {
?>
<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>DBS Steinfeld – Login</title>
<style>body{font-family:system-ui,sans-serif;background:#f1f5f9;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}.box{background:#fff;padding:32px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,.1);width:100%;max-width:360px;border-top:5px solid #1565c0}input{width:100%;padding:10px;margin:8px 0 16px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box}button{width:100%;padding:11px;background:#1565c0;color:#fff;border:none;border-radius:6px;font-weight:600;cursor:pointer}.err{color:#dc2626;font-size:14px;margin-bottom:12px}</style>
</head><body><div class="box"><h2 style="margin-top:0">DBS Steinfeld – Verwaltung</h2><?php if($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post"><label>Benutzername</label><input type="text" name="username" required autofocus><label>Passwort</label><input type="password" name="password" required><button type="submit" name="login">Anmelden</button></form>
<?php if($is_admin): ?>
<?php
$pin_cfg_file = __DIR__ . '/../config_pins.php';
$pin_cfg = file_exists($pin_cfg_file) ? require $pin_cfg_file : ['eltern_pin'=>'4829', 'kollegium_pin'=>'7391', 'sekretariat_mail'=>'dbs-steinfeld@t-online.de', 'schulleitung_mail'=>'schulleitung@dbs-steinfeld.de'];
$pin_saved_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_security_pins'])) {
    $new_ep = preg_replace('/[^0-9]/', '', $_POST['eltern_pin'] ?? '');
    $new_kp = preg_replace('/[^0-9]/', '', $_POST['kollegium_pin'] ?? '');
    if (strlen($new_ep) >= 4 && strlen($new_kp) >= 4) {
        $php_out = "<?php
return [
"
                 . "    'eltern_pin' => '" . addslashes($new_ep) . "',
"
                 . "    'kollegium_pin' => '" . addslashes($new_kp) . "',
"
                 . "    'sekretariat_mail' => '" . addslashes($pin_cfg['sekretariat_mail']) . "',
"
                 . "    'schulleitung_mail' => '" . addslashes($pin_cfg['schulleitung_mail']) . "'
"
                 . "];
";
        if (@file_put_contents($pin_cfg_file, $php_out) !== false) {
            $pin_cfg['eltern_pin'] = $new_ep;
            $pin_cfg['kollegium_pin'] = $new_kp;
            $pin_saved_msg = 'Sicherheits-PINs erfolgreich aktualisiert.';
        }
    }
}
?>
<div class="card">
  <h3>Sicherheits-PINs (Krankmeldung)</h3>
  <?php if($pin_saved_msg !== ''): ?>
    <p style="color:#16a34a; font-weight:600; font-size:13px;"><?= htmlspecialchars($pin_saved_msg) ?></p>
  <?php endif; ?>
  <form method="post">
    <label>Eltern-PIN (4–6 Ziffern)</label>
    <input type="text" name="eltern_pin" maxlength="6" pattern="[0-9]{4,6}" value="<?= htmlspecialchars($pin_cfg['eltern_pin']) ?>" required>
    <label>Kollegiums-PIN (4–6 Ziffern)</label>
    <input type="text" name="kollegium_pin" maxlength="6" pattern="[0-9]{4,6}" value="<?= htmlspecialchars($pin_cfg['kollegium_pin']) ?>" required>
    <button type="submit" name="save_security_pins" class="btn">PINs speichern</button>
  </form>
</div>
<?php endif; ?>
</div><script src="edit_ui.js?v=4"></script><script src="page_editor_ui.js?v=3"></script></body></html>
<?php exit; }
if(isset($_GET["quick_restore"])&&!empty($_SESSION["dbs_logged_in"])&&in_array($_SESSION["dbs_role"]??"",["admin","editor","news"])){ $r_idx=(int)$_GET["quick_restore"]; $af=__DIR__ . "/../data/archiv.json"; $ad=file_exists($af)?(json_decode(file_get_contents($af),true)?:["archiv"=>[]]):["archiv"=>[]]; if(isset($ad["archiv"][$r_idx])){ $item=$ad["archiv"][$r_idx]; $art="\n<article class=\"news-card\"><div class=\"news-date\">".htmlspecialchars($item["date"]??date("d.m.Y"))."</div><h3>".htmlspecialchars($item["title"]??"")."</h3><p>".htmlspecialchars($item["content"]??($item["summary"]??""))."</p><a href=\"#\" class=\"news-link\">Weiterlesen →</a></article>\n"; $idx_html=file_get_contents(__DIR__ . "/../index.html"); $np=strpos($idx_html,"id=\"news-grid-container\">"); if($np!==false){ file_put_contents(__DIR__ . "/../index.html",substr_replace($idx_html,$art,$np+25,0)); array_splice($ad["archiv"],$r_idx,1); file_put_contents($af,json_encode($ad,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); } } header("Location: /archiv.html"); exit; }
 ?>

<?php
$msg = '';
$k_file = __DIR__ . '/../kollegium.html';
$i_file = __DIR__ . '/../index.html';
$h_file = __DIR__ . '/../data/hinweis.json';
$t_file = __DIR__ . '/../data/termine.json';
$a_file = __DIR__ . '/../data/archiv.json';
$dl_dir = __DIR__ . '/../downloads/';

$role = $_SESSION['dbs_role'] ?? 'admin';
$is_admin = ($role === 'admin');
$is_editor = ($role === 'admin' || $role === 'editor');
$is_news = ($role === 'admin' || $role === 'editor' || $role === 'news');
$u_now = $_SESSION['dbs_logged_in'] ?? '';
$is_sozial = ($role === 'sozialarbeit' || strtolower($u_now) === 'schulsozialarbeit');
$can_kk = ($is_admin || strtolower($u_now) === 'schulleitung' || $is_sozial);
if ($is_sozial) { $is_editor = false; $is_news = false; }

// 1. Schulausfall-Banner & Hinweis
$hinweis = file_exists($h_file) ? json_decode(file_get_contents($h_file), true) : ['active' => false, 'text' => '', 'emergency' => false];

if ($is_editor && isset($_POST['toggle_schulausfall'])) {
$is_em = !($hinweis['emergency'] ?? false);
if ($is_em) {
$hinweis['active'] = true;
$hinweis['emergency'] = true;
$hinweis['text'] = 'ACHTUNG SCHULAUSFALL: Witterungsbedingt findet heute im Landkreis Vechta kein Unterricht statt. Eine Notbetreuung ist eingerichtet.';
$msg = 'Schulausfall-Banner wurde SOFORT aktiviert!';
} else {
$hinweis['emergency'] = false; $hinweis['active'] = false;
$hinweis['text'] = 'Hinweis: Der Unterricht findet regulär statt. Aktuelle Infos zu Witterungsbedingungen finden Sie hier.';
$msg = 'Schulausfall-Banner wurde deaktiviert (Normalbetrieb).';
}
file_put_contents($h_file, json_encode($hinweis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

if ($is_editor && isset($_POST['save_hinweis'])) {
$hinweis['active'] = isset($_POST['h_active']);
$hinweis['emergency'] = isset($_POST['h_emergency']);
$hinweis['text'] = trim($_POST['h_text']);
file_put_contents($h_file, json_encode($hinweis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$msg = 'Hinweis-Banner gespeichert.';
}

// 2. News (Aktuelles)
if ($is_news && isset($_POST['add_news'])) {
$nd = trim($_POST['news_date']); $nt = trim($_POST['news_title']); $nx = trim($_POST['news_text']); $nc = $_POST['news_cat'] ?? 'Schulleben';
$ia="";if(!empty($_FILES["news_img"]["name"])&&$_FILES["news_img"]["error"]===0){$ex=strtolower(pathinfo($_FILES["news_img"]["name"],PATHINFO_EXTENSION));if(in_array($ex,["jpg","jpeg","png","webp"])){$fn="news_".time().".".$ex;if(move_uploaded_file($_FILES["news_img"]["tmp_name"],__DIR__."/../imag/".$fn))$ia=" data-img=\"./imag/".htmlspecialchars($fn)."\"";}}$pa="";if(!empty($_FILES["news_pdf"]["name"])&&$_FILES["news_pdf"]["error"]===0){$ex=strtolower(pathinfo($_FILES["news_pdf"]["name"],PATHINFO_EXTENSION));if($ex==="pdf"){$fn="news_doc_".time().".pdf";if(move_uploaded_file($_FILES["news_pdf"]["tmp_name"],__DIR__."/../downloads/".$fn))$pa=" data-pdf=\"./downloads/".htmlspecialchars($fn)."\"";}}
 $art = "\n<article class=\"news-card\"><div class=\"news-date\">".htmlspecialchars($nd)."</div><h3>".htmlspecialchars($nt)."</h3><p>".htmlspecialchars($nx)."</p><a href=\"#\" class=\"news-link\">Weiterlesen →</a></article>\n";
$idx = file_get_contents($i_file); $np = strpos($idx, 'id="news-grid-container">');
if ($np !== false) { file_put_contents($i_file, substr_replace($idx, $art, $np + 25, 0)); $msg = "Nachricht '$nt' veröffentlicht."; }
}
if (($is_news || $is_admin || ($role === "editor")) && isset($_POST["arch_news"])) {
$dt = trim($_POST["arch_news"]);
$idx_html = file_get_contents($i_file);
$pat = "/<article class=\"news-card\">.*?<div class=\"news-date\">(.*?)<\/div>.*?<h3>" . preg_quote($dt, "/") . "<\/h3>.*?<p>(.*?)<\/p>.*?<\/article>/s";
if (preg_match($pat, $idx_html, $m)) {
$n_date = trim(strip_tags($m[1]));
$n_text = trim(strip_tags($m[2]));
$af = __DIR__ . "/../data/archiv.json";
$ad = file_exists($af) ? (json_decode(file_get_contents($af), true) ?: ["archiv" => []]) : ["archiv" => []];
if (!isset($ad["archiv"])) $ad["archiv"] = [];
array_unshift($ad["archiv"], [
"date" => $n_date ?: date("d.m.Y"),
"schuljahr" => "2026/2027",
"category" => trim($_POST["arch_cat"] ?? "Schulleben"),
"title" => $dt,
"image" => "./imag/schule-aussen.JPG",
"summary" => mb_substr($n_text, 0, 110) . "...",
"content" => $n_text
]);
file_put_contents($af, json_encode($ad, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$nidx = preg_replace($pat, "", $idx_html, 1, $sc);
if ($sc > 0) file_put_contents($i_file, $nidx);
$msg = "Nachricht \x27$dt\x27 wurde ins Schularchiv verschoben.";
} else {
$err = "Nachricht konnte im HTML nicht gefunden werden.";
}
}
if ($is_news && isset($_POST['delete_news'])) {
$dt = $_POST['del_news_title']; $idx = file_get_contents($i_file);
$nidx = preg_replace('/<article class="news-card">.*?<h3>'.preg_quote($dt, '/').'<\/h3>.*?<\/article>/s', '', $idx, 1, $c);
if ($c > 0) { file_put_contents($i_file, $nidx); $msg = "Nachricht '$dt' gelöscht."; }
}

// 3. Termine (Startseite + data/termine.json)
$t_data = file_exists($t_file) ? json_decode(file_get_contents($t_file), true) : ['termine' => []];
if (!isset($t_data['termine'])) $t_data['termine'] = [];

if ($is_editor && isset($_POST['add_termin'])) {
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

if ($is_editor && isset($_POST['del_termin_json'])) {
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

if ($is_editor && isset($_POST['add_archiv'])) {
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

if ($is_editor && isset($_POST['del_archiv'])) {
$aidx = (int)$_POST['a_index'];
if (isset($a_data['archiv'][$aidx])) {
$removed_a = $a_data['archiv'][$aidx]['title'];
array_splice($a_data['archiv'], $aidx, 1);
file_put_contents($a_file, json_encode($a_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$msg = "Archiv-Eintrag '$removed_a' gelöscht.";
}
}
if ($is_admin && isset($_POST['add_teacher'])) {
$name = trim($_POST['name']); $subj = trim($_POST['subjects']); $role_t = trim($_POST['role']); $room = trim($_POST['room']); $phone = trim($_POST['phone'] ?? ''); $email = trim($_POST['email']); $cat = $_POST['category'];
$p = explode(' ', $name); $ini = strtoupper(substr($p[0],0,1).(isset($p[1])?substr(end($p),0,1):''));
$av = "".$av.""; if(isset($_FILES["t_file"]) && $_FILES["t_file"]["error"]===0){ $ext=strtolower(pathinfo($_FILES["t_file"]["name"],PATHINFO_EXTENSION)); if(in_array($ext,["jpg","jpeg","png","webp"])){ $fn="teacher_".time().".".$ext; if(move_uploaded_file($_FILES["t_file"]["tmp_name"],__DIR__ . "/../imag/".$fn)){ $av="<div class=\"avatar-circle\" style=\"overflow:hidden;padding:0;\"><img src=\"imag/".$fn."\" style=\"width:100%;height:100%;object-fit:cover;\"></div>"; } } } $card = "\n<div class=\"teacher-card\" data-category=\"".htmlspecialchars($cat)."\"><div class=\"avatar-circle\" style=\"background:#e0f2fe;color:#0369a1;\">".htmlspecialchars($ini)."</div><div class=\"teacher-info\"><h3>".htmlspecialchars($name)."</h3>";
if ($subj) $card .= "<p class=\"teacher-subjects\"><strong>Fächer:</strong> ".htmlspecialchars($subj)."</p>";
if ($role_t) $card .= "<span class=\"teacher-role\">".htmlspecialchars($role_t)."</span>";
$card .= "<div class=\"contact-links\">";
if ($room) $card .= "<span class=\"contact-link-item\" style=\"color:#334155;text-decoration:none;cursor:default;\"><i class=\"fas fa-door-open\"></i> ".htmlspecialchars($room)."</span>";
if ($email) $card .= "<a href=\"mailto:".htmlspecialchars($email)."\" class=\"contact-link-item\"><i class=\"fas fa-envelope\"></i> ".htmlspecialchars($email)."</a>";
$card .= "</div></div></div>\n";
$h = file_get_contents($k_file); $pos = strpos($h, '<div class="kollegium-grid">');
if ($pos !== false) { file_put_contents($k_file, substr_replace($h, $card, $pos + 28, 0)); $msg = "Lehrkraft '$name' hinzugefügt."; }
}
if ($is_admin && isset($_POST["upd_photo"]) && isset($_FILES["u_file"]) && $_FILES["u_file"]["error"]===0) { $dn=$_POST["upd_name"]; $ext=strtolower(pathinfo($_FILES["u_file"]["name"],PATHINFO_EXTENSION)); if(in_array($ext,["jpg","jpeg","png","webp"])){ $fn="teacher_".time()."_".rand(10,99).".".$ext; if(move_uploaded_file($_FILES["u_file"]["tmp_name"],__DIR__ . "/../imag/".$fn)){ $h=file_get_contents($k_file); $nav="<div class=\"avatar-circle\" style=\"overflow:hidden;padding:0;\"><img src=\"imag/".$fn."\" style=\"width:100%;height:100%;object-fit:cover;\"></div>"; $nh=preg_replace("/(<div class=\"teacher-card[^\"]*\"[^>]*>\s*)<div class=\"avatar-circle\"[^>]*>.*?<\/div>(\s*<div class=\"teacher-info\">\s*<h3>".preg_quote(trim($dn),"/")."<\/h3>)/s","$1".$nav."$2",$h,1,$c); if($c>0){ file_put_contents($k_file,$nh); } $jf=__DIR__ . "/../data/kollegium.json"; if(file_exists($jf)){ $jd=json_decode(file_get_contents($jf),true); if(is_array($jd)){ if(isset($jd["members"])){ foreach($jd["members"] as &$m){ if(isset($m["name"]) && trim($m["name"])===trim($dn)){ $m["image"]="imag/".$fn; } } } foreach($jd as &$m){ if(isset($m["name"]) && trim($m["name"])===trim($dn)){ $m["image"]="imag/".$fn; } } file_put_contents($jf,json_encode($jd,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); } } $msg="Foto aktualisiert."; } } }
if ($is_admin && isset($_POST["del_kk"])) { $kf=__DIR__ . "/../data/kummerkasten.json"; if(file_exists($kf)){ $kl=array_values(array_filter(json_decode(file_get_contents($kf),true)?:[], fn($x)=>$x["id"]!==$_POST["del_kk"])); file_put_contents($kf,json_encode($kl,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg="Nachricht gelöscht."; } }
if ($is_admin && isset($_POST['edit_teacher'])) {
    $on = trim($_POST['orig_name'] ?? ''); $nm = trim($_POST['name'] ?? '');
    $sb = trim($_POST['subjects'] ?? ''); $rl = trim($_POST['role'] ?? '');
    $rm = trim($_POST['room'] ?? ''); $ph = trim($_POST['phone'] ?? '');
    $em = trim($_POST['email'] ?? ''); $ct = $_POST['category'] ?? 'lehrkraefte';
    $sl = ($ct === 'schulleitung') ? 'Funktion' : 'Fächer';
    if ($on !== '' && $nm !== '') {
        $h = file_get_contents($k_file);
        $pt = '/<div class="teacher-card"[^>]*>.*?<h3>' . preg_quote($on, '/') . '<\/h3>.*?<\/div>\s*<\/div>/s';
        if (preg_match($pt, $h, $m)) {
            $w = explode(' ', $nm); $ini = strtoupper(substr($w[0],0,1).(isset($w[1])?substr(end($w),0,1):''));
            preg_match('/<div class="avatar-circle"[^>]*>.*?<\/div>/s', $m[0], $am);
            $av = (!empty($am[0]) && strpos($am[0], '<img') !== false) ? $am[0] : '<div class="avatar-circle" style="background:#e0f2fe;color:#0369a1;">'.htmlspecialchars($ini).'</div>';
            $nc = '<div class="teacher-card" data-category="'.htmlspecialchars($ct).'">'.$av.'<div class="teacher-info"><h3>'.htmlspecialchars($nm).'</h3>';
            if ($sb) $nc .= '<p class="teacher-subjects"><strong>'.$sl.':</strong> '.htmlspecialchars($sb).'</p>';
            if ($rl) $nc .= '<span class="teacher-role">'.htmlspecialchars($rl).'</span>';
            $nc .= '<div class="contact-links">';
            if ($rm) $nc .= '<span class="contact-link-item" style="color:#334155;text-decoration:none;cursor:default;"><i class="fas fa-door-open"></i> '.htmlspecialchars($rm).'</span>';
            if ($ph) $nc .= '<a href="tel:'.htmlspecialchars(preg_replace('/[^0-9+]/','',$ph)).'" class="contact-link-item"><i class="fas fa-phone"></i> '.htmlspecialchars($ph).'</a>';
            if ($em) $nc .= '<a href="mailto:'.htmlspecialchars($em).'" class="contact-link-item"><i class="fas fa-envelope"></i> '.htmlspecialchars($em).'</a>';
            $nc .= '</div></div></div>';
            $nh = preg_replace($pt, $nc, $h, 1, $cnt);
            if ($cnt > 0) file_put_contents($k_file, $nh);
        }
        $jf = __DIR__ . '/../data/kollegium.json';
        if (file_exists($jf)) {
            $jd = json_decode(file_get_contents($jf), true);
            if (isset($jd['members'])) {
                $fnd = false;
                foreach ($jd['members'] as &$x) {
                    if (trim($x['name'] ?? '') === $on) {
                        $w = explode(' ', $nm);
                        $x['name']=$nm; $x['initials']=strtoupper(substr($w[0],0,1).(isset($w[1])?substr(end($w),0,1):''));
                        $x['category']=$ct; $x['subjects_label']=$sl; $x['subjects']=$sb; $x['role']=$rl; $x['room']=$rm; $x['phone']=$ph; $x['email']=$em;
                        $fnd = true; break;
                    }
                } unset($x);
                file_put_contents($jf, json_encode($jd, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }
        $msg = "Daten für '$nm' wurden aktualisiert.";
    }
}
if ($is_admin && isset($_POST['delete_teacher'])) {
    $dn_j = trim($_POST['del_name'] ?? '');
    $jf_d = __DIR__ . '/../data/kollegium.json';
    if ($dn_j !== '' && file_exists($jf_d)) {
        $jd_d = json_decode(file_get_contents($jf_d), true);
        if (isset($jd_d['members'])) {
            $jd_d['members'] = array_values(array_filter($jd_d['members'], function($m) use ($dn_j) { return trim($m['name'] ?? '') !== $dn_j; }));
            file_put_contents($jf_d, json_encode($jd_d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
$dn = $_POST['del_name']; $h = file_get_contents($k_file);
$nh = preg_replace('/<div class="teacher-card"[^>]*>.*?<h3>'.preg_quote($dn, '/').'<\/h3>.*?<\/div>\s*<\/div>\s*<\/div>/s', '', $h, 1, $c);
if ($c > 0) { file_put_contents($k_file, $nh); $msg = "Eintrag '$dn' entfernt."; }
}

if ($is_editor && isset($_POST['upload_pdf']) && isset($_FILES['pdf_file'])) {
$title = trim($_POST['doc_title']); $jg = $_POST['jahrgang']; $f = $_FILES['pdf_file'];
if ($f['error'] === 0 && strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) === 'pdf') {
$sn = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($f['name'], PATHINFO_FILENAME)).'.pdf';
move_uploaded_file($f['tmp_name'], $dl_dir . $sn);
if (!empty($_POST['add_to_startpage'])) {
$lbl = $title.($jg ? " ($jg)" : "");
$li = "\n<li><a href=\"./downloads/$sn\" target=\"_blank\" style=\"color:#1565c0;text-decoration:none;\"><i class=\"fas fa-file-pdf\" style=\"color:#dc2626;\"></i> ".htmlspecialchars($lbl)."</a></li>";
$idx = file_get_contents($i_file); $sp = strpos($idx, 'id="downloads"');
if ($sp !== false) { $up = strpos($idx, '>', strpos($idx, '<ul', $sp)) + 1; file_put_contents($i_file, substr_replace($idx, $li, $up, 0)); }
}
$msg = "PDF '$sn' hochgeladen.";
} else { $msg = "Ungültige PDF-Datei."; }
}
if ($is_editor && isset($_POST['delete_pdf'])) {
$del_f = basename($_POST['pdf_filename']); $target_path = $dl_dir . $del_f;
if (file_exists($target_path) && strtolower(pathinfo($target_path, PATHINFO_EXTENSION)) === 'pdf') { unlink($target_path); $msg = "PDF '$del_f' gelöscht."; }
}

if ($is_admin && isset($_POST['save_user'])) {
$nu = preg_replace('/[^a-zA-Z0-9._-]/', '', trim($_POST['new_user'])); $np = $_POST['new_pass'];
$nr = in_array($_POST['new_role'], ['admin','editor','news','sozialarbeit','schliessfaecher','ipads','buecher']) ? $_POST['new_role'] : 'admin';
if ($nu && isset($users[$nu])) { $msg = "Fehler: Benutzername '$nu' existiert bereits."; } elseif ($nu && strlen($np) >= 6) { $users[$nu] = ['pass' => password_hash($np, PASSWORD_DEFAULT), 'role' => $nr]; file_put_contents($u_file, json_encode($users, JSON_PRETTY_PRINT)); $msg = "Benutzer '$nu' gespeichert."; }
}
if (($is_admin || ($role === 'editor')) && isset($_POST["save_stats"])) {
$st_file = __DIR__ . "/../data/stats.json";
if (!is_dir(__DIR__ . "/../data")) { @mkdir(__DIR__ . "/../data", 0755, true); }
if (!is_dir(__DIR__ . "/../assets/stats")) { @mkdir(__DIR__ . "/../assets/stats", 0755, true); }
$defs = [
["num" => "374", "label" => "Schüler/innen", "img" => "", "svg" => "<svg viewBox=\"0 0 64 64\" width=\"60\" height=\"60\" fill=\"none\" xmlns=\"http://w3.org\"><circle cx=\"22\" cy=\"20\" r=\"8\" fill=\"#4A90E2\"/><path d=\"M10 48C10 39 15 34 22 34C29 34 34 39 34 48\" fill=\"#4A90E2\"/><circle cx=\"42\" cy=\"22\" r=\"7\" fill=\"#F5A623\"/><path d=\"M31 48C31 40 36 35 42 35C48 35 53 40 53 48\" fill=\"#F5A623\"/></svg>", "link" => ""],
["num" => "42", "label" => "Lehrer/innen", "img" => "", "svg" => "<svg viewBox=\"0 0 64 64\" width=\"60\" height=\"60\" fill=\"none\" xmlns=\"http://w3.org\"><circle cx=\"32\" cy=\"18\" r=\"9\" fill=\"#2E6B9E\"/><path d=\"M16 50C16 39 23 33 32 33C41 33 48 39 48 50\" fill=\"#2E6B9E\"/><rect x=\"44\" y=\"24\" width=\"4\" height=\"22\" rx=\"2\" transform=\"rotate(20 44 24)\" fill=\"#E67E22\"/></svg>", "link" => "kollegium.html"],
["num" => "18", "label" => "Klassen", "img" => "", "svg" => "<svg viewBox=\"0 0 64 64\" width=\"60\" height=\"60\" fill=\"none\" xmlns=\"http://w3.org\"><rect x=\"12\" y=\"12\" width=\"40\" height=\"24\" rx=\"3\" fill=\"#27AE60\" stroke=\"#8E5A2B\" stroke-width=\"3\"/><circle cx=\"22\" cy=\"44\" r=\"5\" fill=\"#3498DB\"/><circle cx=\"32\" cy=\"44\" r=\"5\" fill=\"#E74C3C\"/><circle cx=\"42\" cy=\"44\" r=\"5\" fill=\"#F1C40F\"/><rect x=\"14\" y=\"50\" width=\"36\" height=\"6\" rx=\"2\" fill=\"#BDC3C7\"/></svg>", "link" => ""]
];
$cur = file_exists($st_file) ? (json_decode(file_get_contents($st_file), true) ?: $defs) : $defs;
for ($i = 0; $i < 3; $i++) {
$n = preg_replace("/[^0-9]/", "", $_POST["stat_num"][$i] ?? $cur[$i]["num"]);
if ($n === "") $n = $defs[$i]["num"];
$l = trim($_POST["stat_label"][$i] ?? $cur[$i]["label"]);
if ($l === "") $l = $defs[$i]["label"];
$cur[$i]["num"] = $n;
$cur[$i]["label"] = $l;
if (!empty($_POST["reset_stat_img"][$i])) {
$cur[$i]["img"] = "";
} elseif (!empty($_FILES["stat_img"]["name"][$i]) && $_FILES["stat_img"]["error"][$i] === 0) {
$ext = strtolower(pathinfo($_FILES["stat_img"]["name"][$i], PATHINFO_EXTENSION));
if (in_array($ext, ["png", "jpg", "jpeg", "webp", "svg", "gif"])) {
$fname = "stat_" . ($i + 1) . "_" . time() . "." . $ext;
if (move_uploaded_file($_FILES["stat_img"]["tmp_name"][$i], __DIR__ . "/../assets/stats/" . $fname)) {
$cur[$i]["img"] = "assets/stats/" . $fname;
}
}
}
}
file_put_contents($st_file, json_encode($cur, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$html_out = "\n";
for ($i = 0; $i < 3; $i++) {
$icon_html = !empty($cur[$i]["img"])
? "<img src=\"" . htmlspecialchars($cur[$i]["img"]) . "\" alt=\"" . htmlspecialchars($cur[$i]["label"]) . "\" style=\"max-height:95px;width:auto;object-fit:contain;margin:0 auto;display:block;\">"
: $defs[$i]["svg"];
$inner = "<div class=\"stat-icon\">" . $icon_html . "</div><div class=\"stat-number\" data-target=\"" . htmlspecialchars($cur[$i]["num"]) . "\">0</div><div class=\"stat-label\">" . htmlspecialchars($cur[$i]["label"]) . "</div>";
if (!empty($defs[$i]["link"])) {
$html_out .= " <a href=\"" . $defs[$i]["link"] . "\" class=\"stat-item stat-link\">" . $inner . "</a>\n";
} else {
$html_out .= " <div class=\"stat-item\">" . $inner . "</div>\n";
}
}
$idx_c = file_get_contents(__DIR__ . "/../index.html");
$idx_c = preg_replace("/<!-- STATS_START -->.*?<!-- STATS_END -->/s", "<!-- STATS_START -->" . $html_out . " <!-- STATS_END -->", $idx_c, 1);
file_put_contents(__DIR__ . "/../index.html", $idx_c);
$msg = "Schulstatistik & Bilder wurden aktualisiert.";
}
if(($is_news || $is_admin || ($role === 'editor'))&&(isset($_POST["add_dl"])||isset($_POST["del_dl"]))){ $df=__DIR__ . "/../data/downloads.json"; $a=file_exists($df)?(json_decode(file_get_contents($df),true)?:[]):[]; if(isset($_POST["add_dl"])){ $t=trim($_POST["dl_title"]??""); $cat=$_POST["dl_cat"]??"elternbriefe"; $jg=$_POST["dl_jg"]??"all"; if($t!==""&&!empty($_FILES["dl_file"]["name"])&&$_FILES["dl_file"]["error"]===0){ $ext=strtolower(pathinfo($_FILES["dl_file"]["name"],PATHINFO_EXTENSION)); if(in_array($ext,["pdf","doc","docx","png","jpg","jpeg"])){ $fn=preg_replace("/[^a-zA-Z0-9_-]/","_",pathinfo($_FILES["dl_file"]["name"],PATHINFO_FILENAME))."_".time().".".$ext; if(move_uploaded_file($_FILES["dl_file"]["tmp_name"],__DIR__ . "/../downloads/".$fn)){ array_unshift($a,["id"=>uniqid("d"),"cat"=>$cat,"jg"=>$jg,"title"=>$t,"file"=>"./downloads/".$fn]); $msg="Dokument hochgeladen."; } } } } if(isset($_POST["del_dl"])){ $did=$_POST["del_dl"]; $a=array_values(array_filter($a,function($x)use($did){return ($x["id"]??"")!==$did;})); $msg="Dokument gelöscht."; } file_put_contents($df,json_encode($a,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $cats=["elternbriefe"=>["Elternbriefe","fas fa-envelope-open-text"],"allgemein"=>["Allgemeines & Formulare","fas fa-folder-open"],"it_bus"=>["IT & Schülerbeförderung","fas fa-laptop-code"],"mensa_buch"=>["Mensa & Schulbücher","fas fa-book-reader"]]; $out="\n<!-- DL_START -->\n"; foreach($cats as $k=>$v){ $out.="<div style=\"background:#fff;border:1px solid #e2e8f0;border-top:4px solid #1565c0;border-radius:10px;padding:20px\"><h3 style=\"margin:0 0 12px;font-size:17px;color:#0f172a\"><i class=\"{$v[1]}\" style=\"color:#1565c0\"></i> {$v[0]}</h3><ul style=\"list-style:none;padding:0;margin:0;font-size:14px\">"; foreach($a as $it){ if(($it["cat"]??"")===$k){ $out.="<li data-jg=\"".htmlspecialchars($it["jg"]??"all")."\" style=\"margin-bottom:8px\"><a href=\"".htmlspecialchars($it["file"])."\" target=\"_blank\" style=\"color:#1565c0;text-decoration:none\"><i class=\"fas fa-file-pdf\" style=\"color:#dc2626\"></i> ".htmlspecialchars($it["title"])."</a></li>"; } } $out.="</ul></div>\n"; } $out.="<!-- DL_END -->\n"; $ix=file_get_contents(__DIR__ . "/../index.html"); $ix=preg_replace("/<!-- DL_START -->.*?<!-- DL_END -->/s",$out,$ix,1); file_put_contents(__DIR__ . "/../index.html",$ix); }
if(($is_news||$is_admin||($role==='editor'))&&(isset($_POST["add_arch"])||isset($_POST["del_arch"])||isset($_POST["arch_news"]))){ $af=__DIR__ . "/../data/archiv.json"; $ad=file_exists($af)?(json_decode(file_get_contents($af),true)?:["archiv"=>[]]):["archiv"=>[]]; if(!isset($ad["archiv"]))$ad["archiv"]=[]; if(isset($_POST["arch_news"])){ $nt=$_POST["arch_news"]; $nf=__DIR__ . "/../data/news.json"; $nd=file_exists($nf)?(json_decode(file_get_contents($nf),true)?:[]):[]; $list=isset($nd["news"])?$nd["news"]:$nd; $new_list=[]; foreach($list as $it){ if(($it["title"]??"")===$nt){ array_unshift($ad["archiv"],["date"=>$it["date"]??date("d.m.Y"),"schuljahr"=>"2026/2027","category"=>"Schulleben","title"=>$it["title"]??"","image"=>"./imag/schule-aussen.JPG","summary"=>mb_substr($it["text"]??"",0,110)."...","content"=>$it["text"]??""]); $msg="Meldung ins Schularchiv verschoben."; }else{ $new_list[]=$it; } } if(isset($nd["news"]))$nd["news"]=$new_list;else $nd=$new_list; file_put_contents($nf,json_encode($nd,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); } if(isset($_POST["add_arch"])){ $at=trim($_POST["a_title"]??""); $ac=trim($_POST["a_text"]??""); if($at!==""&&$ac!==""){ $img="./imag/schule-aussen.JPG"; if(!empty($_FILES["a_img"]["name"])&&$_FILES["a_img"]["error"]===0){ $ext=strtolower(pathinfo($_FILES["a_img"]["name"],PATHINFO_EXTENSION)); if(in_array($ext,["jpg","jpeg","png","webp"])){ $fn="arch_".time().".".$ext; if(move_uploaded_file($_FILES["a_img"]["tmp_name"],__DIR__ . "/../imag/".$fn))$img="./imag/".$fn; } } array_unshift($ad["archiv"],["date"=>trim($_POST["a_date"]??date("d.m.Y")),"schuljahr"=>trim($_POST["a_sj"]??"2026/2027"),"category"=>$_POST["a_cat"]??"Projekte","title"=>$at,"image"=>$img,"summary"=>mb_substr($ac,0,110)."...","content"=>$ac]); $msg="Archiv-Beitrag veröffentlicht."; } } if(isset($_POST["del_arch"])){ $idx_del=(int)$_POST["del_arch"]; array_splice($ad["archiv"],$idx_del,1); $msg="Archiv-Beitrag gelöscht."; } file_put_contents($af,json_encode($ad,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); }
if ($is_admin && isset($_POST['reset_pass'])) { $ru = $_POST['target_user'] ?? ''; $rp = $_POST['reset_new_pass'] ?? ''; if (isset($users[$ru]) && strlen($rp) >= 6) { $users[$ru] = ["pass" => password_hash($rp, PASSWORD_DEFAULT), "role" => (is_array($users[$ru]) ? ($users[$ru]['role'] ?? 'admin') : 'admin')]; file_put_contents($u_file, json_encode($users, JSON_PRETTY_PRINT)); $msg = "Passwort für '$ru' wurde geändert."; } else { $msg = "Fehler: Passwort muss mindestens 6 Zeichen haben."; } } if ($can_kk && isset($_POST['del_kk'])) { $kf = __DIR__ . '/../data/kummerkasten.json'; if (file_exists($kf)) { $kl = array_values(array_filter(json_decode(file_get_contents($kf), true) ?: [], fn($i) => ($i['id'] ?? '') !== $_POST['del_kk'])); file_put_contents($kf, json_encode($kl, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); $msg = "Nachricht gelöscht."; } } if ($is_admin && isset($_POST['del_user'])) {
$du = $_POST['target_user'];
$ac = 0; foreach ($users as $u) { if (($u['role'] ?? 'admin') === 'admin') $ac++; } if ($du === $_SESSION['dbs_logged_in']) { $msg = 'Fehler: Eigener Account kann nicht geloescht werden.'; } elseif (isset($users[$du]) && (($users[$du]['role'] ?? 'admin') === 'admin') && $ac <= 1) { $msg = 'Fehler: Letzter Admin kann nicht geloescht werden.'; } elseif (isset($users[$du])) { unset($users[$du]); file_put_contents($u_file, json_encode($users, JSON_PRETTY_PRINT)); $msg = "Benutzer '$du' entfernt."; }
}

preg_match_all('/<h3>([^<$]+)<\/h3>/', file_get_contents($k_file), $m); $teachers = array_map('trim', $m[1] ?? []);
$jf_init = __DIR__ . '/../data/kollegium.json';
if (file_exists($jf_init)) {
    $jd_init = json_decode(file_get_contents($jf_init), true);
    foreach (($jd_init['members'] ?? []) as $jm) {
        $jn = trim($jm['name'] ?? '');
        if ($jn !== '' && !in_array($jn, $teachers)) $teachers[] = $jn;
    }
}
preg_match_all('/<article class="news-card">.*?<h3>(.*?)<\/h3>/s', file_get_contents($i_file), $nm); $news_list = $nm[1] ?? [];
$pdf_files = is_dir($dl_dir) ? array_values(array_filter(scandir($dl_dir), function($f) use ($dl_dir) { return is_file($dl_dir . $f) && strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'pdf'; })) : [];
?>
<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>DBS Verwaltung</title>
<style>
body{font-family:system-ui,sans-serif;background:#f8fafc;margin:0;color:#1e293b}
header{background:#1565c0;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header a{color:#fff;text-decoration:none;background:rgba(255,255,255,.15);padding:6px 12px;border-radius:6px;font-size:14px}
.wrap{max-width:1150px;margin:24px auto;padding:0 16px}
.ok{background:#dcfce7;color:#166534;padding:12px;border-radius:8px;margin-bottom:16px;font-weight:600}.err-box{background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px;margin-bottom:16px;font-weight:600}
.emergency-box{background:#fff;border:2px solid <?= !empty($hinweis['emergency']) ? '#dc2626' : '#cbd5e1' ?>;border-radius:12px;padding:20px;margin-bottom:22px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(460px,1fr));gap:20px}
.card{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.05);border:1px solid #e2e8f0}
h3{margin-top:0;color:#1565c0;border-bottom:2px solid #e2e8f0;padding-bottom:8px}
label{display:block;font-size:13px;font-weight:600;margin-top:10px}
input[type="text"],input[type="email"],input[type="password"],input[type="file"],select,textarea{width:100%;padding:9px;margin-top:4px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box;font-family:inherit}
.btn{margin-top:14px;background:#1565c0;color:#fff;border:none;padding:10px 16px;border-radius:6px;cursor:pointer;font-weight:600}
.btn-red{background:#dc2626;color:#fff;border:none;padding:11px 18px;border-radius:6px;cursor:pointer;font-weight:700}
.btn-green{background:#16a34a;color:#fff;border:none;padding:11px 18px;border-radius:6px;cursor:pointer;font-weight:700}
.row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f1f5f9;gap:10px}
.del{background:#fee2e2;color:#dc2626;border:none;padding:4px 10px;border-radius:4px;cursor:pointer;font-size:12px;font-weight:600}
@media(max-width:600px){.grid{grid-template-columns:1fr}}
</style></head><body>
<header><div><strong>Don-Bosco-Schule Steinfeld</strong> – Redaktionssystem (<?= htmlspecialchars($_SESSION['dbs_logged_in']) ?> | Rolle: <?= strtoupper(htmlspecialchars($role)) ?>)</div><div style="display:flex;gap:10px"><a href="../index.html" target="_blank">Webseite ansehen</a><a href="?logout=1">Abmelden</a><a href="./schliessfaecher.php" style="background:#0284c7;color:#fff;padding:8px 14px;border-radius:8px;text-decoration:none;font-weight:600;margin-left:10px">🔐 Schließfächer (300)</a><a href="./ausleihe.php" style="background:#0f766e;color:#fff;padding:8px 14px;border-radius:8px;text-decoration:none;font-weight:600;margin-left:8px">📱 iPads &amp; Bücher</a> <a href="eltern_emails.php" style="color:#1565c0;text-decoration:none;font-weight:600;margin-left:12px;">Eltern-E-Mails (Krankmeldung)</a> </div></header>
<div class="wrap">
<?php if($msg): ?><div class="<?= strpos($msg, "Fehler:") === 0 ? "err-box" : "ok" ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if($is_editor): ?>
<div class="emergency-box">
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px">
<div><h3 style="margin:0;border:none;padding:0;color:<?= !empty($hinweis['emergency']) ? '#dc2626' : '#0f172a' ?>"><?= !empty($hinweis['emergency']) ? 'AKTIVER SCHULAUSFALL-BANNER' : 'Schulausfall-Banner (1-Klick-Steuerung)' ?></h3><small style="color:#64748b">Sofortige Meldung auf der Startseite bei Extremwetter / Glatteis (Landkreis Vechta).</small></div>
<form method="post" style="margin:0"><input type="hidden" name="ausfall_text" value="<?= htmlspecialchars($hinweis['text'] ?? '') ?>"><?php if(empty($hinweis['emergency'])): ?><button type="submit" name="toggle_schulausfall" class="btn-red">Schulausfall SOFORT aktivieren</button><?php else: ?><button type="submit" name="toggle_schulausfall" class="btn-green">Schulausfall beenden (Normalbetrieb)</button><?php endif; ?></form>
</div>
<form method="post" style="border-top:1px solid #e2e8f0;padding-top:12px"><label>Banner-Text:</label><input type="text" name="h_text" value="<?= htmlspecialchars($hinweis['text'] ?? '') ?>" required>
<div style="display:flex;gap:20px;align-items:center;margin-top:10px;flex-wrap:wrap">
<label style="margin:0;display:flex;align-items:center;gap:6px"><input type="checkbox" name="h_active" <?= !empty($hinweis['active']) ? 'checked' : '' ?>> Auf Startseite anzeigen</label>
<label style="margin:0;display:flex;align-items:center;gap:6px;color:#dc2626"><input type="checkbox" name="h_emergency" <?= !empty($hinweis['emergency']) ? 'checked' : '' ?>> Roter Notfall-Banner</label>
<button type="submit" name="save_hinweis" class="btn" style="margin:0;padding:7px 14px">Speichern</button>
</div>
</form>
</div>
<?php endif; ?>
<div class="grid">
<?php if($is_news): ?><?php if($is_news): ?><div class="card"><h3>Aktuelles: Neue Meldung</h3><form method="post" enctype="multipart/form-data"><label>Datum *</label><input type="text" name="news_date" value="<?= date('d.m.Y') ?>" required><label>Überschrift *</label><input type="text" name="news_title" required><label>Kategorie</label><select name="news_cat"><option value="Schulleben">Schulleben</option><option value="Projekte">Projekte</option><option value="Ausflüge">Ausflüge</option><option value="Infoabende">Infoabende</option></select><label>Text *</label><textarea name="news_text" rows="3" required></textarea><label>Bild (optional: JPG, PNG, WebP)</label><input type="file" name="news_img" accept=".jpg,.jpeg,.png,.webp" style="font-size:12px;"><label>Anhang (optional: PDF)</label><input type="file" name="news_pdf" accept=".pdf" style="font-size:12px;"><button name="add_news" class="btn">Veröffentlichen</button></form>
<h4 style="margin:18px 0 8px">Aktuelle Meldungen (<?= count($news_list) ?>)</h4><?php foreach($news_list as $n): ?><div class="row"><span><?= htmlspecialchars($n) ?></span><form method="post" style="margin:0"><input type="hidden" name="del_news_title" value="<?= htmlspecialchars($n) ?>"><select name="arch_cat" style="padding:3px 4px;font-size:11px;border:1px solid #cbd5e1;border-radius:4px;margin-right:4px;width:auto;display:inline-block"><option value="Schulleben">Schulleben</option><option value="Projekte">Projekte</option><option value="Ausflüge">Ausflüge</option><option value="Infoabende">Infoabende</option></select><button name="arch_news" value="<?= htmlspecialchars($n) ?>" style="background:#475569;color:#fff;border:none;border-radius:4px;padding:4px 8px;font-size:12px;margin-right:4px;cursor:pointer">Archivieren</button><button name="delete_news" class="del" onclick="return confirm('Wirklich unwiderruflich löschen?');">Löschen</button></form></div><?php endforeach; ?><div id="kollegium-empty" style="display:none;padding:12px 4px;color:#64748b;font-size:13px;text-align:center">Kein Eintrag gefunden</div></div>
<?php endif; ?>
<?php if(($is_news || $is_admin || ($role === 'editor'))): $dls=file_exists(__DIR__ . "/../data/downloads.json")?(json_decode(file_get_contents(__DIR__ . "/../data/downloads.json"),true)?:[]):[]; ?><div class="card"><h2>📁 Downloadbereich & Formulare</h2><form method="post" enctype="multipart/form-data"><label>Titel *</label><input type="text" name="dl_title" required><label>Kategorie</label><select name="dl_cat"><option value="elternbriefe">Elternbriefe</option><option value="allgemein">Allgemeines & Formulare</option><option value="it_bus">IT & Schülerbeförderung</option><option value="mensa_buch">Mensa & Schulbücher</option></select><label>Jahrgang</label><select name="dl_jg"><option value="all">Alle Jahrgänge</option><option value="5">Jahrgang 5</option><option value="6-8">Jahrgänge 6–8</option><option value="9-10">Jahrgänge 9–10</option></select><label>Datei (PDF, DOCX, Bild) *</label><input type="file" name="dl_file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg" required><button name="add_dl">Hochladen</button></form><hr style="margin:12px 0"><form method="post"><?php foreach($dls as $d): ?><div style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid #eee;font-size:13px"><span><?=htmlspecialchars($d["title"])?> (<?=htmlspecialchars($d["cat"])?>)</span><button name="del_dl" value="<?=htmlspecialchars($d["id"])?>" style="background:#dc2626;padding:3px 8px;font-size:11px">Löschen</button></div><?php endforeach; ?></form></div><?php endif; ?>

<?php endif; ?>
<?php if(($is_admin || ($role === 'editor'))):
$st_data = file_exists(__DIR__ . "/../data/stats.json") ? (json_decode(file_get_contents(__DIR__ . "/../data/stats.json"), true) ?: []) : [];
$st_defaults = [["num"=>"374","label"=>"Schüler/innen","img"=>""],["num"=>"42","label"=>"Lehrer/innen","img"=>""],["num"=>"18","label"=>"Klassen","img"=>""]];
for($k=0;$k<3;$k++){ if(!isset($st_data[$k])) $st_data[$k]=$st_defaults[$k]; }
?>
<div class="card">
<h2>📊 Schulstatistik & Bilder (Startseite)</h2>
<form method="post" enctype="multipart/form-data">
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:14px">
<?php for($i=0;$i<3;$i++): ?>
<div style="border:1px solid #cbd5e1;border-radius:8px;padding:12px;background:#f8fafc">
<strong>Karte <?= $i+1 ?> (<?= htmlspecialchars($st_data[$i]["label"]) ?>)</strong>
<label>Zahl (Animation)</label>
<input type="text" name="stat_num[<?= $i ?>]" value="<?= htmlspecialchars($st_data[$i]["num"]) ?>" required>
<label>Bezeichnung</label>
<input type="text" name="stat_label[<?= $i ?>]" value="<?= htmlspecialchars($st_data[$i]["label"]) ?>" required>
<label>Neues Bild hochladen (PNG, JPG, SVG)</label>
<input type="file" name="stat_img[<?= $i ?>]" accept=".png,.jpg,.jpeg,.webp,.svg,.gif" style="font-size:12px">
<?php if(!empty($st_data[$i]["img"])): ?>
<div style="margin-top:6px;font-size:12px;color:#0369a1">Aktiv: <?= htmlspecialchars(basename($st_data[$i]["img"])) ?></div>
<label style="font-weight:normal;font-size:12px;display:flex;align-items:center;gap:6px;margin-top:4px"><input type="checkbox" name="reset_stat_img[<?= $i ?>]" value="1" style="width:auto;margin:0"> Zurück zum Standard-Icon</label>
<?php endif; ?>
</div>
<?php endfor; ?>
</div>
<button name="save_stats">Statistik & Bilder speichern</button>
</form>
</div>
<?php endif; ?>

<?php if($is_admin): ?>
<div class="card"><h3>Kollegium</h3><form method="post" enctype="multipart/form-data"><label>Name *</label><input type="text" name="name" required><label>Fächer</label><input type="text" name="subjects"><label>Rolle</label><input type="text" name="role"><label>Raum</label><input type="text" name="room"><label>Telefon (optional)</label><input type="text" name="phone"><label>E-Mail</label><input type="email" name="email"><label>Kategorie</label><select name="category"><option value="lehrkraefte">Lehrkräfte</option><option value="schulleitung">Schulleitung</option><option value="sekretariat">Sekretariat &amp; Verwaltung</option><option value="assistenz">Pädagogische Assistenz</option><option value="it-medien">IT &amp; Medien</option><option value="sozialarbeit">Schulsozialarbeit</option></select><label>Foto (optional)</label><input type="file" name="t_file" accept="image/*"><button name="add_teacher" class="btn">Speichern</button></form>
<?php $kjp=__DIR__.'/../data/kollegium.json'; $kmm=[]; if(file_exists($kjp)){ $kjd=json_decode(file_get_contents($kjp),true); foreach(($kjd['members']??[]) as $km) if(!empty($km['name'])) $kmm[trim($km['name'])]=$km; } $khr=file_exists($k_file)?file_get_contents($k_file):''; ?>
<div style="display:flex;justify-content:space-between;align-items:center;margin:18px 0 8px;gap:10px;flex-wrap:wrap"><h4 style="margin:0">Kollegium (<?= count($teachers) ?>)</h4><input type="text" placeholder="Name suchen..." style="width:190px;margin:0;padding:5px 10px;font-size:13px;border:1px solid #cbd5e1;border-radius:6px" oninput="filterKollegium(this.value)"></div>
<div style="max-height:260px;overflow-y:auto;padding-bottom:80px"><?php foreach($teachers as $idx => $t): $tc=trim($t); $inf=$kmm[$tc]??[];
if(empty($inf) && $khr !== ''){
  $pos = strpos($khr, '<h3>'.$tc.'</h3>');
  if($pos !== false){
    $before = substr($khr, 0, $pos);
    $cstart = strrpos($before, '<div class="teacher-card"');
    $cend = strpos($khr, '</div></div>', $pos);
    if($cstart !== false && $cend !== false){
      $card = substr($khr, $cstart, $cend - $cstart + 12);
      if(preg_match('/data-category="([^"]*)"/', $card, $cm)) $inf['category'] = explode(' ', trim($cm[1]))[0] ?: 'lehrkraefte';
      if(preg_match('/<p class="teacher-subjects">.*?<\/strong>\s*(.*?)<\/p>/s', $card, $sm)) $inf['subjects'] = trim(strip_tags($sm[1]));
      if(preg_match('/<span class="teacher-role">(.*?)<\/span>/s', $card, $rm)) $inf['role'] = trim(strip_tags($rm[1]));
      if(preg_match('/fa-door-open"><\/i>\s*(.*?)<\/span>/s', $card, $rom)) $inf['room'] = trim(strip_tags($rom[1]));
      if(preg_match('/fa-phone"><\/i>\s*(.*?)<\/a>/s', $card, $phm)) $inf['phone'] = trim(strip_tags($phm[1]));
      if(preg_match('/mailto:([^"]*)"/s', $card, $emm)) $inf['email'] = trim($emm[1]);
    }
  }
}
$tp=htmlspecialchars(json_encode(['name'=>$tc,'subjects'=>$inf['subjects']??'','role'=>$inf['role']??'','room'=>$inf['room']??'','phone'=>$inf['phone']??'','email'=>$inf['email']??'','category'=>$inf['category']??'lehrkraefte'],JSON_UNESCAPED_UNICODE),ENT_QUOTES,'UTF-8'); ?>
<div class="row kollegium-item" data-name="<?= htmlspecialchars(strtolower($tc)) ?>" style="position:relative"><span><?= htmlspecialchars($tc) ?></span><div style="position:relative">
<button type="button" onclick="toggleKMenu(event,'kmenu-<?= $idx ?>')" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600">Aktionen &#9662;</button>
<div id="kmenu-<?= $idx ?>" class="k-dropdown" style="display:none;position:absolute;right:0;top:100%;margin-top:4px;background:#fff;border:1px solid #cbd5e1;border-radius:8px;box-shadow:0 8px 20px rgba(0,0,0,0.12);min-width:155px;z-index:50;overflow:hidden">
<button type="button" data-teacher="<?= $tp ?>" onclick="openEditTeacher(this)" style="display:block;width:100%;text-align:left;padding:8px 12px;background:none;border:none;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:13px;color:#0f172a">Bearbeiten</button>
<form method="post" enctype="multipart/form-data" style="margin:0;border-bottom:1px solid #f1f5f9"><input type="hidden" name="upd_name" value="<?= htmlspecialchars($tc) ?>"><input type="hidden" name="upd_photo" value="1"><label style="display:block;margin:0;padding:8px 12px;cursor:pointer;font-size:13px;color:#0369a1;font-weight:normal">Foto ändern<input type="file" name="u_file" accept="image/*" style="display:none" onchange="this.form.submit()"></label></form>
<form method="post" style="margin:0"><input type="hidden" name="del_name" value="<?= htmlspecialchars($tc) ?>"><button name="delete_teacher" onclick="return confirm('Wirklich unwiderruflich löschen?');" style="display:block;width:100%;text-align:left;padding:8px 12px;background:none;border:none;cursor:pointer;font-size:13px;color:#dc2626;font-weight:600">Entfernen</button></form>
</div></div></div><?php endforeach; ?></div>
<div id="edit-teacher-modal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:9999;align-items:center;justify-content:center;padding:16px">
<div style="background:#fff;border-radius:12px;max-width:460px;width:100%;padding:22px;box-shadow:0 20px 40px rgba(0,0,0,0.25);max-height:90vh;overflow-y:auto">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px"><h3 style="margin:0;font-size:18px">Eintrag bearbeiten</h3><button type="button" onclick="closeEditTeacher()" style="background:none;border:none;font-size:22px;cursor:pointer;color:#64748b">&times;</button></div>
<form method="post"><input type="hidden" name="orig_name" id="et-orig-name">
<label>Name *</label><input type="text" name="name" id="et-name" required>
<label>Fächer / Funktion</label><input type="text" name="subjects" id="et-subjects">
<label>Rolle / Position</label><input type="text" name="role" id="et-role">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px"><div><label>Raum</label><input type="text" name="room" id="et-room"></div><div><label>Telefon</label><input type="text" name="phone" id="et-phone"></div></div>
<label>E-Mail</label><input type="email" name="email" id="et-email">
<label>Kategorie</label><select name="category" id="et-category"><option value="lehrkraefte">Lehrkräfte</option><option value="schulleitung">Schulleitung</option><option value="sekretariat">Sekretariat &amp; Verwaltung</option><option value="assistenz">Pädagogische Assistenz</option><option value="it-medien">IT &amp; Medien</option><option value="sozialarbeit">Schulsozialarbeit</option></select>
<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px"><button type="button" onclick="closeEditTeacher()" style="background:#e2e8f0;color:#334155;border:none;padding:9px 15px;border-radius:6px;cursor:pointer;font-weight:600">Abbrechen</button><button type="submit" name="edit_teacher" class="btn" style="margin:0">Änderungen speichern</button></div>
</form></div></div>
<script>
function filterKollegium(q){ q=q.toLowerCase().trim(); var v=0; document.querySelectorAll(".kollegium-item").forEach(function(e){ var m=e.dataset.name.indexOf(q)!==-1; e.style.display=m?"flex":"none"; if(m)v++; }); var em=document.getElementById("kollegium-empty"); if(em)em.style.display=v===0?"block":"none"; }
function toggleKMenu(e,id){ e.stopPropagation(); var t=document.getElementById(id),o=t.style.display==="block"; document.querySelectorAll(".k-dropdown").forEach(function(m){m.style.display="none";}); t.style.display=o?"none":"block"; }
document.addEventListener("click",function(){ document.querySelectorAll(".k-dropdown").forEach(function(m){m.style.display="none";}); });
function openEditTeacher(b){ var d=JSON.parse(b.getAttribute("data-teacher")); ["orig-name","name","subjects","role","room","phone","email"].forEach(function(k){ document.getElementById("et-"+k).value=d[k==="orig-name"?"name":k]||""; }); document.getElementById("et-category").value=d.category||"lehrkraefte"; document.querySelectorAll(".k-dropdown").forEach(function(m){m.style.display="none";}); document.getElementById("edit-teacher-modal").style.display="flex"; }
function closeEditTeacher(){ document.getElementById("edit-teacher-modal").style.display="none"; }
</script></div>

<div class="card"><h3>Benutzerverwaltung</h3><form method="post"><label>Benutzername</label><input type="text" name="new_user" required><label>Passwort (min. 6 Zeichen)</label><input type="password" name="new_pass" required><label>Berechtigung</label><select name="new_role"><option value="admin">Administrator (Vollzugriff)</option><option value="editor">Verwaltung / Redaktion (Editor)</option><option value="news">Lehrkräfte / Redaktion (Nur News)</option><option value="sozialarbeit">Schulsozialarbeit (Kummerkasten)</option><option value="schliessfaecher">Schließfach-Verwaltung</option><option value="ipads">iPad-Verwaltung</option><option value="buecher">Schulbuch-Verwaltung</option></select><button name="save_user" class="btn">Speichern</button></form>
<h4 style="margin:18px 0 8px">Benutzer</h4><?php foreach($users as $uname => $ud): ?><div class="row"><strong><?= htmlspecialchars($uname) ?></strong> <small style="color:#64748b">(<?= htmlspecialchars(["admin"=>"Administrator", "editor"=>"Verwaltung / Redaktion", "news"=>"Lehrkräfte / Redaktion", "sozialarbeit"=>"Schulsozialarbeit","schliessfaecher"=>"Schließfächer","ipads"=>"iPad-Verwaltung","buecher"=>"Schulbücher"][$ud['role'] ?? 'admin'] ?? ($ud['role'] ?? 'admin')) ?>)</small><div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap"><form method="post" style="margin:0;display:flex;gap:4px"><input type="hidden" name="target_user" value="<?= htmlspecialchars($uname) ?>"><input type="password" name="reset_new_pass" placeholder="Neues Passwort" style="width:130px;padding:4px 8px;margin:0;font-size:12px" required minlength="6"><button name="reset_pass" style="background:#0284c7;color:#fff;border:none;padding:5px 9px;border-radius:4px;cursor:pointer;font-size:12px;font-weight:600">Passwort</button></form><?php if(count($users)>1 && $uname !== $_SESSION['dbs_logged_in']): ?><form method="post" style="margin:0"><input type="hidden" name="target_user" value="<?= htmlspecialchars($uname) ?>"><button name="del_user" class="del" onclick="return confirm('Wirklich unwiderruflich löschen?');">Entfernen</button></form><?php endif; ?></div></div><?php endforeach; ?></div>

<div class="card"><h3>Termine (Kalender &amp; Startseite)</h3><form method="post"><div style="display:grid;grid-template-columns:1fr 1fr;gap:10px"><div><label>Tag *</label><input type="text" name="t_day" placeholder="15" required></div><div><label>Monat *</label><input type="text" name="t_month" placeholder="FEB" required></div></div><label>Datum komplett</label><input type="text" name="t_fulldate" placeholder="15.02.2027"><label>Kategorie</label><select name="t_category"><option value="Schulbetrieb">Schulbetrieb</option><option value="Ferien">Ferien</option><option value="Eltern">Eltern</option></select><label>Titel *</label><input type="text" name="t_title" required><label>Beschreibung *</label><textarea name="t_desc" rows="2" required></textarea><button type="submit" name="add_termin" class="btn">Termin eintragen</button></form><h4 style="margin:18px 0 8px">Termine (<?= count($t_data["termine"]??[]) ?>)</h4><div style="max-height:180px;overflow-y:auto"><?php foreach(($t_data["termine"]??[]) as $i=>$tm): ?><div class="row"><span><strong><?= htmlspecialchars($tm["date"]??"") ?>:</strong> <?= htmlspecialchars($tm["title"]??"") ?></span><form method="post" style="margin:0"><input type="hidden" name="t_index" value="<?= (int)$i ?>"><button type="submit" name="del_termin_json" class="del" onclick="return confirm('Wirklich unwiderruflich löschen?');">L&ouml;schen</button></form></div><?php endforeach; ?></div></div>
<?php endif; ?>

<?php if($is_editor): ?>
<div class="card"><h3>Archiv (Chronik &amp; Berichte)</h3><form method="post"><label>Datum *</label><input type="text" name="a_date" value="<?= date('d.m.Y') ?>" required><label>Schuljahr</label><input type="text" name="a_sj" value="2026/2027"><label>Kategorie</label><select name="a_cat"><option value="Projekte">Projekte</option><option value="Ausflüge">Ausflüge</option><option value="Schulleben">Schulleben</option><option value="Infoabende">Infoabende</option></select><label>Titel *</label><input type="text" name="a_title" required><label>Bildpfad</label><input type="text" name="a_img" value="./imag/schule-aussen.JPG"><label>Kurzbeschreibung *</label><textarea name="a_summary" rows="2" required></textarea><label>Volltext</label><textarea name="a_content" rows="3"></textarea><button type="submit" name="add_archiv" class="btn">In Archiv speichern</button></form><h4 style="margin:18px 0 8px">Archiv-Einträge (<?= count($a_data["archiv"]??[]) ?>)</h4><div style="max-height:180px;overflow-y:auto"><?php foreach(($a_data["archiv"]??[]) as $ai=>$av): ?><div class="row"><span><strong><?= htmlspecialchars($av["date"]??"") ?>:</strong> <?= htmlspecialchars($av["title"]??"") ?></span><form method="post" style="margin:0"><input type="hidden" name="a_index" value="<?= (int)$ai ?>"><button type="submit" name="del_archiv" class="del" onclick="return confirm('Wirklich unwiderruflich löschen?');">L&ouml;schen</button></form></div><?php endforeach; ?></div></div>
<?php endif; ?>

<?php if($can_kk): ?>
<div class="card"><h3>Digitaler Kummerkasten (Eingegangene Nachrichten)</h3><?php $kk_f = __DIR__ . "/../data/kummerkasten.json"; $kk_list = file_exists($kk_f) ? (json_decode(file_get_contents($kk_f), true) ?: []) : []; if(empty($kk_list)): ?><p style="color:#64748b;font-size:13px">Noch keine Nachrichten vorhanden.</p>
<?php if($is_admin): ?>
<?php
$pin_cfg_file = __DIR__ . '/../config_pins.php';
$pin_cfg = file_exists($pin_cfg_file) ? require $pin_cfg_file : ['kollegium_pin'=>'7391', 'sekretariat_mail'=>'dbs-steinfeld@t-online.de', 'schulleitung_mail'=>'schulleitung@dbs-steinfeld.de'];
$pin_saved_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_kollegium_pin'])) {
    $new_kp = preg_replace('/[^0-9]/', '', $_POST['kollegium_pin'] ?? '');
    if (strlen($new_kp) >= 4) {
        $php_out = "<?php
return [
"
                 . "    'kollegium_pin' => '" . addslashes($new_kp) . "',
"
                 . "    'sekretariat_mail' => '" . addslashes($pin_cfg['sekretariat_mail']) . "',
"
                 . "    'schulleitung_mail' => '" . addslashes($pin_cfg['schulleitung_mail']) . "'
"
                 . "];
";
        if (@file_put_contents($pin_cfg_file, $php_out) !== false) {
            $pin_cfg['kollegium_pin'] = $new_kp;
            $pin_saved_msg = 'Kollegiums-PIN wurde erfolgreich gespeichert.';
        }
    }
}
?>
<hr style="margin:20px 0; border:none; border-top:1px solid #e2e8f0;">
<h3>Kollegiums-PIN (Krankmeldung)</h3>
<?php if($pin_saved_msg !== ''): ?>
  <p style="color:#16a34a; font-weight:600; font-size:13px;"><?= htmlspecialchars($pin_saved_msg) ?></p>
<?php endif; ?>
<form method="post">
  <label>Aktueller Kollegiums-PIN (4–6 Ziffern)</label>
  <input type="text" name="kollegium_pin" maxlength="6" pattern="[0-9]{4,6}" value="<?= htmlspecialchars($pin_cfg['kollegium_pin']) ?>" required>
  <button type="submit" name="save_kollegium_pin" class="btn">PIN speichern</button>
</form>
<?php endif; ?><?php else: foreach($kk_list as $ki=>$km): ?><div class="row" style="flex-direction:column;align-items:flex-start"><div style="display:flex;justify-content:space-between;width:100%"><strong><?= htmlspecialchars($km['date']??'') ?> – <?= htmlspecialchars($km['topic']??'Nachricht') ?></strong><?php if($is_admin): ?><form method="post" style="margin:0"><input type="hidden" name="kk_idx" value="<?= (int)$ki ?>"><button name="del_kk" class="del">Löschen</button></form><?php endif; ?></div><p style="margin:6px 0 0;font-size:13px"><?= nl2br(htmlspecialchars($km['text']??'')) ?></p></div><?php endforeach; endif; ?></div>
<?php endif; ?>

</div><script src="edit_ui.js?v=4"></script><script src="page_editor_ui.js?v=3"></script></body></html>


