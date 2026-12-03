<div id="asistente-widget" class="asistente-wrapper">
    {{-- Botón flotante --}}
    <button
        type="button"
        id="asistente-toggle-btn"
        class="asistente-fab"
        aria-label="Abrir asistente inteligente"
        title="Asistente controlProfesores"
    >
        <span class="asistente-fab-icon">💬</span>
        <span class="asistente-fab-text">Asistente</span>
    </button>

    {{-- Ventana de chat --}}
    <section
        id="asistente-panel"
        class="asistente-panel"
        aria-live="polite"
        hidden
    >
        <header class="asistente-header">
            <div>
                <h2 class="asistente-title">Asistente UTP</h2>
                <p class="asistente-subtitle">Horarios, disponibilidad y ubicación</p>
            </div>
            <button
                type="button"
                id="asistente-close-btn"
                class="asistente-close-btn"
                aria-label="Cerrar asistente"
            >
                ✕
            </button>
        </header>

        <div id="asistente-mensajes" class="asistente-mensajes">
            <div class="asistente-msg asistente-msg-bot">
                ¡Hola! Pregúntame por el horario de un profesor, quién está libre a cierta hora o dónde se encuentra alguien ahorita.
            </div>
        </div>

        <div id="asistente-loading" class="asistente-loading" hidden>
            Consultando información...
        </div>

        <form id="asistente-form" class="asistente-form">
            <input
                type="text"
                id="asistente-input"
                class="asistente-input"
                placeholder="Ej. ¿Dónde está ahorita el profesor..."
                maxlength="500"
                autocomplete="off"
                required
            >
            <button type="submit" id="asistente-send-btn" class="asistente-send-btn">
                Enviar
            </button>
        </form>
    </section>
</div>

<style>
    .asistente-wrapper {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 9999;
        font-family: inherit;
    }

    .asistente-fab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 18px;
        border: none;
        border-radius: 999px;
        background: #1e3a8a;
        color: #ffffff;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25);
        transition: transform 0.15s ease, background-color 0.15s ease;
    }

    .asistente-fab:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
    }

    .asistente-panel {
        width: 360px;
        max-width: calc(100vw - 32px);
        height: 480px;
        max-height: calc(100vh - 100px);
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.22);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .asistente-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        background: #1e3a8a;
        color: #ffffff;
    }

    .asistente-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
    }

    .asistente-subtitle {
        margin: 2px 0 0;
        font-size: 12px;
        opacity: 0.85;
    }

    .asistente-close-btn {
        background: transparent;
        border: none;
        color: #ffffff;
        font-size: 18px;
        cursor: pointer;
        line-height: 1;
        padding: 4px;
    }

    .asistente-mensajes {
        flex: 1;
        padding: 14px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
        background: #f8fafc;
    }

    .asistente-msg {
        max-width: 85%;
        padding: 10px 12px;
        border-radius: 12px;
        font-size: 13.5px;
        line-height: 1.45;
        white-space: pre-line;
        word-break: break-word;
    }

    .asistente-msg-bot {
        align-self: flex-start;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
    }

    .asistente-msg-user {
        align-self: flex-end;
        background: #1e3a8a;
        color: #ffffff;
    }

    .asistente-loading {
        padding: 6px 14px;
        font-size: 12px;
        color: #475569;
        background: #f1f5f9;
        border-top: 1px solid #e2e8f0;
    }

    .asistente-form {
        display: flex;
        gap: 8px;
        padding: 10px 12px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
    }

    .asistente-input {
        flex: 1;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 13.5px;
        outline: none;
    }

    .asistente-input:focus {
        border-color: #1d4ed8;
    }

    .asistente-send-btn {
        padding: 9px 14px;
        border: none;
        border-radius: 10px;
        background: #1e3a8a;
        color: #ffffff;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
    }

    .asistente-send-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('asistente-toggle-btn');
        const closeBtn = document.getElementById('asistente-close-btn');
        const panel = document.getElementById('asistente-panel');
        const form = document.getElementById('asistente-form');
        const input = document.getElementById('asistente-input');
        const sendBtn = document.getElementById('asistente-send-btn');
        const mensajesBox = document.getElementById('asistente-mensajes');
        const loadingEl = document.getElementById('asistente-loading');

        const abrirPanel = () => {
            panel.hidden = false;
            toggleBtn.hidden = true;
            input.focus();
        };

        const cerrarPanel = () => {
            panel.hidden = true;
            toggleBtn.hidden = false;
        };

        toggleBtn.addEventListener('click', abrirPanel);
        closeBtn.addEventListener('click', cerrarPanel);

        const agregarMensaje = (texto, tipo) => {
            const burbuja = document.createElement('div');
            burbuja.className = `asistente-msg asistente-msg-${tipo}`;
            burbuja.textContent = texto;
            mensajesBox.appendChild(burbuja);
            mensajesBox.scrollTop = mensajesBox.scrollHeight;
        };

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const texto = input.value.trim();
            if (!texto) return;

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

            agregarMensaje(texto, 'user');
            input.value = '';
            input.disabled = true;
            sendBtn.disabled = true;
            loadingEl.hidden = false;

            try {
                const resp = await fetch(@json(route('asistente.preguntar')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ mensaje: texto }),
                });

                const data = await resp.json();

                if (!resp.ok) {
                    const msgError = data.message
                        || data.respuesta
                        || 'No se pudo procesar tu pregunta.';
                    agregarMensaje(msgError, 'bot');
                } else {
                    agregarMensaje(data.respuesta || 'Sin respuesta.', 'bot');
                }
            } catch (err) {
                agregarMensaje('Error de conexión al comunicarse con el asistente.', 'bot');
            } finally {
                loadingEl.hidden = true;
                input.disabled = false;
                sendBtn.disabled = false;
                input.focus();
            }
        });
    });
</script>