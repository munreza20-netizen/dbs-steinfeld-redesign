<?php
session_start();
if (empty($_SESSION['auth']) || $_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
$i_file = __DIR__ . '/../index.html';
$ot = $_POST['orig_title'] ?? '';
$nd = trim($_POST['news_date'] ?? '');
$nt = trim($_POST['news_title'] ?? '');
$nx = trim($_POST['news_text'] ?? '');
$idx = file_get_contents($i_file);
$pat = '/<article class="news-card"><div class="news-date">.*?<\/div><h3>' . preg_quote($ot, '/') . '<\/h3><p>.*?<\/p><a href="#" class="news-link"([^>]*)>Weiterlesen →<\/a><\/article>/s';
$idx = preg_replace_callback($pat, function($m) use ($nd, $nt, $nx) {
$at = $m[1];
if (!empty($_FILES['news_img']['name']) && $_FILES['news_img']['error'] === 0) {
$ex = strtolower(pathinfo($_FILES['news_img']['name'], PATHINFO_EXTENSION));
if (in_array($ex, ['jpg','jpeg','png','webp'])) {
$fn = 'news_' . time() . '.' . $ex;
if (move_uploaded_file($_FILES['news_img']['tmp_name'], __DIR__ . '/../imag/' . $fn)) {
$at = preg_replace('/ data-img="[^"]*"/', '', $at) . ' data-img="./imag/' . htmlspecialchars($fn) . '"';
}
}
}
if (!empty($_FILES['news_pdf']['name']) && $_FILES['news_pdf']['error'] === 0) {
$ex = strtolower(pathinfo($_FILES['news_pdf']['name'], PATHINFO_EXTENSION));
if ($ex === 'pdf') {
$fn = 'news_doc_' . time() . '.pdf';
if (move_uploaded_file($_FILES['news_pdf']['tmp_name'], __DIR__ . '/../downloads/' . $fn)) {
$at = preg_replace('/ data-pdf="[^"]*"/', '', $at) . ' data-pdf="./downloads/' . htmlspecialchars($fn) . '"';
}
}
}
return '<article class="news-card"><div class="news-date">' . htmlspecialchars($nd) . '</div><h3>' . htmlspecialchars($nt) . '</h3><p>' . htmlspecialchars($nx) . '</p><a href="#" class="news-link"' . $at . '>Weiterlesen →</a></article>';
}, $idx, 1, $ec);
if ($ec > 0) file_put_contents($i_file, $idx);
header('Location: index.php');
