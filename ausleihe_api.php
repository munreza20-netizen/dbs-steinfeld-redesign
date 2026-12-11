<?php
header("Content-Type: application/json; charset=utf-8");
$file = __DIR__ . "/data/ausleihe.json";
if (!is_dir(dirname($file))) mkdir(dirname($file), 0775, true);
if (!file_exists($file)) {
file_put_contents($file, json_encode(["student_ipads"=>[],"teacher_ipads"=>[],"books"=>[],"reports"=>[]], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
}
$data = json_decode(file_get_contents($file), true);
$action = $_REQUEST["action"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
$in = json_decode(file_get_contents("php://input"), true) ?? $_POST;
if ($action === "report_damage") {
$role = trim($in["role"] ?? "Schüler/in");
$name = trim($in["name"] ?? "");
$klasse = trim($in["klasse"] ?? "");
$item = trim($in["item"] ?? "");
$desc = trim($in["desc"] ?? "");
if ($name && $item && $desc) {
$data["reports"][] = ["id"=>uniqid(), "type"=>"damage", "role"=>$role, "name"=>$name, "klasse"=>$klasse, "item"=>$item, "desc"=>$desc, "date"=>date("d.m.Y H:i")];
file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo json_encode(["ok"=>true, "message"=>"Ihre Schadens-/Verlustmeldung wurde an die Medienverwaltung gesendet."]);
} else {
echo json_encode(["ok"=>false, "message"=>"Bitte alle Pflichtfelder ausfüllen."]);
}
exit;
}
if ($action === "request_loan") {
$name = trim($in["name"] ?? "");
$klasse = trim($in["klasse"] ?? "");
$category = trim($in["category"] ?? "Leih-iPad");
$note = trim($in["note"] ?? "");
if ($name && $klasse) {
$data["reports"][] = ["id"=>uniqid(), "type"=>"loan", "role"=>"Schüler/in", "name"=>$name, "klasse"=>$klasse, "item"=>$category, "desc"=>$note ?: "Neuer Ausleihantrag", "date"=>date("d.m.Y H:i")];
file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo json_encode(["ok"=>true, "message"=>"Ihr Ausleihantrag wurde erfolgreich registriert."]);
} else {
echo json_encode(["ok"=>false, "message"=>"Bitte Name und Klasse angeben."]);
}
exit;
}
}
echo json_encode(["ok"=>false]);
?>
