<?php
session_start();

if (isset($_SESSION["last_activity"]) && (time() - $_SESSION["last_activity"] > 300)) {
session_unset();
session_destroy();
header("Location: index.php?timeout=1");
exit;
}
$_SESSION["last_activity"] = time();

$dbsRole = strtolower($_SESSION["dbs_role"] ?? "");
$dbsUser = strtolower($_SESSION["dbs_logged_in"] ?? "");
$canManageEltern = !empty($_SESSION["dbs_logged_in"]) && (
in_array($dbsRole, ["admin", "sekretariat"], true)
|| strpos($dbsUser, "sekretariat") !== false
);
if (!$canManageEltern) {
http_response_code(403);
exit("Kein Zugriff.");
}

$file = dirname(__DIR__) . "/data/eltern_emails.txt";
if (!is_dir(dirname($file))) {
mkdir(dirname($file), 0770, true);
}

function load_emails($f) {
$l = [];
if (file_exists($f)) {
foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
$line = trim($line);
if ($line !== "" && $line[0] !== "#") {
$l[strtolower($line)] = strtolower($line);
}
}
}
ksort($l);
return $l;
}

function save_emails($f, $l) {
ksort($l);
$out = "# Registrierte Eltern-E-Mail-Adressen (Stand: " . date("d.m.Y H:i") . ")\n";
if (!empty($l)) {
$out .= implode("\n", $l) . "\n";
}
file_put_contents($f, $out);
}

$msg = "";
$msg_type = "success";
$emails = load_emails($file);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
if (isset($_POST["search_single"])) {
$q = strtolower(trim($_POST["search_email"] ?? ""));
if ($q === "") {
$msg = "Bitte E-Mail eingeben.";
$msg_type = "error";
} elseif (isset($emails[$q])) {
$msg = "Gefunden: Die E-Mail-Adresse (" . htmlspecialchars($q) . ") ist bereits registriert.";
$msg_type = "success";
} else {
$msg = "Nicht gefunden: Die E-Mail-Adresse (" . htmlspecialchars($q) . ") ist noch nicht hinterlegt.";
$msg_type = "info";
}
} elseif (isset($_POST["add_single"])) {
$m = strtolower(trim($_POST["single_email"] ?? ""));
if (filter_var($m, FILTER_VALIDATE_EMAIL)) {
if (isset($emails[$m])) {
$msg = "Diese E-Mail-Adresse ist bereits registriert.";
$msg_type = "info";
} else {
$emails[$m] = $m;
save_emails($file, $emails);
$msg = "Die E-Mail-Adresse (" . htmlspecialchars($m) . ") wurde erfolgreich hinzugefügt.";
}
} else {
$msg = "Bitte geben Sie eine gültige E-Mail-Adresse ein.";
$msg_type = "error";
}
} elseif (isset($_POST["remove_single"])) {
$m = strtolower(trim($_POST["remove_email"] ?? ""));
if (isset($emails[$m])) {
unset($emails[$m]);
save_emails($file, $emails);
$msg = "Die E-Mail-Adresse (" . htmlspecialchars($m) . ") wurde entfernt.";
} else {
$msg = "Diese E-Mail-Adresse wurde in der Liste nicht gefunden.";
$msg_type = "error";
}
} elseif (isset($_POST["save_manual"])) {
$found = [];
foreach (preg_split("/[,;\r\n\t\s]+/", $_POST["manual_emails"] ?? "") as $p) {
$v = filter_var(trim($p, " \"'\t\n\r"), FILTER_VALIDATE_EMAIL);
if ($v) {
$found[strtolower($v)] = strtolower($v);
}
}
$emails = $found;
save_emails($file, $emails);
$msg = count($emails) . " gültige E-Mail-Adresse(n) wurden gespeichert.";
} elseif (isset($_FILES["csv_file"]) && $_FILES["csv_file"]["error"] === UPLOAD_ERR_OK) {
$found = [];
foreach (preg_split("/[,;\r\n\t\s]+/", file_get_contents($_FILES["csv_file"]["tmp_name"])) as $p) {
$v = filter_var(trim($p, " \"'\t\n\r"), FILTER_VALIDATE_EMAIL);
if ($v) {
$found[strtolower($v)] = strtolower($v);
}
}
$emails = $found;
save_emails($file, $emails);
$msg = count($emails) . " gültige E-Mail-Adressen aus Datei gespeichert.";
} elseif (isset($_POST["clear_list"])) {
$emails = [];
save_emails($file, $emails);
$msg = "Die Liste wurde geleert.";
}
}

$count = count($emails);
$textarea_value = implode("\n", $emails);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta http-equiv="refresh" content="305;url=index.php?timeout=1">
<title>Eltern-E-Mail-Verwaltung (DSGVO)</title>
</head>
<body style="font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#1e293b;margin:0;padding:28px;">
<div style="max-width:680px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
<a href="index.php" style="color:#1565c0;text-decoration:none;font-weight:600;">&larr; Zurück zum Admin-Bereich</a>
<span style="font-size:0.8rem;color:#64748b;background:#f1f5f9;padding:4px 10px;border-radius:20px;">DSGVO-Schutz aktiv (Auto-Logout: 5 Min.)</span>
</div>

<h1 style="margin:16px 0 6px;font-size:1.35rem;">Eltern-E-Mail-Verwaltung</h1>
<p style="margin:0 0 20px;color:#475569;font-size:0.94rem;">
Aktuell registrierte Adressen: <strong><?php echo $count; ?></strong>
<span style="color:#64748b;font-size:0.85rem;">(aus Datenschutzgründen standardmäßig ausgeblendet)</span>
</p>

<?php if ($msg !== ""): ?>
<?php
$bg = "#f0fdf4"; $border = "#bbf7d0"; $color = "#166534";
if ($msg_type === "error") { $bg = "#fef2f2"; $border = "#fecaca"; $color = "#991b1b"; }
elseif ($msg_type === "info") { $bg = "#eff6ff"; $border = "#bfdbfe"; $color = "#1e40af"; }
?>
<div style="background:<?php echo $bg; ?>;border:1px solid <?php echo $border; ?>;color:<?php echo $color; ?>;padding:11px 14px;border-radius:8px;margin-bottom:20px;font-weight:500;font-size:0.92rem;">
<?php echo $msg; ?>
</div>
<?php endif; ?>

<!-- 1. Suchen / Prüfen -->
<form method="POST" style="background:#f8fafc;border:1px solid #e2e8f0;padding:15px;border-radius:10px;margin-bottom:14px;">
<label style="display:block;font-weight:600;margin-bottom:8px;font-size:0.95rem;">E-Mail-Adresse suchen / prüfen:</label>
<div style="display:flex;gap:10px;flex-wrap:wrap;">
<input type="email" name="search_email" required placeholder="suche@beispiel.de" style="flex:1;min-width:220px;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;">
<button type="submit" name="search_single" value="1" style="background:#0284c7;color:#fff;border:0;padding:9px 18px;border-radius:8px;font-weight:600;cursor:pointer;">Prüfen</button>
</div>
</form>

<!-- 2. Hinzufügen -->
<form method="POST" style="background:#f8fafc;border:1px solid #e2e8f0;padding:15px;border-radius:10px;margin-bottom:14px;">
<label style="display:block;font-weight:600;margin-bottom:8px;font-size:0.95rem;">Neue Eltern-E-Mail hinzufügen:</label>
<div style="display:flex;gap:10px;flex-wrap:wrap;">
<input type="email" name="single_email" required placeholder="neu@beispiel.de" style="flex:1;min-width:220px;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;">
<button type="submit" name="add_single" value="1" style="background:#16a34a;color:#fff;border:0;padding:9px 18px;border-radius:8px;font-weight:600;cursor:pointer;">+ Hinzufügen</button>
</div>
</form>

<!-- 3. Entfernen -->
<form method="POST" style="background:#f8fafc;border:1px solid #e2e8f0;padding:15px;border-radius:10px;margin-bottom:22px;">
<label style="display:block;font-weight:600;margin-bottom:8px;font-size:0.95rem;">Einzelne E-Mail-Adresse entfernen:</label>
<div style="display:flex;gap:10px;flex-wrap:wrap;">
<input type="email" name="remove_email" required placeholder="entfernen@beispiel.de" style="flex:1;min-width:220px;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;">
<button type="submit" name="remove_single" value="1" style="background:#dc2626;color:#fff;border:0;padding:9px 18px;border-radius:8px;font-weight:600;cursor:pointer;">Entfernen</button>
</div>
</form>

<!-- 4. Versteckte Gesamtliste -->
<div style="margin-bottom:22px;">
<button type="button" onclick="var b=document.getElementById('sbox');b.style.display=(b.style.display==='none'?'block':'none');" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:9px 16px;border-radius:8px;font-weight:600;cursor:pointer;font-size:0.9rem;">
Gesamte Liste anzeigen / bearbeiten
</button>
<div id="sbox" style="display:none;margin-top:14px;padding:16px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;">
<form method="POST">
<label style="display:block;font-weight:600;margin-bottom:6px;font-size:0.9rem;color:#b45309;">Achtung: Bitte nach der Bearbeitung wieder ausblenden!</label>
<textarea name="manual_emails" rows="8" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;font-family:monospace;margin-bottom:10px;"><?php echo htmlspecialchars($textarea_value); ?></textarea>
<button type="submit" name="save_manual" value="1" style="background:#16a34a;color:#fff;border:0;padding:9px 18px;border-radius:8px;font-weight:600;cursor:pointer;">Änderungen speichern</button>
</form>
</div>
</div>

<hr style="border:0;border-top:1px solid #e2e8f0;margin:20px 0;">

<!-- 5. Datei-Upload -->
<form method="POST" enctype="multipart/form-data">
<label style="display:block;font-weight:600;margin-bottom:8px;font-size:0.92rem;">CSV- oder TXT-Datei hochladen (ersetzt die aktuelle Liste):</label>
<input type="file" name="csv_file" accept=".csv,.txt" required style="margin-bottom:12px;display:block;">
<button type="submit" style="background:#1565c0;color:#fff;border:0;padding:9px 16px;border-radius:8px;font-weight:600;cursor:pointer;">Liste hochladen &amp; aktualisieren</button>
</form>

<!-- 6. Liste leeren -->
<form method="POST" style="margin-top:14px;" onsubmit="return confirm('Möchten Sie wirklich alle gespeicherten Eltern-E-Mail-Adressen löschen?');">


</div></body></html>
