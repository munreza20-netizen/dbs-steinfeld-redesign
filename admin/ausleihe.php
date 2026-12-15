<?php
session_start();
$r=$_SESSION["dbs_role"]??"admin";if(empty($_SESSION["dbs_logged_in"])||!in_array($r,["admin","ipads","buecher"])){header("Location: index.php");exit;}$canIpad=in_array($r,["admin","ipads"]);$canBook=in_array($r,["admin","buecher"]);
$f = __DIR__ . "/../data/ausleihe.json";
if (!is_dir(dirname($f))) mkdir(dirname($f), 0775, true);
if (!file_exists($f)) file_put_contents($f, json_encode(["student_ipads"=>[],"teacher_ipads"=>[],"books"=>[],"reports"=>[]], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$d = json_decode(file_get_contents($f), true);
$msg = ""; $err = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_pdf"])) {
$allowed = [];
if ($canIpad) {
$allowed["schueler_ipad"] = "Leihvertrag_Schueler_iPad.pdf";
$allowed["lehrkraft_ipad"] = "Leihvertrag_Lehrkraefte_iPad.pdf";
}
if ($canBook) {
$allowed["schulbuch"] = "Bedingungen_Schulbuchausleihe.pdf";
}
$targetKey = $_POST["pdf_type"] ?? "";
if (!isset($allowed[$targetKey])) {
$err = "Keine Berechtigung oder ungültiger Dokumenttyp.";
} elseif (!isset($_FILES["pdf_file"]) || $_FILES["pdf_file"]["error"] !== UPLOAD_ERR_OK) {
$err = "Bitte wählen Sie eine gültige PDF-Datei aus.";
} elseif ($_FILES["pdf_file"]["size"] > 10 * 1024 * 1024) {
$err = "Die PDF-Datei darf maximal 10 MB groß sein.";
} else {
$tmp = $_FILES["pdf_file"]["tmp_name"];
$ext = strtolower(pathinfo($_FILES["pdf_file"]["name"], PATHINFO_EXTENSION));
$header = file_get_contents($tmp, false, null, 0, 5);
if ($ext !== "pdf" || $header !== "%PDF-") {
$err = "Nur echte PDF-Dateien (.pdf) sind erlaubt.";
} else {
$dlDir = __DIR__ . "/../downloads";
if (!is_dir($dlDir)) mkdir($dlDir, 0775, true);
if (move_uploaded_file($tmp, $dlDir . "/" . $allowed[$targetKey])) {
$msg = "PDF-Dokument (" . htmlspecialchars($allowed[$targetKey]) . ") erfolgreich aktualisiert.";
} else {
$err = "Fehler beim Speichern der Datei auf dem Server.";
}
}
}
} if(isset($_GET["export_ipads"])&&$canIpad){header("Content-Type: text/csv; charset=utf-8");header("Content-Disposition: attachment; filename=iPad_Ausleihe_".date("Y-m-d").".csv");echo "\xEF\xBB\xBFGruppe;Inventar;Seriennr;Name;Klasse;Zubehoer;Ausgabe;Rueckgabe;Vertrag;Status\n";foreach(["student_ipads"=>"Schueler","teacher_ipads"=>"Lehrkraft"] as $k=>$g){foreach($d[$k] as $x){$m=$_GET["mode"]??"all";if($m==="overdue"&&!isOverdue($x["due_date"]??"",$x["status"]))continue;if($m==="contract"&&(($x["contract"]??"Offen")==="Unterschrieben"||$x["status"]==="Zurückgegeben"))continue;if($m==="defect"&&$x["status"]!=="Defekt / Reparatur")continue;echo "$g;{$x['inv']};{$x['serial']};{$x['name']};{$x['klasse']};{$x['acc']};{$x['date']};".($x['due_date']??"").";".($x['contract']??"Offen").";{$x['status']}\n";}}exit;} if(isset($_GET["export_books"])&&$canBook){header("Content-Type: text/csv; charset=utf-8");header("Content-Disposition: attachment; filename=Schulbuecher_".date("Y-m-d").".csv");echo "\xEF\xBB\xBFName;Klasse;Buecher;Ausgabe;Rueckgabe;Status\n";foreach($d["books"] as $b){$m=$_GET["mode"]??"all";if($m==="overdue"&&!isOverdue($b["due_date"]??"",$b["status"]))continue;if($m==="open"&&$b["status"]==="Zurückgegeben")continue;echo "{$b['name']};{$b['klasse']};{$b['books']};{$b['date']};".($b['due_date']??"").";{$b['status']}\n";}exit;}
function isOverdue($due, $st) { return $due && $st !== "Zurückgegeben" && strtotime($due) < strtotime(date("Y-m-d")); }
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_ipad"])) {
$role = $_POST["role"] === "Lehrkraft" ? "teacher_ipads" : "student_ipads";
$inv = trim($_POST["inv"]); $serial = trim($_POST["serial"]); $name = trim($_POST["name"]); $klasse = trim($_POST["klasse"]); $acc = trim($_POST["acc"]); $due = trim($_POST["due_date"] ?? "");
if ($inv !== "" && $name !== "") {
$dup = null;
foreach (["student_ipads", "teacher_ipads"] as $gk) {
foreach ($d[$gk] as $ex) {
if ($ex["status"] !== "Zurückgegeben" && (strcasecmp($ex["inv"], $inv) === 0 || ($serial !== "" && !empty($ex["serial"]) && strcasecmp($ex["serial"], $serial) === 0))) {
$dup = $ex; $dup["gl"] = $gk === "teacher_ipads" ? "Lehrkraft" : "Schüler/in"; break 2;
}
}
}
if ($dup) {
$err = "Doppelvergabe verhindert! iPad (" . $dup["inv"] . ($dup["serial"] ? " / SN: " . $dup["serial"] : "") . ") ist nicht verfügbar. Status: „" . $dup["status"] . "“ bei " . $dup["name"] . " (" . $dup["gl"] . ($dup["klasse"] ? ", " . $dup["klasse"] : "") . ", seit: " . $dup["date"] . (!empty($dup["due_date"]) ? ", Rückgabe bis: " . date("d.m.Y", strtotime($dup["due_date"])) : "") . ").";
} else {
$d[$role][] = ["id"=>uniqid(),"inv"=>$inv,"serial"=>$serial,"name"=>$name,"klasse"=>$klasse,"acc"=>$acc,"status"=>"Ausgeliehen (OK)","contract"=>"Offen","date"=>date("d.m.Y"),"due_date"=>$due];
file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
}
}
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
if (isset($_POST["upd_ipad_status"])) { foreach ($d[$_POST["grp"]] as &$it) if ($it["id"] === $_POST["id"]) $it["status"] = $_POST["status"]; file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Status aktualisiert."; }
if (isset($_POST["del_ipad"])) { $grp = $_POST["grp"]; $d[$grp] = array_values(array_filter($d[$grp], fn($x) => $x["id"] !== $_POST["id"])); file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Eintrag entfernt."; }
if (isset($_POST["add_book"])) {
$name = trim($_POST["b_name"]); $klasse = trim($_POST["b_klasse"]); $books = trim($_POST["b_list"]); $due = trim($_POST["b_due"] ?? "");
if ($name !== "" && $books !== "") { $d["books"][] = ["id"=>uniqid(),"name"=>$name,"klasse"=>$klasse,"books"=>$books,"status"=>"Ausgeliehen","date"=>date("d.m.Y"),"due_date"=>$due]; file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Schulbuch-Ausleihe für $name gespeichert."; }
}
if (isset($_POST["toggle_book"])) { foreach ($d["books"] as &$b) if ($b["id"] === $_POST["id"]) $b["status"] = $b["status"] === "Ausgeliehen" ? "Zurückgegeben" : "Ausgeliehen"; file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Status geändert."; }
if (isset($_POST["del_book"])) { $d["books"] = array_values(array_filter($d["books"], fn($x) => $x["id"] !== $_POST["id"])); file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Buch-Eintrag gelöscht."; }
if (isset($_POST["del_rep"])) { $d["reports"] = array_values(array_filter($d["reports"], fn($x) => $x["id"] !== $_POST["id"])); file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Meldung erledigt."; }
}
if (isset($_POST["del_rep"])) { $d["reports"] = array_values(array_filter($d["reports"], fn($x) => $x["id"] !== $_POST["id"])); file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Meldung erledigt."; }
?>
<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8"><title>iPad- &amp; Schulbuchverwaltung</title>
<style>body{font-family:system-ui,sans-serif;background:#f1f5f9;margin:0;padding:24px;color:#0f172a}.wrap{max-width:1250px;margin:0 auto}.card{background:#fff;border-radius:12px;padding:22px;box-shadow:0 4px 14px rgba(0,0,0,.06);margin-bottom:22px}h1,h2{margin-top:0;color:#1565c0}.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}input,select{padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:.92rem}button{background:#1565c0;color:#fff;border:none;padding:9px 15px;border-radius:8px;font-weight:600;cursor:pointer}button.sec{background:#475569}button.del{background:#dc2626}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{padding:10px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:.9rem}.badge{padding:3px 9px;border-radius:12px;font-size:.78rem;font-weight:700;display:inline-block}.dmg{background:#fee2e2;color:#991b1b}.loan{background:#dbeafe;color:#1e40af}.ok{background:#dcfce7;color:#166534}.over{background:#fef2f2}@media print{button,form,input,select,.no-print{display:none!important}body{background:#fff;padding:0}.card{box-shadow:none;border:1px solid #ccc}}</style></head>
<body><div class="wrap">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px"><h1>📱 iPad- &amp; Schulbuchverwaltung</h1><div><?php if($r==="admin"): ?><a href="./schliessfaecher.php" style="text-decoration:none;background:#0284c7;color:#fff;padding:10px 14px;border-radius:8px;font-weight:600;margin-right:8px">🔐 Schließfächer</a><?php endif; ?><a href="<?=($r==="admin")?"./index.php":"./index.php?logout=1"?>" style="text-decoration:none;background:#0f172a;color:#fff;padding:10px 16px;border-radius:8px;font-weight:600"><?=($r==="admin")?"&larr; Admin-Panel":"Abmelden"?></a></div></div>
<?php if($msg): ?><div style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600"><?=htmlspecialchars($msg)?></div><?php endif; ?>
<?php if($err): ?><div style="background:#fee2e2;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600">⚠️ <?=htmlspecialchars($err)?></div><?php endif; ?>
<div class="card"><h2>1. Eingegangene Meldungen &amp; Anträge (<?=count($d["reports"])?>)</h2>
<?php if(empty($d["reports"])): ?><p style="color:#64748b">Keine offenen Meldungen.</p><?php else: ?>
<table><tr><th>Typ</th><th>Person</th><th>Klasse</th><th>Gerät/Buch</th><th>Beschreibung</th><th>Datum</th><th>Aktion</th></tr>
<?php foreach($d["reports"] as $r): $isB=stripos($r["item"]." ".$r["desc"],"buch")!==false; if((!$canIpad && !$isB)||(!$canBook && $isB)) continue; ?><tr><td><span class="badge <?=$r["type"]==="damage"?"dmg":"loan"?>"><?=$r["type"]==="damage"?"Schaden":"Antrag"?></span></td><td><strong><?=htmlspecialchars($r["name"])?></strong></td><td><?=htmlspecialchars($r["klasse"])?></td><td><?=htmlspecialchars($r["item"])?></td><td><?=htmlspecialchars($r["desc"])?></td><td><?=htmlspecialchars($r["date"])?></td><td><form method="post"><input type="hidden" name="id" value="<?=$r["id"]?>"><button name="del_rep" class="sec">Erledigt</button></form></td></tr><?php endforeach; ?></table><?php endif; ?></div>
<div class="card"><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px"><h2><?php if($canIpad): ?>2. Leih-iPads verwalten</h2><div style="display:flex;gap:8px;flex-wrap:wrap"><select id="ipadCsvMode" class="no-print" style="padding:7px 10px;border-radius:8px;border:1px solid #cbd5e1;font-size:.86rem"><option value="all">Alle iPads</option><option value="overdue">Nur Überfällige ⚠️</option><option value="contract">Vertrag offen ⏳</option><option value="defect">Nur Defekt / Reparatur</option></select><a href="?export_ipads=1" onclick="this.href='?export_ipads=1&mode='+document.getElementById('ipadCsvMode').value" class="no-print" style="background:#16a34a;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none;font-size:.88rem;font-weight:600">📊 iPad-Liste (CSV)</a><button type="button" onclick="window.print()" class="sec no-print" style="padding:8px 12px;font-size:.88rem">🖨️ Drucken</button><input type="text" id="ipadSearch" onkeyup="filterIpads()" placeholder="Suchen..." style="width:200px"></div></div>
<form method="post" class="row"><select name="role"><option value="Schüler/in">Schüler-iPad</option><option value="Lehrkraft">Lehrkräfte-iPad</option></select><input type="text" name="inv" placeholder="Inventar-Nr. *" required style="width:130px"><input type="text" name="serial" placeholder="Seriennr." style="width:130px"><input type="text" name="name" placeholder="Name *" required style="flex:1;min-width:140px"><input type="text" name="klasse" placeholder="Klasse" style="width:100px"><input type="text" name="acc" placeholder="Zubehör" style="width:120px"><label style="font-size:.82rem">Bis: <input type="date" name="due_date" style="padding:7px"></label><button type="submit" name="add_ipad">Speichern</button></form>
<?php foreach(["student_ipads"=>"Schüler-iPads","teacher_ipads"=>"Lehrkräfte-iPads"] as $gk=>$gtit): ?>
<h3 style="margin-top:18px"><?=$gtit?> (<?=count($d[$gk])?>)</h3>
<table class="ipadTable"><tr><th>Inventar</th><th>Seriennr.</th><th>Name</th><th>Klasse</th><th>Zubehör</th><th>Leihvertrag</th><th>Ausgabe / Rückgabe</th><th>Status</th><th>Aktion</th></tr>
<?php foreach($d[$gk] as $i): $ov=isOverdue($i["due_date"]??"",$i["status"]); ?>
<tr class="<?=$ov?"over":""?>"><td><strong><?=htmlspecialchars($i["inv"])?></strong></td><td><?=htmlspecialchars($i["serial"])?></td><td><strong><?=htmlspecialchars($i["name"])?></strong></td><td><?=htmlspecialchars($i["klasse"])?></td><td><?=htmlspecialchars($i["acc"])?></td><td><form method="post"><input type="hidden" name="grp" value="<?=$gk?>"><input type="hidden" name="id" value="<?=$i["id"]?>"><button name="toggle_contract" style="padding:3px 8px;font-size:.78rem;background:<?=(($i["contract"]??"Offen")==="Unterschrieben")?"#16a34a":"#d97706"?>"><?=(($i["contract"]??"Offen")==="Unterschrieben")?"✓ Unterschrieben":"⏳ Vertrag offen"?></button></form></td><td><form method="post"><input type="hidden" name="grp" value="<?=$gk?>"><input type="hidden" name="id" value="<?=$i["id"]?>"><button name="toggle_contract" style="padding:3px 8px;font-size:.78rem;background:<?=(($i["contract"]??"Offen")==="Unterschrieben")?"#16a34a":"#d97706"?>"><?=(($i["contract"]??"Offen")==="Unterschrieben")?"✓ Unterschrieben":"⏳ Vertrag offen"?></button></form></td><td>Ab: <?=htmlspecialchars($i["date"])?><?php if(!empty($i["due_date"])): ?><br><small>Bis: <strong><?=date("d.m.Y",strtotime($i["due_date"]))?></strong></small><?php if($ov): ?> <span class="badge dmg">⚠️ Überfällig</span><?php endif; ?><?php endif; ?></td><td><form method="post"><input type="hidden" name="grp" value="<?=$gk?>"><input type="hidden" name="id" value="<?=$i["id"]?>"><input type="hidden" name="upd_ipad_status" value="1"><select name="status" onchange="this.form.submit()"><option <?=$i["status"]==="Ausgeliehen (OK)"?"selected":""?>>Ausgeliehen (OK)</option><option <?=$i["status"]==="Defekt / Reparatur"?"selected":""?>>Defekt / Reparatur</option><option <?=$i["status"]==="Zurückgegeben"?"selected":""?>>Zurückgegeben</option></select></form></td><td><form method="post"><input type="hidden" name="grp" value="<?=$gk?>"><input type="hidden" name="id" value="<?=$i["id"]?>"><button name="del_ipad" class="del">X</button></form></td></tr>
<?php endforeach; ?></table><?php endforeach; ?></div>
<div class="card"><?php endif; if($canBook): ?><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px"><h2>3. Schulbuchausleihe (<?=count($d["books"])?>)</h2><div style="display:flex;gap:8px"><select id="bookCsvMode" class="no-print" style="padding:7px 10px;border-radius:8px;border:1px solid #cbd5e1;font-size:.86rem"><option value="all">Alle Bücher</option><option value="overdue">Nur Überfällige ⚠️</option><option value="open">Nur Ausgeliehen</option></select><a href="?export_books=1" onclick="this.href='?export_books=1&mode='+document.getElementById('bookCsvMode').value" class="no-print" style="background:#16a34a;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none;font-size:.88rem;font-weight:600">📊 Bücher-Liste (CSV)</a><button type="button" onclick="window.print()" class="sec no-print" style="padding:8px 12px;font-size:.88rem">🖨️ Drucken</button></div></div>
<form method="post" class="row"><input type="text" name="b_name" placeholder="Name *" required style="flex:1;min-width:150px"><input type="text" name="b_klasse" placeholder="Klasse" style="width:100px"><input type="text" name="b_list" placeholder="Ausgeliehene Bücher *" required style="flex:2;min-width:180px"><label style="font-size:.82rem">Bis: <input type="date" name="b_due" style="padding:7px"></label><button type="submit" name="add_book">Eintragen</button></form>
<table><tr><th>Name</th><th>Klasse</th><th>Bücher</th><th>Ausgabe / Rückgabe</th><th>Status</th><th>Aktion</th></tr>
<?php foreach($d["books"] as $b): $bo=isOverdue($b["due_date"]??"",$b["status"]); ?>
<tr class="<?=$bo?"over":""?>"><td><strong><?=htmlspecialchars($b["name"])?></strong></td><td><?=htmlspecialchars($b["klasse"])?></td><td><?=htmlspecialchars($b["books"])?></td><td>Ab: <?=htmlspecialchars($b["date"])?><?php if(!empty($b["due_date"])): ?><br><small>Bis: <strong><?=date("d.m.Y",strtotime($b["due_date"]))?></strong></small><?php if($bo): ?> <span class="badge dmg">⚠️ Überfällig</span><?php endif; ?><?php endif; ?></td><td><span class="badge <?=$b["status"]==="Zurückgegeben"?"ok":"loan"?>"><?=$b["status"]?></span></td><td><form method="post" style="display:inline"><input type="hidden" name="id" value="<?=$b["id"]?>"><button name="toggle_book" class="sec">Status</button></form> <form method="post" style="display:inline"><input type="hidden" name="id" value="<?=$b["id"]?>"><button name="del_book" class="del">X</button></form></td></tr>
<?php endforeach; ?></table></div><div class="card"><h2>4. Leihverträge &amp; Nutzungsbedingungen (PDF) aktualisieren</h2>
<p style="color:#475569;font-size:.92rem;margin-top:-10px;margin-bottom:14px;">Hier können Sie die aktuellen PDF-Dokumente hochladen, die auf der öffentlichen Ausleih-Seite angezeigt werden.</p>
<form method="post" enctype="multipart/form-data" class="row">
<select name="pdf_type" required>
<?php if($canIpad): ?>
<option value="schueler_ipad">Schüler-iPad Leihvertrag (PDF)</option>
<option value="lehrkraft_ipad">Lehrkräfte-iPad Leihvertrag (PDF)</option>
<?php endif; ?>
<?php if($canBook): ?>
<option value="schulbuch">Bedingungen Schulbuchausleihe (PDF)</option>
<?php endif; ?>
</select>
<input type="file" name="pdf_file" accept="application/pdf,.pdf" required style="flex:1;min-width:220px;background:#f8fafc;">
<button type="submit" name="upload_pdf">PDF hochladen &amp; ersetzen</button>
</form>
<div style="margin-top:12px;display:flex;gap:12px;flex-wrap:wrap;font-size:.88rem;">
<?php if($canIpad): ?>
<a href="../downloads/Leihvertrag_Schueler_iPad.pdf" target="_blank" style="color:#1565c0;text-decoration:none;font-weight:600;">&#128196; Aktuell: Schüler-iPad</a>
<a href="../downloads/Leihvertrag_Lehrkraefte_iPad.pdf" target="_blank" style="color:#1565c0;text-decoration:none;font-weight:600;">&#128196; Aktuell: Lehrkräfte-iPad</a>
<?php endif; ?>
<?php if($canBook): ?>
<a href="../downloads/Bedingungen_Schulbuchausleihe.pdf" target="_blank" style="color:#1565c0;text-decoration:none;font-weight:600;">&#128196; Aktuell: Schulbücher</a>
<?php endif; ?>
</div></div></div>
<?php endif; ?><script>function filterIpads(){const q=document.getElementById("ipadSearch").value.toLowerCase();document.querySelectorAll(".ipadTable tr:not(:first-child)").forEach(tr=>{tr.style.display=tr.textContent.toLowerCase().includes(q)?"":"none";});}</script></body></html>
