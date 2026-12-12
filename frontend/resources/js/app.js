/*
 * Papiers · comportamiento de la interfaz.
 * Sin dependencias: menú lateral (contraer / cajón móvil), menú de usuario,
 * saludo y fecha según la hora del navegador, y estados de carga.
 */

const root = document.documentElement;
const CLAVE_MENU = 'papiers.sidebar';
const esMovil = () => window.matchMedia('(max-width: 860px)').matches;

const guardar = (valor) => {
    try { localStorage.setItem(CLAVE_MENU, valor); } catch (e) { /* almacenamiento no disponible */ }
};

/* ---------- Menú lateral ---------- */
const botonMenu = document.querySelector('[data-sb-toggle]');

function sincronizarMenu() {
    if (!botonMenu) return;
    const expandido = esMovil()
        ? root.hasAttribute('data-sb-open')
        : root.dataset.sb !== 'collapsed';
    botonMenu.setAttribute('aria-expanded', String(expandido));
}

function cerrarCajon() {
    root.removeAttribute('data-sb-open');
    sincronizarMenu();
}

botonMenu?.addEventListener('click', () => {
    if (esMovil()) {
        root.toggleAttribute('data-sb-open');
    } else if (root.dataset.sb === 'collapsed') {
        delete root.dataset.sb;
        guardar('expanded');
    } else {
        root.dataset.sb = 'collapsed';
        guardar('collapsed');
    }
    sincronizarMenu();
});

document.querySelector('.sb-scrim')?.addEventListener('click', cerrarCajon);
window.addEventListener('resize', () => { if (!esMovil()) cerrarCajon(); else sincronizarMenu(); });
sincronizarMenu();

/* ---------- Menú de usuario ---------- */
const menuUsuario = document.querySelector('.usermenu');

document.addEventListener('click', (e) => {
    if (menuUsuario?.open && !menuUsuario.contains(e.target)) menuUsuario.open = false;
});

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (menuUsuario?.open) { menuUsuario.open = false; menuUsuario.querySelector('summary')?.focus(); }
    cerrarCajon();
});

/* ---------- Saludo y fecha (hora local del navegador) ---------- */
const ahora = new Date();
const hora = ahora.getHours();
const saludo = hora < 12 ? 'Buenos días' : hora < 19 ? 'Buenas tardes' : 'Buenas noches';

document.querySelectorAll('[data-saludo]').forEach((el) => {
    const nombre = el.dataset.nombre;
    el.textContent = nombre ? `${saludo}, ${nombre}` : saludo;
});

const fecha = new Intl.DateTimeFormat('es-CO', {
    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
}).format(ahora);

document.querySelectorAll('[data-fecha]').forEach((el) => {
    el.textContent = fecha.charAt(0).toUpperCase() + fecha.slice(1);
});

/* ---------- Confirmación de acciones destructivas ---------- */
// Se registra antes que el manejador de "carga" para que, al cancelar, no quede el botón en espera.
const dialogo = document.getElementById('dlg-confirmar');

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!dialogo || !form.dataset.confirm || form.dataset.confirmado) return;

    e.preventDefault();
    document.getElementById('dlg-titulo').textContent = form.dataset.confirmTitulo || '¿Confirmar acción?';
    document.getElementById('dlg-texto').textContent = form.dataset.confirm;
    document.getElementById('dlg-ok').textContent = form.dataset.confirmBoton || 'Confirmar';

    dialogo.addEventListener('close', () => {
        if (dialogo.returnValue === 'ok') {
            form.dataset.confirmado = '1';
            form.requestSubmit();
        }
    }, { once: true });
    dialogo.returnValue = '';
    dialogo.showModal();
});

/* ---------- Mensajes de éxito: se ocultan solos ---------- */
document.querySelectorAll('[data-flash]').forEach((el) => {
    setTimeout(() => {
        el.classList.add('is-hiding');
        setTimeout(() => el.remove(), 450);
    }, 6000);
});

/* ---------- Estados de carga ---------- */
const progreso = document.getElementById('topprogress');

const iniciarCarga = () => progreso?.classList.add('is-active');
const terminarCarga = () => {
    progreso?.classList.remove('is-active');
    document.querySelectorAll('.is-loading').forEach((el) => el.classList.remove('is-loading'));
    document.body.removeAttribute('aria-busy');
};

document.addEventListener('click', (e) => {
    const enlace = e.target.closest('a[href]');
    if (!enlace || e.defaultPrevented || e.button !== 0) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (enlace.target === '_blank' || enlace.hasAttribute('download')) return;
    const url = new URL(enlace.href, location.href);
    if (url.origin !== location.origin || url.hash) return;
    iniciarCarga();
});

document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    iniciarCarga();
    document.body.setAttribute('aria-busy', 'true');
    e.target.querySelector('button[type="submit"], button:not([type])')?.classList.add('is-loading');
});

// Al volver con el botón "atrás" el navegador restaura la página tal cual estaba.
window.addEventListener('pageshow', terminarCarga);
