<?php
// DSGVO-konformer Formular-Mailer (keine Speicherung in Datenbank oder Dateien)
header('Content-Type: text/html; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
header('Location: ./index.html');
exit;
}

// Spam-Schutz (Honeypot)
if (!empty($_POST['website_url'])) {
header('Location: ./danke.html');
exit;
}

$recipient = 'dbs-steinfeld@t-online.de';
$betreff_typ = trim($_POST['betreff'] ?? $_POST['subject'] ?? 'Online-Anfrage');
$name = trim($_POST['name'] ?? $_POST['kollegium_name'] ?? '');
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$kind_name = trim($_POST['kind_name'] ?? '');
$klasse = trim($_POST['klasse'] ?? '');
$zeitraum = trim($_POST['zeitraum'] ?? '');
$message = trim($_POST['message'] ?? $_POST['vertretung_info'] ?? '');

if ($name === '' || ($message === '' && $kind_name === '')) {
http_response_code(400);
echo 'Bitte füllen Sie alle Pflichtfelder aus. <a href="javascript:history.back()">Zurück</a>';
exit;
}

// Header-Injection verhindern
$safe_name = str_replace(["\r", "\n"], ' ', $name);
$safe_typ = str_replace(["\r", "\n"], ' ', $betreff_typ);

$subject = "=?UTF-8?B?" . base64_encode("DBS Website: {$safe_typ} - {$safe_name}") . "?=";

$body = "Neue Online-Mitteilung über die Website der Don-Bosco-Schule Steinfeld\n";
$body .= "====================================================================\n\n";
$body .= "Anliegen / Art: {$safe_typ}\n";
$body .= "Absender / Name: {$safe_name}\n";
if ($email) {
$body .= "E-Mail-Adresse: {$email}\n";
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
$body .= "\nNachricht / Details:\n--------------------------------------------------------------------\n";
$body .= $message . "\n\n";
$body .= "====================================================================\n";
$body .= "Hinweis (DSGVO): Diese Daten wurden nicht auf dem Webserver gespeichert,\n";
$body .= "sondern direkt per E-Mail an das Sekretariat übermittelt.\n";

$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "From: DBS Steinfeld Website <noreply@dbs-steinfeld.de>\r\n";
if ($email) {
$headers .= "Reply-To: {$safe_name} <{$email}>\r\n";
}

$sent = @mail($recipient, $subject, $body, $headers);

// Auch bei AJAX/Fetch-Anfragen saubere JSON-Antwort liefern
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
|| (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

if ($is_ajax) {
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => true, 'mail_dispatched' => $sent]);
exit;
}

header('Location: ./danke.html');
exit;
