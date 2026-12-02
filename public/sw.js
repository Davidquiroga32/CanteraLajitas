/*
 * Service worker de Cantera Lajitas.
 *
 * A propósito NO guarda páginas ni datos para usar sin internet: las remisiones
 * dependen del inventario, la numeración y la cartera en tiempo real. Solo muestra
 * una página clara de "No hay conexión" cuando una página no se puede cargar.
 */
const CACHE = 'cantera-sin-conexion-v1';
const PAGINA_SIN_CONEXION = '/sin-conexion.html';

self.addEventListener('install', (evento) => {
    evento.waitUntil(
        caches.open(CACHE)
            .then((cache) => cache.addAll([PAGINA_SIN_CONEXION, '/images/app/icono-192.png']))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((claves) => Promise.all(claves.filter((clave) => clave !== CACHE).map((clave) => caches.delete(clave))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (evento) => {
    if (evento.request.mode !== 'navigate') {
        return;
    }

    evento.respondWith(
        fetch(evento.request).catch(() => caches.match(PAGINA_SIN_CONEXION)),
    );
});
