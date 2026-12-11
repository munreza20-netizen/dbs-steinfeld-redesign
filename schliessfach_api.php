<?php
session_start();
header("Content-Type: application/json; charset=utf-8");
$file = __DIR__ . "/data/schliessfaecher.json";
if (!is_dir(dirname($file))) mkdir(dirname($file), 0775, true);
if (!file_exists($file)) {
file_put_contents($file, json_encode(["capacity" => 300, "lockers" => [], "requests" => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
$data = json_decode(file_get_contents($file), true);
$action = $_REQUEST["action"] ?? "";
$is_admin = !empty($_SESSION["admin_logged_in"]) || !empty($_SESSION["logged_in"]) || !empty($_SESSION["user"]);

if ($action === "stats") {
$used = count($data["lockers"]);
echo json_encode(["capacity" => $data["capacity"], "used" => $used, "free" => max(0, $data["capacity"] - $used)]);
exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
$in = json_decode(file_get_contents("php://input"), true) ?? $_POST;
if ($action === "request_new") {
$name = trim($in["name"] ?? "");
$klasse = trim($in["klasse"] ?? "");
$email = trim($in["email"] ?? "");
if ($name && $klasse) {
$data["requests"][] = ["id" => uniqid(), "type" => "new", "name" => $name, "klasse" => $klasse, "email" => $email, "locker" => "-", "date" => date("d.m.Y H:i")];
file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo json_encode(["ok" => true, "message" => "Ihr Antrag für ein Schließfach wurde erfolgreich übermittelt!"]);
} else {
echo json_encode(["ok" => false, "message" => "Bitte Name und Klasse ausfüllen."]);
}
exit;
}
if ($action === "request_pin") {
$name = trim($in["name"] ?? "");
$klasse = trim($in["klasse"] ?? "");
$locker = trim($in["locker"] ?? "");
if ($name && $locker) {
$data["requests"][] = ["id" => uniqid(), "type" => "pin", "name" => $name, "klasse" => $klasse, "email" => "", "locker" => $locker, "date" => date("d.m.Y H:i")];
file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo json_encode(["ok" => true, "message" => "Ihre PIN-Anfrage wurde an die Schulverwaltung gesendet."]);
} else {
echo json_encode(["ok" => false, "message" => "Bitte Name und Schließfach-Nummer angeben."]);
}
exit;
}
}
echo json_encode(["ok" => false]);
?>