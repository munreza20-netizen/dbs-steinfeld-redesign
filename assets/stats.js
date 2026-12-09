setTimeout(function() {
document.querySelectorAll('.stat-number').forEach(function(el) {
var t = parseInt(el.getAttribute('data-target'), 10) || 0;
var c = 0;
var s = Math.max(1, Math.ceil(t / 45));
var iv = setInterval(function() {
c += s;
if (c >= t) {
el.textContent = t;
clearInterval(iv);
} else {
el.textContent = c;
}
}, 25);
});
}, 300);
