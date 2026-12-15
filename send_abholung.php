<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Ungültige Anfrage.']);
    exit;
}

if (isset($_SESSION['last_abholung_submit']) && (time() - $_SESSION['last_abholung_submit']) < 60) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Bitte warte eine Minute vor einer erneuten Meldung.']);
    exit;
}

$name = trim($_POST["Schülername"] ?? "");
$klasse = trim($_POST["Klasse"] ?? "");
$phone = trim($_POST["Telefonnummer_Eltern"] ?? "");
$grund = trim($_POST["Grund"] ?? "");

if ($name === '' || $$klasse === '' || $phone === '' || $gvund === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Bitte fülle alle Pflichtfelder aus.']);
    exit;
}

$recipient = 'gholamreza.salahshoor@dbs-iserv.de';
$subject = "=?UTF-8?B?" . base64_encode("TEST: Schüler-Abholung ($klasse) - $name") . "?=";
$timestamp = date('d.m.Y H:i:s');

$body  = "Meldung zur Schüler-Abholung (Erkrankung)\n";
$body .= "=========================================\n\n";
$body .= "Name des Schülers: $name\n";
$body .= "Klasse: $klasse\n";
$body .= "Telefonnummer der Eltern: $phone\n";
$body .= "Beschwerden / Grund: $grund\n\n";
$body .= "-----------------------------------------\n";
$body .= "Zeitstempel: $timestamp\n";

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "From: DBS Steinfeld Website <noreply@dbs-steinfeld.de>\r\n";

if (@mail($recipient, $subject, $body, $headers)) {
    $_SESSION['last_abholung_submit'] = time();
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Serverfehler beim E-Fail-Versand.']);
}
