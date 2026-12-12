<?php
// DSGVO-konformer Formular-Mailer mit PIN-Authentifizierung & Sicherheitsprotokoll
session_start();
header('Content-Type: text/html; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.html');
    exit;
}

// 1. Spam-Schutz (Honeypot)
if (!empty($_POST['website_url'])) {
    header('Location: ./danke.html');
    exit;
}

// 2. Rate-Limiting (Maximal 1 Meldung alle 60 Sekunden pro Sitzung)
if (isset($_SESSION['last_form_submit']) && (time() - $_SESSION['last_form_submit']) < 60) {
    http_response_code(429);
    echo '<script>alert("Bitte warten Sie eine Minute, bevor Sie eine weitere Meldung senden."); history.back();</script>';
    exit;
}

$pins = file_exists(__DIR__ . '/config_pins.php') ? require __DIR__ . '/config_pins.php' : [
    'eltern_pin' => '4829',
    'kollegium_pin' => '7391',
    'sekretariat_mail' => 'dbs-steinfeld@t-online.de',
    'schulleitung_mail' => 'dbs-steinfeld@t-online.de'
];

$betreff_typ = trim($_POST['betreff'] ?? $_POST['subject'] ?? 'Online-Anfrage');
$form_role   = trim($_POST['form_role'] ?? ''); // 'eltern' oder 'kollegium'
$entered_pin = trim($_POST['security_pin'] ?? '');

// 3. Server-seitige PIN-Prüfung für Krankmeldungen
if ($form_role === 'eltern') {
    if (!hash_equals($pins['eltern_pin'], $entered_pin)) {
        http_response_code(403);
        echo '<script>alert("Falscher Eltern-PIN! Bitte geben Sie den gültigen 4-stelligen PIN-Code ein."); history.back();</script>';
        exit;
    }
} elseif ($form_role === 'kollegium') {
    if (!hash_equals($pins['kollegium_pin'], $entered_pin)) {
        http_response_code(403);
        echo '<script>alert("Falscher Kollegiums-PIN! Bitte prüfen Sie den Zugangscode."); history.back();</script>';
        exit;
    }
}

$recipient  = ($form_role === 'kollegium' && !empty($pins['schulleitung_mail'])) ? $pins['schulleitung_mail'] : $pins['sekretariat_mail'];
$name       = trim($_POST['name'] ?? $_POST['kollegium_name'] ?? '');
$email      = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$telefon    = trim($_POST['telefon'] ?? '');
$kind_name  = trim($_POST['kind_name'] ?? '');
$klasse     = trim($_POST['klasse'] ?? '');
$zeitraum   = trim($_POST['zeitraum'] ?? '');
$message    = trim($_POST['message'] ?? $_POST['vertretung_info'] ?? '');

if ($name === '' || ($message === '' && $kind_name === '')) {
    http_response_code(400);
    echo '<script>alert("Bitte füllen Sie alle Pflichtfelder aus."); history.back();</script>';
    exit;
}

// Header-Injection verhindern
$safe_name = str_replace(["\r", "\n"], ' ', $name);
$safe_typ  = str_replace(["\r", "\n"], ' ', $betreff_typ);

$subject = "=?UTF-8?B?" . base64_encode("DBS Website: {$safe_typ} - {$safe_name}") . "?=";

$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unbekannt';
$timestamp  = date('d.m.Y H:i:s');

$body  = "Neue Online-Mitteilung über die Website der Don-Bosco-Schule Steinfeld\n";
$body .= "====================================================================\n\n";
$body .= "Anliegen / Art: {$safe_typ}\n";
$body .= "Absender / Name: {$safe_name}\n";
if ($email) {
    $body .= "E-Mail-Adresse: {$email}\n";
}
if ($telefon !== '') {
    $body .= "Rückrufnummer: {$telefon}\n";
}
if ($kind_name !== '') {
    $body .= "Name des Kindes: {$kind_name}\n";
}
if ($klasse !== '') {
    $body .= "Klasse: {$klasse}\n";
}
if ($zeitraum !== '') {
    $body .= "Datum / Zeitraum: {$zeitraum}\n";
}
if ($message !== '') {
    $body .= "\nNachricht / Details:\n--------------------------------------------------------------------\n";
    $body .= $message . "\n\n";
}
$body .= "====================================================================\n";
$body .= "Sicherheitsprotokoll: Zeitstempel {$timestamp} | IP-Adresse: {$ip_address}\n";
$body .= "Hinweis (DSGVO): Keine dauerhafte Speicherung auf dem Webserver.\n";

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "From: DBS Steinfeld Website <noreply@dbs-steinfeld.de>\r\n";
if ($email) {
    $headers .= "Reply-To: {$safe_name} <{$email}>\r\n";
}

$sent = @mail($recipient, $subject, $body, $headers);
$_SESSION['last_form_submit'] = time();

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'mail_dispatched' => $sent]);
    exit;
}

header('Location: ./danke.html');
exit;
