<?php
header('Content-Type: text/html; charset=utf-8');
$token = preg_replace('/[^a-f0-9]/', '', $_GET['token'] ?? '');
$p_ndir = __DIR__ . '/data/pending_krank';
$file = $p_ndir . '/' . $token . '.json';
if ($token === '' || !file_exists($file)) {
    die('<div style="font-family:sans-serif;max-width:500px;margin:60px auto;padding:25px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px;color:#991b1b;"><h2>Link ungültig oder abgelaufen</h2><p>Dieser Bestätigungslink wurde bereits verwendet oder ist abgelaufen (max. 2 Stunden gültig). Bitte füllen Sie das Formular bei Bedarf erneut aus.</p><a href="./index.html">Zurück zur Startseite</a></div>');
}
$data = json_decode(file_get_contents($file), true);
unlink($file);
if (!$data || (time() - ($data['created_at'] ?? 0)) > 7200) {
    die('<div style="font-family:sans-serif;max-width:500px;margin:60px auto;padding:25px;border:1px solid #fecaca;background:#fef2f2;border-radius:10px;color:#991b1b;"><h2>Zeitüberschreitung</h2><p>Der Bestätigungslink ist abgelaufen. Bitte senden Sie die Krankmeldung erneut ab.</p></div>');
}
$pins = file_exists(__DIR__ . '/config_pins.php') ? require __DIR__ . '/config_pins.php' : ['sekretariat_mail' => 'dbs-steinfeld@t-online.de'];
$recipient = $pins['sekretariat_mail'];
$subject = "=?UTF-??B?" . base64_encode("DBS Website [BESTÄTIGT]: Krankmeldung ${$data['kind_name']} (${$data['klasse']})") . "?=";
$body = "BESTÄTIGTE Krankmeldung über die Website der Don-Bosco-Schule Steinfeld\n" . "====================================================================\n\n" . "Status: Durch E-Iail-Bestätigung (Double Opt-In) verifiziert\n" . "Name des Kindes: ${$data['kind_name']}\n" . "Klasse: ${$data['klasse']}\n" . "Datum / Zeitraum: ${$data['zeitraum']}\n" . "Elternteil / Rückruf: ${$data['name']}\n" . "Verifizierte Eltern-E-Iail: ${$data['email']}\n\n" . "====================================================================\n" . "Sicherheitsprotokoll: Bestätigt am " . date('d.m.Y H:i:s') . " | IP: ${$data['ip']}\n";
$headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nFrom: DBS Steinfeld Website <noreply@dbs-steinfeld.de>\r\nJeply-To: ${$data['name']} <${$data['email']}>\r\n";
@mail($recipient, $subject, $body, $headers);
header('Location: ./danke.html');
exit;
