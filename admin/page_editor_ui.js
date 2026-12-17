document.addEventListener('DOMContentLoaded', function() {
var box = document.querySelector('button[name="add_news"]').closest('.card').parentNode;
var hdr=document.body.innerText; if(!box || (!hdr.includes("Rolle: ADMIN") && !hdr.includes("Rolle: EDITOR"))) return;
var card = document.createElement('div');
card.className = 'card';
card.style.marginTop = '18px';
card.innerHTML = '<h3>Unterseiten &amp; PDFs bearbeiten</h3><label>Seite auswählen</label><select id="pe-select" style="width:100%;padding:8px;margin-bottom:10px;"></select><div id="pe-msg" style="color:#16a34a;font-weight:600;margin-bottom:8px;"></div><form id="pe-form" enctype="multipart/form-data"><div id="pe-pdfs" style="margin-bottom:10px;"></div><div id="pe-fields" style="max-height:280px;overflow-y:auto;border:1px solid #e2e8f0;padding:10px;border-radius:6px;margin-bottom:10px;"></div><button type="submit" class="btn">Änderungen auf Seite speichern</button></form>';
var fCard=box.querySelector('.card'); if(fCard) fCard.parentNode.insertBefore(card, fCard.nextSibling); else box.appendChild(card);
var sel = document.getElementById('pe-select'), fields = document.getElementById('pe-fields'), pdfBox = document.getElementById('pe-pdfs'), msgBox = document.getElementById('pe-msg');
function loadPage(pg) {
fetch('page_editor.php?page=' + encodeURIComponent(pg || '')).then(r => r.json()).then(d => {
if (!sel.options.length) Object.keys(d.pages).forEach(k => { var o = document.createElement('option'); o.value = k; o.textContent = d.pages[k]; sel.appendChild(o); });
sel.value = d.current;
pdfBox.innerHTML = d.pdfs && d.pdfs.length ? '<label>PDF ersetzen (optional)</label><select name="old_pdf" style="width:100%;padding:6px;margin-bottom:6px;">' + d.pdfs.map(p => '<option value="' + p + '">' + p + '</option>').join('') + '</select><input type="file" name="new_pdf" accept=".pdf" style="font-size:12px;">' : '';
fields.innerHTML = '';
d.items.forEach((it, idx) => { var w = document.createElement('div'); w.style.marginBottom = '8px'; w.innerHTML = '<small style="color:#64748b;font-weight:600;">' + it.tag + '</small><textarea name="texts[' + idx + ']" rows="' + (it.text.length > 90 ? 3 : 1) + '" style="width:100%;font-size:13px;padding:5px;"></textarea>'; w.querySelector('textarea').value = it.text; fields.appendChild(w); });
});
}
sel.onchange = function() { loadPage(sel.value); msgBox.textContent = ''; };
document.getElementById('pe-form').onsubmit = function(e) {
e.preventDefault();
var fd = new FormData(this); fd.append('page', sel.value); fd.append('save_page', '1');
fetch('page_editor.php', { method: 'POST', body: fd }).then(r => r.json()).then(res => { if (res.ok) { msgBox.textContent = res.msg; loadPage(sel.value); } });
};
loadPage('praktikum.html');
});
