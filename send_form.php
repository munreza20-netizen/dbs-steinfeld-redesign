<?php
session_start();
header('Content-Type: text/html; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./index.html'); exit; }
if (!empty($_POST['website_url'])) { header('Location: ./danke.html'); exit; }
if (isset($_SESSION['last_form_submit']) && (time() - $_SESSION['last_form_submit']) < 60) {
    http_response_code(429);
    echo '<script>alert("Bitte warten Sie eine Minute, bevor Sie eine weitere Meldung senden."); history.back();</script>';
    exit;
}
$pins = file_exists(__DIR__ . '/config_pins.php') ? require __DIR__ . '/config_pins.php' : [
    'kollegium_pin' => '7391',
    'sekretariat_mail' => 'dbs-steinfeld@t-online.de',
    'schulleitung_mail' => 'dbs-steinfeld@t-online.de'
];
$betreff_typ = trim($_POST['betreff'] ?? $_POST['subject'] ?? 'Online-Anfrage');
$form_role   = trim($_POST['form_role'] ?? '');
$entered_pin = trim($_POST['security_pin'] ?? '');
$name        = trim($_POST['name'] ?? $_POST['kollegium_name'] ?? '');
$email       = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$kind_name   = trim($_POST['kind_name'] ?? '');
$klasse      = trim($_POST['klasse'] ?? '');
$zeitraum    = trim($_POST['zeitraum'] ?? '');
$message     = trim($_POST['message'] ?? $_POST['vertretung_info'] ?? '');
$ip_address  = $_SERVER['REMOTE_ADDR'] ?? 'Unbekannt';

if ($form_role === 'eltern') {
    if (!$email || $kind_name === '' || $klasse === '' || $name === '') {
        echo '<script>alert("Bitte füllen Sie alle Pflichtfelder inklusive gültiger E-Mail-Adresse aus."); history.back();</script>';
        exit;
    }
    $allow_file = __DIR__ . '/data/eltern_emails.txt';
if (file_exists($allow_file)) {
$allowed = [];
foreach (file($allow_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
$line = trim($line);
if ($line === '' || $line[0] === '#') continue;
foreach (preg_split('/[;,\s]+/', $line) as $part) {
$valid = filter_var(trim($part), FILTER_VALIDATE_EMAIL);
if ($valid) $allowed[strtolower($valid)] = true;
}
}
if (!empty($allowed) && !isset($allowed[strtolower($email)])) {
http_response_code(403);
echo '<script>alert("Diese E-Mail-Adresse ist nicht in der Schule registriert. Bitte verwenden Sie Ihre hinterlegte Adresse oder wenden Sie sich an das Sekretariat."); history.back();</script>';
exit;
}
}
$pending_dir = __DIR__ . '/data/pending_krank';
    if (!is_dir($pending_dir)) @mkdir($pending_dir, 0770, true);
    foreach (glob($pending_dir . '/*.json') as $old_f) {
        if (time() - filemtime($old_f) > 7200) @unlink($old_f);
    }
    $token = bin2hex(random_bytes(24));
    $payload = [
        'created_at' => time(),
        'kind_name'  => str_replace(["\r", "\n"], ' ', $kind_name),
        'klasse'     => str_replace(["\r", "\n"], ' ', $klasse),
        'zeitraum'   => str_replace(["\r", "\n"], ' ', $zeitraum),
        'name'       => str_replace(["\r", "\n"], ' ', $name),
        'email'      => $email,
        'ip'         => $ip_address
    ];
    file_put_contents($pending_dir . '/' . $token . '.json', json_encode($payload, JSON_UNESCAPED_UNICODE));
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'dbs-steinfeld.de';
    $dir    = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $confirm_url = "{$scheme}://{$host}{$dir}/confirm_krankmeldung.php?token={$token}";
file_put_contents(__DIR__ . '/data/test_link.txt', date('H:i:s') . ' -> ' . $confirm_url . PHP_EOL, FILE_APPEND);

    $sub_parent = "=?UTF-8?B?" . base64_encode("Bitte bestätigen Sie die Krankmeldung für {$payload['kind_name']}") . "?=";
    $msg_parent = "Guten Tag {$payload['name']},\n\nbitte bestätigen Sie die Online-Krankmeldung für {$payload['kind_name']} (Klasse {$payload['klasse']}) durch Klick auf den folgenden Link:\n\n{$confirm_url}\n\nErst nach diesem Klick wird die Meldung an das Sekretariat übermittelt.\n\nMit freundlichen Grüßen\nDon-Bosco-Schule Steinfeld";
    $hdr_parent = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nFrom: DBS Steinfeld <noreply@dbs-steinfeld.de>\r\n";
    @mail($email, $sub_parent, $msg_parent, $hdr_parent);
    $_SESSION['last_form_submit'] = time();
    echo '<script>alert("Fast fertig! Wir haben Ihnen einen Bestätigungslink an ' . htmlspecialchars($email) . ' gesendet. Bitte klicken Sie auf den Link in Ihrem Postfach, um die Krankmeldung abzuschließen."); window.location.href="./index.html";</script>';
    exit;
}

if ($form_role === 'kollegium') {
    if (!hash_equals($pins['kollegium_pin'], $entered_pin)) {
        http_response_code(403);
        echo '<script>alert("Falscher Kollegiums-PIN! Bitte prüfen Sie den Zugangscode."); history.back();</script>';
        exit;
    }
}

$recipient = ($form_role === 'kollegium' && !empty($pins['schulleitung_mail'])) ? $pins['schulleitung_mail'] : $pins['sekretariat_mail'];
$safe_name = str_replace(["\r", "\n"], ' ', $name);
$safe_typ  = str_replace(["\r", "\n"], ' ', $betreff_typ);
$subject   = "=?UTF-8?B?" . base64_encode("DBS Website: {$safe_typ} - {$safe_name}") . "?=";
$timestamp = date('d.m.Y H:i:s');

$body  = "Neue Online-Mitteilung über die Website der Don-Bosco-Schule Steinfeld\n====================================================================\n\n";
$body .= "Anliegen / Art: {$safe_typ}\nAbsender / Name: {$safe_name}\n";
if ($email) $body .= "E-Mail-Adresse: {$email}\n";
if ($zeitraum !== '') $body .= "Datum / Zeitraum: {$zeitraum}\n";
if ($message !== '') $body .= "\nNachricht / Details:\n--------------------------------------------------------------------\n{$message}\n\n";
$body .= "====================================================================\nSicherheitsprotokoll: Zeitstempel {$timestamp} | IP-Adresse: {$ip_address}\n";

$headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nFrom: DBS Steinfeld Website <noreply@dbs-steinfeld.de>\r\n";
if ($email) $headers .= "Reply-To: {$safe_name} <{$email}>\r\n";

@mail($recipient, $subject, $body, $headers);
$_SESSION['last_form_submit'] = time();
header('Location: ./danke.html');
exit;
