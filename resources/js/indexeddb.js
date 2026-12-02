
const usuarioId = document.querySelector('meta[name="app-user-id"]')?.content;

if (usuarioId && 'indexedDB' in window) {
    const nombreBD = `ControlProfesoresDB_${usuarioId}`;
    const versionBD = 1;

    const solicitud = indexedDB.open(nombreBD, versionBD);

    solicitud.onupgradeneeded = (evento) => {
        const db = evento.target.result;

        // Información básica de profesores
        if (!db.objectStoreNames.contains('profesores')) {
            db.createObjectStore('profesores', { keyPath: 'id' });
        }

        // Horarios de los profesores
        if (!db.objectStoreNames.contains('horarios')) {
            db.createObjectStore('horarios', { keyPath: 'id' });
        }

        // Grupos asignados
        if (!db.objectStoreNames.contains('grupos')) {
            db.createObjectStore('grupos', { keyPath: 'id' });
        }

        // Fecha de última sincronización
        if (!db.objectStoreNames.contains('sincronizacion')) {
            db.createObjectStore('sincronizacion', { keyPath: 'clave' });
        }
    };

    solicitud.onsuccess = (evento) => {
        const db = evento.target.result;

        console.log('IndexedDB conectada correctamente:', nombreBD);

        window.ControlProfesoresDB = {
            obtenerTodos: (tabla) => {
                return new Promise((resolve, reject) => {
                    if (!db.objectStoreNames.contains(tabla)) {
                        reject(new Error('Almacén no encontrado'));
                        return;
                    }

                    const tx = db.transaction(tabla, 'readonly');
                    const peticion = tx.objectStore(tabla).getAll();

                    peticion.onsuccess = () => resolve(peticion.result);
                    peticion.onerror = () => reject(peticion.error);
                });
            },

            guardar: (tabla, datos) => {
                return new Promise((resolve, reject) => {
                    if (!db.objectStoreNames.contains(tabla)) {
                        reject(new Error('Almacén no encontrado'));
                        return;
                    }

                    const tx = db.transaction(tabla, 'readwrite');
                    const almacen = tx.objectStore(tabla);

                    if (Array.isArray(datos)) {
                        datos.forEach(dato => almacen.put(dato));
                    } else {
                        almacen.put(datos);
                    }

                    tx.oncomplete = () => resolve(true);
                    tx.onerror = () => reject(tx.error);
                });
            },

            limpiar: (tabla) => {
                return new Promise((resolve, reject) => {
                    const tx = db.transaction(tabla, 'readwrite');
                    tx.objectStore(tabla).clear();

                    tx.oncomplete = () => resolve(true);
                    tx.onerror = () => reject(tx.error);
                });
            },

            cerrar: () => db.close()
        };
    };

    solicitud.onerror = () => {
        console.error('Error al inicializar IndexedDB:', solicitud.error);
    };
}
