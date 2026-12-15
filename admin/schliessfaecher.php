<?php
session_start();
$r=$_SESSION["dbs_role"]??"admin";if(empty($_SESSION["dbs_logged_in"])||!in_array($r,["admin","schliessfaecher"])){header("Location: index.php");exit;}
$f = __DIR__ . "/../data/schliessfaecher.json";
if (!is_dir(dirname($f))) mkdir(dirname($f), 0775, true);
if (!file_exists($f)) file_put_contents($f, json_encode(["capacity"=>300,"lockers"=>[],"requests"=>[]], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$d = json_decode(file_get_contents($f), true);
$d["capacity"] = $d["capacity"] ?? 300;
$d["lockers"] = $d["lockers"] ?? [];
$d["requests"] = $d["requests"] ?? [];
$msg = ""; $err = ""; if($_SERVER["REQUEST_METHOD"]==="POST"&&isset($_POST["upload_lpdf"])){ if(!isset($_FILES["lpdf"])||$_FILES["lpdf"]["error"]!==0){$err="Ungültige Datei.";}elseif($_FILES["lpdf"]["size"]>10485760){$err="Max 10MB.";}else{$t=$_FILES["lpdf"]["tmp_name"];if(strtolower(pathinfo($_FILES["lpdf"]["name"],PATHINFO_EXTENSION))!=="pdf"||file_get_contents($t,false,null,0,5)!=="%PDF-"){$err="Nur PDF erlaubt.";}else{move_uploaded_file($t,__DIR__."/../downloads/Schliessfach_Nutzungsordnung.pdf");$msg="Schließfachordnung aktualisiert.";}}}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_locker_pdf"])) {
if (!isset($_FILES["locker_pdf"]) || $_FILES["locker_pdf"]["error"] !== UPLOAD_ERR_OK) {
$err = "Bitte wählen Sie eine gültige PDF-Datei aus.";
} elseif ($_FILES["locker_pdf"]["size"] > 10 * 1024 * 1024) {
$err = "Die PDF-Datei darf maximal 10 MB groß sein.";
} else {
$tmp = $_FILES["locker_pdf"]["tmp_name"];
$ext = strtolower(pathinfo($_FILES["locker_pdf"]["name"], PATHINFO_EXTENSION));
$header = file_get_contents($tmp, false, null, 0, 5);
if ($ext !== "pdf" || $header !== "%PDF-") {
$err = "Nur echte PDF-Dateien (.pdf) sind erlaubt.";
} else {
$dlDir = __DIR__ . "/../downloads";
if (!is_dir($dlDir)) mkdir($dlDir, 0775, true);
if (move_uploaded_file($tmp, $dlDir . "/Schliessfach_Nutzungsordnung.pdf")) {
$msg = "Schließfachordnung (PDF) erfolgreich aktualisiert.";
} else {
$err = "Fehler beim Speichern der Datei auf dem Server.";
}
}
}
} if(isset($_GET["export_csv"])){$m=$_GET["mode"]??"used";header("Content-Type: text/csv; charset=utf-8");header("Content-Disposition: attachment; filename=Schliessfaecher_".$m."_".date("Y-m-d").".csv");if($m==="free"){echo "\xEF\xBB\xBFFreie Fach-Nr;Status\n";for($i=1;$i<=$d["capacity"];$i++){if(!isset($d["lockers"][(string)$i]))echo "$i;Frei\n";}exit;}header("Content-Type: text/csv; charset=utf-8");header("Content-Disposition: attachment; filename=Schliessfaecher_".date("Y-m-d").".csv");echo "\xEF\xBB\xBFFach-Nr;Name;Klasse;PIN;Letzte Aenderung\n";foreach($d["lockers"] as $l){echo "{$l['nr']};{$l['name']};{$l['klasse']};{$l['pin']};{$l['updated']}\n";}exit;}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
if (isset($_POST["update_capacity"])) {
$nc = (int)$_POST["capacity"];
if ($nc >= count($d["lockers"]) && $nc >= 1) {
$d["capacity"] = $nc;
file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$msg = "Kapazität auf $nc aktualisiert.";
} else { $err = "Kapazität darf nicht kleiner als belegte Fächer (" . count($d["lockers"]) . ") sein."; }
}
if (isset($_POST["del_locker"])) { unset($d["lockers"][(string)$_POST["del_locker"]]); file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Fach freigegeben."; }
if (isset($_POST["del_req"])) { $d["requests"] = array_values(array_filter($d["requests"], fn($r) => $r["id"] !== $_POST["del_req"])); file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); $msg = "Anfrage erledigt."; }
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_locker"])) {
$nr = (int)$_POST["nr"]; $name = trim($_POST["name"]); $klasse = trim($_POST["klasse"]); $pin = trim($_POST["pin"]);
$isEdit = ($_POST["edit_mode"] ?? "0") === "1"; $cap = (int)$d["capacity"];
if ($nr < 1 || $nr > $cap) { $err = "Bitte gültige Fach-Nummer (1-$cap) eingeben."; }
elseif (!$isEdit && isset($d["lockers"][(string)$nr])) {
$ex = $d["lockers"][(string)$nr];
$err = "Doppelbelegung! Fach #$nr ist belegt von: " . $ex["name"] . " (Klasse: " . ($ex["klasse"] ?: "-") . ", seit: " . ($ex["updated"] ?? "-") . ").";
} elseif ($name !== "" && $pin !== "") {
$d["lockers"][(string)$nr] = ["nr"=>$nr,"name"=>$name,"klasse"=>$klasse,"pin"=>$pin,"updated"=>date("d.m.Y H:i")];
ksort($d["lockers"], SORT_NUMERIC);
if (!empty($_POST["req_id"])) $d["requests"] = array_values(array_filter($d["requests"], fn($r) => $r["id"] !== $_POST["req_id"]));
file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$msg = "Schließfach Nr. $nr erfolgreich gespeichert (PIN: $pin).";
}
}
$cap = (int)$d["capacity"]; $usedCount = count($d["lockers"]); $freeCount = max(0, $cap - $usedCount); $nextFree = "";
for ($i = 1; $i <= $cap; $i++) { if (!isset($d["lockers"][(string)$i])) { $nextFree = $i; break; } }
?>
<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8"><title>Schließfächer</title>
<style>body{font-family:system-ui,sans-serif;background:#f1f5f9;margin:0;padding:24px;color:#0f172a}.wrap{max-width:1150px;margin:0 auto}.card{background:#fff;border-radius:12px;padding:22px;box-shadow:0 4px 14px rgba(0,0,0,.06);margin-bottom:22px}h1,h2{margin-top:0;color:#1565c0}.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}input{padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:.95rem}button{background:#1565c0;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-weight:600;cursor:pointer}button.sec{background:#475569}button.del{background:#dc2626}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{padding:10px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:.92rem}.badge{padding:3px 9px;border-radius:12px;font-size:.8rem;font-weight:700}.new{background:#dcfce7;color:#166534}.pin{background:#fef3c7;color:#92400e}.pill{padding:6px 14px;border-radius:20px;font-size:.9rem;font-weight:700}@media print{button,form,input,.no-print{display:none!important}body{background:#fff;padding:0}.card{box-shadow:none;border:1px solid #ccc}}</style></head>
<body><div class="wrap">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:12px">
<div><h1 style="margin-bottom:6px">🔐 Schließfach- &amp; PIN-Verwaltung</h1>
<div style="display:flex;gap:8px;flex-wrap:wrap">
<span class="pill" style="background:#e0f2fe;color:#0369a1">Gesamt: <?=$cap?></span>
<span class="pill" style="background:#fee2e2;color:#b91c1c">Belegt: <?=$usedCount?></span>
<span class="pill" style="background:#dcfce7;color:#15803d">Frei: <?=$freeCount?><?=$nextFree?" (Nächstes frei: #$nextFree)":""?></span>
</div>
</div>
<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
<form method="post" style="display:flex;gap:6px;align-items:center;background:#fff;padding:6px 10px;border-radius:8px;border:1px solid #cbd5e1">
<span style="font-size:.85rem;font-weight:600">Kapazität:</span>
<input type="number" name="capacity" value="<?=$cap?>" min="1" max="2000" style="width:80px;padding:5px 8px">
<button type="submit" name="update_capacity" class="sec" style="padding:6px 10px;font-size:.85rem">Anpassen</button>
</form>
<a href="<?=($r==="admin")?"./index.php":"./index.php?logout=1"?>" style="text-decoration:none;background:#0f172a;color:#fff;padding:10px 16px;border-radius:8px;font-weight:600"><?=($r==="admin")?"&larr; Admin-Panel":"Abmelden"?></a>
</div>
</div>
<?php if($msg): ?><div style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600"><?=htmlspecialchars($msg)?></div><?php endif; ?>
<?php if($err): ?><div style="background:#fee2e2;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600">⚠️ <?=htmlspecialchars($err)?></div><?php endif; ?>
<div class="card"><h2>1. Offene Schüler-Anfragen (<?=count($d["requests"])?>)</h2>
<?php if(empty($d["requests"])): ?><p style="color:#64748b">Aktuell keine offenen Anfragen.</p><?php else: ?>
<table><tr><th>Typ</th><th>Name</th><th>Klasse</th><th>Fach-Nr.</th><th>Datum</th><th>Aktion</th></tr>
<?php foreach($d["requests"] as $r): ?>
<tr><td><span class="badge <?=$r["type"]==="pin"?"pin":"new"?>"><?=$r["type"]==="pin"?"PIN vergessen":"Neues Fach"?></span></td>
<td><strong><?=htmlspecialchars($r["name"])?></strong></td><td><?=htmlspecialchars($r["klasse"])?></td><td><?=htmlspecialchars($r["locker"])?></td><td><?=htmlspecialchars($r["date"])?></td>
<td><button type="button" onclick="fillForm('<?=htmlspecialchars($r["locker"]!=="-"?$r["locker"]:$nextFree,ENT_QUOTES)?>','<?=htmlspecialchars($r["name"],ENT_QUOTES)?>','<?=htmlspecialchars($r["klasse"],ENT_QUOTES)?>','<?=$r["id"]?>',<?=$r["type"]==="pin"?"1":"0"?>)">Übernehmen</button>
<form method="post" style="display:inline"><input type="hidden" name="del_req" value="<?=$r["id"]?>"><button class="del">Löschen</button></form></td></tr>
<?php endforeach; ?></table><?php endif; ?></div>

<div class="card"><div style="display:flex;justify-content:space-between;align-items:center"><h2 id="formTitle">2. Neues Schließfach zuweisen (Noch <?=$freeCount?> frei)</h2><button type="button" id="cancelEditBtn" class="sec" style="display:none;padding:6px 12px" onclick="resetForm()">Abbrechen</button></div>
<form method="post" class="row" id="assignForm">
<input type="hidden" name="req_id" id="fReqId"><input type="hidden" name="edit_mode" id="fEditMode" value="0">
<input type="number" name="nr" id="fNr" min="1" max="<?=$cap?>" value="<?=$nextFree?>" placeholder="Fach-Nr. *" required style="width:160px">
<input type="text" name="name" id="fName" placeholder="Vor- und Nachname *" required style="flex:1;min-width:180px">
<input type="text" name="klasse" id="fKlasse" placeholder="Klasse (z.B. 7a)" style="width:130px">
<input type="text" name="pin" id="fPin" maxlength="6" placeholder="4-stelliger Code *" required style="width:160px">
<button type="button" class="sec" onclick="document.getElementById('fPin').value=Math.floor(1000+Math.random()*9000)">🎲 Zufalls-PIN</button>
<button type="submit" name="save_locker">Speichern</button>
</form></div>

<div class="card"><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
<h2>3. Belegte Schließfächer (<?=$usedCount?> / <?=$cap?>)</h2>
<div style="display:flex;gap:8px;flex-wrap:wrap"><select id="csvMode" class="no-print" style="padding:7px 10px;border-radius:8px;border:1px solid #cbd5e1;font-size:.88rem"><option value="used">Alle belegten Fächer</option><option value="free">Nur freie Fächer</option></select><a href="?export_csv=1" onclick="this.href='?export_csv=1<a href="?export_csv=1"mode='+document.getElementById('csvMode').value" class="no-print" style="background:#16a34a;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none;font-size:.88rem;font-weight:600">📊 Excel / CSV</a><button type="button" onclick="window.print()" class="sec no-print" style="padding:8px 12px;font-size:.88rem">🖨️ Drucken / PDF</button><input type="text" id="searchBox" onkeyup="filterTable()" placeholder="Suchen..." style="width:220px"></div>
</div>
<table id="lockersTable"><tr><th>Fach-Nr.</th><th>Schüler/in</th><th>Klasse</th><th>Aktueller PIN</th><th>Letzte Änderung</th><th>Aktionen</th></tr>
<?php foreach($d["lockers"] as $l): ?>
<tr><td><strong>#<?=$l["nr"]?></strong></td><td><?=htmlspecialchars($l["name"])?></td><td><?=htmlspecialchars($l["klasse"])?></td>
<td><code style="background:#eff6ff;color:#1d4ed8;padding:4px 10px;border-radius:6px;font-size:1rem;font-weight:700"><?=htmlspecialchars($l["pin"])?></code></td>
<td><?=htmlspecialchars($l["updated"])?></td>
<td><button type="button" class="sec" onclick="fillForm('<?=$l["nr"]?>','<?=htmlspecialchars($l["name"],ENT_QUOTES)?>','<?=htmlspecialchars($l["klasse"],ENT_QUOTES)?>','',1)">PIN ändern</button>
<form method="post" style="display:inline" onsubmit="return confirm('Fach #<?=$l["nr"]?> wirklich freigeben?')"><input type="hidden" name="del_locker" value="<?=$l["nr"]?>"><button class="del">Freigeben</button></form></td></tr>
<?php endforeach; ?></table></div><div class="card"><h2>4. Schließfachordnung &amp; Anleitung (PDF) aktualisieren</h2>
<p style="color:#475569;font-size:.92rem;margin-top:-10px;margin-bottom:14px;">Laden Sie hier die aktuelle Schließfachordnung bzw. Bedienungsanleitung als PDF hoch.</p>
<form method="post" enctype="multipart/form-data" class="row">
<input type="file" name="locker_pdf" accept="application/pdf,.pdf" required style="flex:1;min-width:240px;background:#f8fafc;">
<button type="submit" name="upload_locker_pdf">PDF hochladen &amp; ersetzen</button>
<a href="../downloads/Schliessfach_Nutzungsordnung.pdf" target="_blank" style="color:#1565c0;text-decoration:none;font-weight:600;font-size:.9rem;margin-left:8px;">&#128196; Aktuelle PDF ansehen</a>
</form></div><div class="card"><h2>4. Schließfachordnung (PDF) aktualisieren</h2><form method="post" enctype="multipart/form-data" class="row"><input type="file" name="lpdf" accept=".pdf" required style="flex:1;"><button type="submit" name="upload_lpdf">PDF hochladen</button><a href="../downloads/Schliessfach_Nutzungsordnung.pdf" target="_blank" style="margin-left:8px;color:#1565c0;font-weight:600;">Aktuelle PDF</a></form></div></div>
<script>
function fillForm(nr,name,klasse,reqId,isEdit){document.getElementById("fNr").value=nr;document.getElementById("fName").value=name;document.getElementById("fKlasse").value=klasse;document.getElementById("fReqId").value=reqId;document.getElementById("fEditMode").value=isEdit?"1":"0";document.getElementById("fNr").readOnly=isEdit?true:false;document.getElementById("formTitle").textContent=isEdit?("2. PIN / Daten für Fach #"+nr+" bearbeiten"):"2. Neues Schließfach zuweisen";document.getElementById("cancelEditBtn").style.display=isEdit?"inline-block":"none";document.getElementById("fPin").value=Math.floor(1000+Math.random()*9000);document.getElementById("fNr").focus();}
function resetForm(){document.getElementById("assignForm").reset();document.getElementById("fEditMode").value="0";document.getElementById("fNr").readOnly=false;document.getElementById("fNr").value="<?=$nextFree?>";document.getElementById("formTitle").textContent="2. Neues Schließfach zuweisen (Noch <?=$freeCount?> frei)";document.getElementById("cancelEditBtn").style.display="none";}
function filterTable(){const q=document.getElementById("searchBox").value.toLowerCase();document.querySelectorAll("#lockersTable tr:not(:first-child)").forEach(tr=>{tr.style.display=tr.textContent.toLowerCase().includes(q)?"":"none";});}
</script></body></html>
