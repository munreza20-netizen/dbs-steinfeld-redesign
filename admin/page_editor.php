<?php
session_start();
if (empty($_SESSION['dbs_logged_in']) && empty($_SESSION['auth'])) { http_response_code(403); exit; }
$pages = [
'konzept-massnahmen.html' => 'Berufsorientierung: Konzept & Maßnahmen',
'praktikum.html' => 'Berufsorientierung: Praktikum',
'beratung.html' => 'Berufsorientierung: Berufsberatung & Links',
'partner.html' => 'Berufsorientierung: Schulpartner & Kooperationen',
'schulkonzept.html' => 'Schulkonzept',
'foerderverein.html' => 'Förderverein',
'gremien.html' => 'Gremien & Mitwirkung',
'elternbriefe.html' => 'Elternbriefe & Infos',
'schulanmeldung.html' => 'Schulanmeldung',
 'index.html' => 'Startseite & Online-Krankmeldung (PDF)',
];
$f = $_REQUEST['page'] ?? 'praktikum.html';
if (!isset($pages[$f])) $f = 'praktikum.html';
$path = __DIR__ . '/../' . $f;
$html = file_get_contents($path);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {
$texts = $_POST['texts'] ?? [];
$i = 0;
$html = preg_replace_callback('/<(h[1-4]|p|li)([^>]*)>(.*?)<\/\1>/s', function($m) use (&$i, $texts) {
if (strip_tags($m[3]) !== $m[3] || trim($m[3]) === '') return $m[0];
$val = isset($texts[$i]) ? htmlspecialchars(trim($texts[$i])) : $m[3];
$i++;
return "<{$m[1]}{$m[2]}>{$val}</{$m[1]}>";
}, $html);
if (!empty($_FILES['new_pdf']['name']) && $_FILES['new_pdf']['error'] === 0 && !empty($_POST['old_pdf'])) {
$old = basename($_POST['old_pdf']);
if (strtolower(pathinfo($_FILES['new_pdf']['name'], PATHINFO_EXTENSION)) === 'pdf' && file_exists(__DIR__ . '/../downloads/' . $old)) {
move_uploaded_file($_FILES['new_pdf']['tmp_name'], __DIR__ . '/../downloads/' . $old);
}
}
file_put_contents($path, $html);
echo json_encode(['ok' => true, 'msg' => 'Seite "' . $pages[$f] . '" gespeichert!']);
exit;
}

$items = [];
preg_replace_callback('/<(h[1-4]|p|li)([^>]*)>(.*?)<\/\1>/s', function($m) use (&$items) {
if (strip_tags($m[3]) === $m[3] && trim($m[3]) !== '') {
$items[] = ['tag' => strtoupper($m[1]), 'text' => html_entity_decode(trim($m[3]), ENT_QUOTES, 'UTF-8')];
}
return $m[0];
}, $html);
preg_match_all('/href="\.\/downloads\/([^"]+\.pdf)"/i', $html, $pdfs);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['pages' => $pages, 'current' => $f, 'items' => $items, 'pdfs' => array_values(array_unique($pdfs[1]))]);
