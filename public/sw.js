
const CACHE_NAME = 'controlprofesores-v2';

const ARCHIVOS_BASE = [
    '/offline.html',
    '/icons/utp.png'
];

// INSTALAR SERVICE WORKER
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async cache => {

            // Eliminar direcciones duplicadas
            const archivosUnicos = [...new Set(ARCHIVOS_BASE)];

            await cache.addAll(archivosUnicos);
        })
    );

    self.skipWaiting();
});

// ACTIVAR SERVICE WORKER
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(key => key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            )
        )
    );

    self.clients.claim();
});

// GESTIONAR SOLICITUDES
self.addEventListener('fetch', event => {

    const request = event.request;

    if (request.method !== 'GET') return;

    if (request.mode === 'navigate') {

        event.respondWith(
            fetch(request).catch(async () => {

                return await caches.match('/offline.html');

            })
        );

    }
});
