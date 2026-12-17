document.addEventListener('DOMContentLoaded', function() {
var addBtn = document.querySelector('button[name="add_news"]');
if (!addBtn) return;
var form = addBtn.closest('form'); form.enctype='multipart/form-data';
var origInp = document.createElement('input');
origInp.type = 'hidden'; origInp.name = 'orig_title';
form.appendChild(origInp);

var cancelBtn = document.createElement('button');
cancelBtn.type = 'button'; cancelBtn.textContent = 'Abbrechen';
cancelBtn.style.cssText = 'display:none;margin-left:8px;background:#64748b;color:#fff;border:none;border-radius:6px;padding:8px 14px;cursor:pointer;';
addBtn.parentNode.appendChild(cancelBtn);

cancelBtn.onclick = function() {
form.reset(); form.action = ''; origInp.value = '';
addBtn.textContent = 'Veröffentlichen';
cancelBtn.style.display = 'none';
};

document.querySelectorAll('button[name="arch_news"]').forEach(function(archBtn) {
var row = archBtn.closest('.row');
if (!row) return;
var titleSpan = row.querySelector('span');
if (!titleSpan) return;
var title = titleSpan.textContent.trim();

var editBtn = document.createElement('button');
editBtn.type = 'button'; editBtn.textContent = 'Bearbeiten';
editBtn.style.cssText = 'background:#0284c7;color:#fff;border:none;border-radius:4px;padding:4px 8px;font-size:12px;margin-right:4px;cursor:pointer;';
archBtn.parentNode.insertBefore(editBtn, archBtn);

editBtn.onclick = function() {
fetch('../index.html?t=' + Date.now()).then(function(r){ return r.text(); }).then(function(h) {
var doc = new DOMParser().parseFromString(h, 'text/html');
doc.querySelectorAll('.news-card').forEach(function(c) {
var h3 = c.querySelector('h3');
if (h3 && h3.textContent.trim() === title) {
form.querySelector('[name="news_date"]').value = c.querySelector('.news-date').textContent.trim();
form.querySelector('[name="news_title"]').value = title;
form.querySelector('[name="news_text"]').value = c.querySelector('p').textContent.trim(); var lk=c.querySelector('.news-link'); if(lk&&lk.getAttribute('data-cat')) form.querySelector('[name="news_cat"]').value = lk.getAttribute('data-cat');
origInp.value = title;
form.action = 'edit_news.php';
addBtn.textContent = 'Änderungen speichern';
cancelBtn.style.display = 'inline-block';
form.scrollIntoView({ behavior: 'smooth' });
}
});
});
};
});
});
