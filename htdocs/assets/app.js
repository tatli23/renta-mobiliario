// confirmaciones antes de eliminar/cancelar
document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

// búsqueda en vivo del catálogo (con mensaje si no hay resultados)
const b = document.getElementById('buscar');
if (b) b.addEventListener('input', () => {
    const t = b.value.toLowerCase().trim();
    let visibles = 0;
    document.querySelectorAll('[data-t]').forEach(c => {
        const ok = c.dataset.t.includes(t);
        c.style.display = ok ? '' : 'none';
        if (ok) visibles++;
    });
    const vacio = document.getElementById('sin-resultados');
    if (vacio) vacio.hidden = visibles > 0;
});

// solicitud: limita la cantidad a la disponibilidad, suma los artículos y calcula el subtotal
const tot = document.getElementById('total');
if (tot) {
    const sub = document.getElementById('subtotal');
    const u = () => {
        let n = 0, dinero = 0;
        document.querySelectorAll('input.qty').forEach(i => {
            if (+i.value > +i.max) i.value = i.max;
            if (+i.value < 0) i.value = 0;
            const c = parseInt(i.value) || 0;
            n += c;
            dinero += c * (parseFloat(i.dataset.precio) || 0);
        });
        tot.textContent = n;
        // resalta los productos elegidos y activa el botón solo si hay algo elegido
        document.querySelectorAll('input.qty').forEach(i => i.closest('tr').classList.toggle('sel', (parseInt(i.value) || 0) > 0));
        const enviar = document.getElementById('enviar');
        if (enviar) enviar.disabled = n === 0;
        if (sub) sub.textContent = '$' + dinero.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    document.querySelectorAll('input.qty').forEach(i => i.addEventListener('input', u));
    u();
}

// mostrar/ocultar contraseñas
document.querySelectorAll('[data-toggle-pw]').forEach(c => c.addEventListener('change', () => {
    c.dataset.togglePw.split(',').forEach(id => {
        const campo = document.getElementById(id);
        if (campo) campo.type = c.checked ? 'text' : 'password';
    });
}));

// medidor de seguridad de la contraseña y comprobación de coincidencia
const pw = document.querySelector('input[data-meter]');
if (pw) {
    const medidor = document.getElementById(pw.dataset.meter);
    const pw2 = document.getElementById('pw2');
    const msg = document.getElementById('pw-match');

    const nivel = v => {
        let n = 0;
        if (v.length >= 8) n++;
        if (/[a-z]/i.test(v) && /\d/.test(v)) n++;
        if (v.length >= 12) n++;
        if (/[^A-Za-z0-9]/.test(v) && /[A-Z]/.test(v)) n++;
        return v ? Math.max(n, 1) : 0;
    };
    const coincide = () => {
        if (!pw2 || !msg) return;
        if (!pw2.value) { msg.textContent = ''; msg.className = 'hint'; return; }
        const ok = pw.value === pw2.value;
        msg.textContent = ok ? 'Las contraseñas coinciden.' : 'Las contraseñas no coinciden.';
        msg.className = 'hint ' + (ok ? 'ok-text' : 'bad-text');
    };

    pw.addEventListener('input', () => {
        const n = nivel(pw.value);
        medidor.dataset.level = n;
        medidor.firstElementChild.style.width = (n * 25) + '%';
        coincide();
    });
    if (pw2) pw2.addEventListener('input', coincide);
}
