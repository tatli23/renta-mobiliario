// confirmaciones antes de eliminar/cancelar
document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
// búsqueda en vivo del catálogo
const b = document.getElementById('buscar');
if (b) b.addEventListener('input', () => { const t = b.value.toLowerCase(); document.querySelectorAll('[data-t]').forEach(c => c.style.display = c.dataset.t.includes(t) ? '' : 'none'); });
// solicitud: limita la cantidad a la disponibilidad y suma los artículos
const tot = document.getElementById('total');
if (tot) { const u = () => { let n = 0; document.querySelectorAll('input.qty').forEach(i => { if (+i.value > +i.max) i.value = i.max; n += parseInt(i.value) || 0; }); tot.textContent = n; };
  document.querySelectorAll('input.qty').forEach(i => i.addEventListener('input', u)); }