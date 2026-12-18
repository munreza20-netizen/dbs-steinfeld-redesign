<?php
session_start();
$dbsRole = strtolower($_SESSION['dbs_role'] ?? '');
$dbsUser = strtolower($_SESSION['dbs_logged_in'] ?? '');
$canManageEltern = !empty($_SESSION['dbs_logged_in']) && (
 in_array($dbsRole, ['admin', 'sekretariat'], true)
 || strpos($dbsUser, 'sekretariat') !== false
);
if (!$canManageEltern) {
 http_response_code(403);
 exit('Kein Zugriff.');
}
$file = dirname(__DIR__) . '/data/eltern_emails.txt';
if (!is_dir(dirname($file))) {
mkdir(dirname($file), 0770, true);
}
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_list'])) {
 file_put_contents($file, "# Registrierte Eltern-E-Mail-Adressen (Stand: " . date('d.m.Y H:i') . ")\n");
 $msg = 'Die Liste der registrierten E-Mail-Adressen wurde geleert.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
$raw = file_get_contents($_FILES['csv_file']['tmp_name']);
$found = [];
foreach (preg_split('/[;,\r\n\t\s]+/', $raw) as $part) {
$valid = filter_var(trim($part, " \"'\t\n\r"), FILTER_VALIDATE_EMAIL);
if ($valid) {
$found[strtolower($valid)] = strtolower($valid);
}
}
ksort($found);
$out = "# Registrierte Eltern-E-Mail-Adressen (Stand: " . date('d.m.Y H:i') . ")\n";
if (!empty($found)) {
$out .= implode("\n", $found) . "\n";
}
file_put_contents($file, $out);
$msg = count($found) . ' gültige E-Mail-Adressen wurden gespeichert.';
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_manual"])) { $found = []; foreach (preg_split("/[,;\r\n\t\s]+/", $_POST["manual_emails"] ?? "") as $p) { $v = filter_var(trim($p, " \"\x27\t\n\r"), FILTER_VALIDATE_EMAIL); if ($v) $found[strtolower($v)] = strtolower($v); } ksort($found); $o = "# Registrierte Eltern-E-Mail-Adressen (Stand: " . date("d.m.Y H:i") . ")\n" . (!empty($found) ? implode("\n", $found) . "\n" : ""); file_put_contents($file, $o); $msg = count($found) . " gültige E-Mail-Adressen gespeichert."; }
$cur = []; if (file_exists($file)) { foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $l = trim($l); if ($l !== "" && $l[0] !== "#") $cur[] = $l; } } $txt = implode("\n", $cur);
$count = 0;
if (file_exists($file)) {
foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
$line = trim($line);
if ($line !== '' && $line[0] !== '#') {
$count++;
}
}
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Registrierte Eltern-E-Mails (Krankmeldung)</title>
</head>
<body style="font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#1e293b;margin:0;padding:28px;">
<div style="max-width:720px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">
<a href="index.php" style="color:#1565c0;text-decoration:none;font-weight:600;">&larr; Zurück zum Admin-Bereich</a>
<h1 style="margin:14px 0 8px 0;font-size:1.4rem;">Registrierte Eltern-E-Mail-Adressen</h1>
<p style="margin:0 0 14px 0;color:#475569;font-size:.94rem;">Aktuell hinterlegte Adressen für die Online-Krankmeldung: <strong><?php echo $count; ?></strong></p>
<?php if ($msg !== ''): ?>
<div style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:10px 14px;border-radius:8px;margin-bottom:14px;"><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>
<form method="POST" style="margin-bottom:22px;"><label style="display:block;font-weight:600;margin-bottom:6px;">E-Mail-Adressen direkt bearbeiten (eine pro Zeile):</label><textarea name="manual_emails" rows="8" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;font-family:monospace;margin-bottom:10px;"><?php echo htmlspecialchars($txt); ?></textarea><button type="submit" name="save_manual" value="1" style="background:#16a34a;color:#fff;border:0;padding:10px 18px;border-radius:8px;font-weight:600;cursor:pointer;">Änderungen speichern</button></form><hr style="border:0;border-top:1px solid #e2e8f0;margin:20px 0;"><form method="POST" enctype="multipart/form-data">
<label style="display:block;font-weight:600;margin-bottom:8px;">CSV- oder TXT-Datei hochladen (alle gültigen E-Mail-Adressen werden automatisch erkannt):</label>
<input type="file" name="csv_file" accept=".csv,.txt" required style="margin-bottom:14px;display:block;">
<button type="submit" style="background:#1565c0;color:#fff;border:0;padding:10px 18px;border-radius:8px;font-weight:600;cursor:pointer;">Liste hochladen &amp; aktualisieren</button>
</form>
 <form method="POST" style="margin-top:12px;" onsubmit="return confirm('Möchten Sie wirklich alle gespeicherten Eltern-E-Mail-Adressen löschen?');">
 <button type="submit" name="clear_list" value="1" style="background:#dc2626;color:#fff;border:0;padding:9px 16px;border-radius:8px;font-weight:600;cursor:pointer;">Liste leeren</button>
 </form>
</div>
</body>
</html>
