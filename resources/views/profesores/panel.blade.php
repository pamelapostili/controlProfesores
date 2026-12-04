@extends('layouts.app')

@section('title', 'Control de Profesores UTP')

@section('content')

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
/* Mensaje de horario empalmado */
.error-empalme {
    color: #dc3545;
    font-size: 0.85rem;
    font-weight: 500;
    margin-top: 5px;
}

/* Campos con error */
#editarHorariosModal .form-control.is-invalid,
#editarHorariosModal .form-select.is-invalid {
    border-color: #dc3545;
    background-image: none;
    box-shadow: 0 0 0 .15rem rgba(220, 53, 69, .10);
}

#editarHorariosModal .editar-horario,
#agregarHorario {
    background-color: #6F7E49;
    border-color: #6F7E49;
    color: #fff;
}

#editarHorariosModal .editar-horario:hover,
#agregarHorario:hover {
    background-color: #59683B;
    border-color: #59683B;
    color: #fff;
}

#editarHorariosModal .editar-horario:focus,
#agregarHorario:focus {
    box-shadow: 0 0 0 .2rem rgba(111, 126, 73, .25);
}

#editarHorariosModal .modal-dialog {
    max-width: 950px;
}

#editarHorariosModal .modal-content {
    border-radius: 22px;
    overflow: hidden;
}

#editarHorariosModal .modal-body {
    max-height: 70vh;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: #8b9873 #f1f3ec;
}

#editarHorariosModal .horario-form {
    border: 1px solid #e8ebdf;
    border-radius: 15px;
    background: #fff;
    margin-bottom: 10px;
    overflow: hidden;
    transition: border-color .2s, box-shadow .2s;
}

#editarHorariosModal .horario-form.expandido {
    border-color: #9aaa79;
    box-shadow: 0 4px 15px rgba(52, 64, 45, .08);
}

#editarHorariosModal .horario-resumen {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 15px;
}

#editarHorariosModal .horario-resumen-info {
    min-width: 0;
    flex: 1;
}

#editarHorariosModal .horario-resumen-titulo {
    font-weight: 750;
    color: #34402d;
    font-size: .93rem;
    overflow-wrap: anywhere;
}

#editarHorariosModal .horario-resumen-detalle {
    display: flex;
    flex-wrap: wrap;
    gap: 5px 12px;
    color: #858d7c;
    font-size: .76rem;
    margin-top: 3px;
}

#editarHorariosModal .horario-resumen-horas {
    color: #53663a;
    background: #edf2e5;
    border-radius: 9px;
    padding: 6px 9px;
    font-size: .78rem;
    font-weight: 750;
    white-space: nowrap;
}

#editarHorariosModal .horario-acciones {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}

#editarHorariosModal .horario-detalles {
    display: none;
    padding: 15px;
    border-top: 1px solid #edf0e9;
    background: #fcfdfb;
}

#editarHorariosModal .horario-form.expandido .horario-detalles {
    display: block;
}

#editarHorariosModal .horario-detalles .form-label {
    font-size: .8rem;
    font-weight: 650;
    color: #58634d;
}

#editarHorariosModal .horario-form.nuevo {
    border-color: #9aaa79;
    background: #fafcf6;
}

#editarHorariosModal .horario-form.nuevo .horario-resumen {
    background: #f4f7ed;
}

@media (max-width: 576px) {
    #editarHorariosModal .horario-resumen {
        flex-wrap: wrap;
    }

    #editarHorariosModal .horario-resumen-info {
        flex-basis: 100%;
    }

    #editarHorariosModal .horario-acciones {
        margin-left: auto;
    }

    #editarHorariosModal .modal-body {
        max-height: 65vh;
    }
}

/* Contenedor de las notificaciones */
#notificacionesWrapper {
    position: relative;
    z-index: 9999;
}

/* Panel desplegable */
#notificacionesPanel {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    z-index: 10000;
}

/* Evitar que el banner recorte el panel */
.welcome-banner {
    overflow: visible !important;
}

/* Mantener el contenido de las tarjetas debajo */

/* CONTENEDOR */
.notificaciones-wrapper {
    position: relative;
    display: inline-flex;
    z-index: 1000;
}

/* BOTÓN DE CAMPANA */
.notificaciones-toggle {
    position: relative;
    width: 46px;
    height: 46px;
    border: 1px solid #e5e9df;
    border-radius: 14px;
    background: #ffffff;
    color: #53643b;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all .25s ease;
}

.notificaciones-toggle:hover {
    background: #f2f5eb;
    border-color: #b9d27b;
    transform: translateY(-2px);
}

.notificaciones-toggle svg {
    width: 22px;
    height: 22px;
}

/* CONTADOR */
.notificaciones-contador {
    position: absolute;
    top: -6px;
    right: -6px;
    min-width: 20px;
    height: 20px;
    padding: 0 5px;
    border: 2px solid white;
    border-radius: 20px;
    background: #e74c3c;
    color: white;
    font-size: 10px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* PANEL */
.notificaciones-panel {
    position: absolute;
    top: calc(100% + 14px);
    right: 0;
    width: 390px;
    max-width: calc(100vw - 30px);
    background: #ffffff;
    border: 1px solid #e9ede4;
    border-radius: 18px;
    box-shadow: 0 16px 50px rgba(36, 48, 25, .15);
    overflow: hidden;
    animation: notificacionesEntrada .22s ease;
}

.notificaciones-panel[hidden] {
    display: none;
}

@keyframes notificacionesEntrada {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ENCABEZADO */
.notificaciones-header {
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 1px solid #edf0e9;
}

.notificaciones-header h3 {
    margin: 0;
    color: #263321;
    font-size: 17px;
    font-weight: 750;
}

.notificaciones-header p {
    margin: 5px 0 0;
    color: #879080;
    font-size: 12px;
}

.notificaciones-header strong {
    color: #657d43;
}

.notificaciones-cerrar {
    border: none;
    background: transparent;
    color: #879080;
    font-size: 26px;
    cursor: pointer;
    line-height: 1;
}

.notificaciones-cerrar:hover {
    color: #263321;
}

/* LISTA */
.notificaciones-lista {
    max-height: 420px;
    overflow-y: auto;
}

.notificacion-item {
    display: flex;
    gap: 13px;
    padding: 17px 19px;
    border-bottom: 1px solid #f0f2ed;
    transition: background .2s ease;
}

.notificacion-item:hover {
    background: #f8faf5;
}

.notificacion-item.no-leida {
    background: #f7f9f2;
}

.notificacion-item.no-leida:hover {
    background: #f0f4e8;
}

/* ICONO */
.notificacion-icono {
    width: 39px;
    height: 39px;
    flex-shrink: 0;
    border-radius: 12px;
    background: #eaf0dc;
    color: #687f45;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notificacion-icono svg {
    width: 20px;
    height: 20px;
}

/* CONTENIDO */
.notificacion-contenido {
    flex: 1;
    min-width: 0;
}

.notificacion-titulo {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.notificacion-titulo h4 {
    margin: 0;
    color: #293526;
    font-size: 13px;
    font-weight: 700;
}

.notificacion-contenido p {
    margin: 7px 0;
    color: #70796b;
    font-size: 12px;
    line-height: 1.6;
}

.notificacion-punto {
    width: 8px;
    height: 8px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #7d9c4e;
}

.notificacion-detalles {
    margin-top: 7px;
    color: #687f45;
    font-size: 11px;
    font-weight: 600;
}

/* PIE DE NOTIFICACIÓN */
.notificacion-pie {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
}

.notificacion-pie small {
    color: #9aa194;
    font-size: 10px;
}

.notificacion-marcar {
    border: none;
    background: transparent;
    color: #70894a;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
    padding: 4px 0;
}

.notificacion-marcar:hover {
    color: #435b27;
    text-decoration: underline;
}

.notificacion-estado {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #899383;
    font-size: 10px;
}

.notificacion-estado svg {
    width: 13px;
    height: 13px;
}

/* ESTADO VACÍO */
.notificaciones-vacio {
    padding: 40px 20px;
    text-align: center;
}

.notificaciones-vacio-icono {
    width: 65px;
    height: 65px;
    margin: 0 auto 15px;
    border-radius: 50%;
    background: #f0f4e8;
    color: #78924e;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notificaciones-vacio-icono svg {
    width: 29px;
    height: 29px;
}

.notificaciones-vacio h4 {
    margin: 0;
    color: #35432e;
    font-size: 15px;
}

.notificaciones-vacio p {
    margin: 8px 0 0;
    color: #929a8b;
    font-size: 12px;
}

/* PIE DEL PANEL */
.notificaciones-footer {
    padding: 12px;
    text-align: center;
    background: #fafbf8;
    border-top: 1px solid #edf0e9;
}

.notificaciones-footer span {
    color: #9aa194;
    font-size: 10px;
}

/* MÓVIL */
@media (max-width: 480px) {
    .notificaciones-panel {
        position: fixed;
        top: 75px;
        left: 12px;
        right: 12px;
        width: auto;
        max-width: none;
    }

    .notificaciones-lista {
        max-height: calc(100vh - 180px);
    }
}

.horario-compacto {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    margin-top: 10px;
    border: 1px solid #e8ebdf;
    border-radius: 14px;
    background: #fff;
    transition: background .2s, border-color .2s;
}

.horario-compacto:hover {
    background: #fafbf7;
    border-color: #cbd5b9;
}

.horario-compacto-icono {
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 11px;
    background: #f4f6ef;
    color: #6f7e49;
    font-size: 1.1rem;
}

.horario-compacto-info {
    flex: 1;
    min-width: 0;
}

.horario-compacto-titulo {
    font-weight: 700;
    font-size: .95rem;
    overflow-wrap: anywhere;
}

.horario-compacto-detalle {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 14px;
    margin-top: 3px;
    color: #777e70;
    font-size: .78rem;
}

.horario-compacto-horas {
    flex-shrink: 0;
    padding: 6px 9px;
    border-radius: 9px;
    background: #edf2e5;
    color: #53663a;
    font-size: .8rem;
    font-weight: 700;
    white-space: nowrap;
}

@media (max-width: 650px) {
    .horario-compacto {
        flex-wrap: wrap;
    }

    .horario-compacto-info {
        flex-basis: calc(100% - 55px);
    }

    .horario-compacto-horas {
        margin-left: 50px;
    }
}

/* Modal de edición del perfil con scroll interno */
#editarProfesorModal .modal-dialog {
    height: calc(100vh - 2rem);
    max-height: calc(100vh - 2rem);
    margin: 1rem auto;
}

#editarProfesorModal .modal-content {
    height: 100%;
    max-height: 100%;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border-radius: 22px;
}

/* El encabezado permanece visible */
#editarProfesorModal .modal-header-uni {
    flex-shrink: 0;
}

/* El formulario ocupa el espacio disponible */
#editarProfesorModal form {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
}

/* Scroll de los campos de edición */
#editarProfesorModal .modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: #8b9873 #f1f3ec;
}

#editarProfesorModal .modal-body::-webkit-scrollbar {
    width: 9px;
}

#editarProfesorModal .modal-body::-webkit-scrollbar-track {
    background: #f1f3ec;
    border-radius: 10px;
}

#editarProfesorModal .modal-body::-webkit-scrollbar-thumb {
    background: #8b9873;
    border-radius: 10px;
}

#editarProfesorModal .modal-body::-webkit-scrollbar-thumb:hover {
    background: #6f7e49;
}

/* Botones siempre visibles al pie */
#editarProfesorModal .modal-footer {
    flex-shrink: 0;
    display: flex !important;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding: 14px 24px;
    background: #fff;
    border-top: 1px solid #dee2e6;
    position: relative;
    z-index: 2;
}

#editarProfesorModal .modal-footer button {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    visibility: visible !important;
    opacity: 1 !important;
}

#editarProfesorModal .btn-cancelar {
    background: #f1f2ed;
    color: #34402d;
    border: 1px solid #d5d9ce;
}

#editarProfesorModal .btn-cancelar:hover {
    background: #e3e6dc;
    color: #34402d;
}

@media (max-width: 576px) {
    #editarProfesorModal .modal-dialog {
        height: calc(100vh - 1rem);
        max-height: calc(100vh - 1rem);
        margin: .5rem;
    }

    #editarProfesorModal .modal-footer {
        padding: 12px;
        flex-wrap: wrap;
    }
}

    :root {
        --uni-green: #6f7e49;
        --uni-dark: #34402d;
        --uni-light: #f4f6ef;
        --uni-border: #e8ebdf;
    }

    .teacher-dashboard {
        color: #30382e;
    }

    .teacher-dashboard .welcome-banner {
        background: #6f7e49;
        color: white;
        border-radius: 24px;
        padding: 32px;
        position: relative;
        overflow: hidden;
    }

    .welcome-banner::after {
        content: "";
        position: absolute;
        width: 220px;
        height: 220px;
        border: 35px solid rgba(255,255,255,.08);
        border-radius: 50%;
        right: -55px;
        top: -90px;
        pointer-events: none;
    }

    .welcome-banner .welcome-content {
        position: relative;
        z-index: 1;
    }

    .teacher-dashboard .eyebrow {
        font-size: .75rem;
        letter-spacing: 2px;
        font-weight: 800;
        text-transform: uppercase;
        opacity: .85;
    }

    .teacher-dashboard .custom-card {
        border: 1px solid var(--uni-border);
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 5px 22px rgba(44, 55, 35, .045);
        transition: transform .25s ease, box-shadow .25s ease;
    }

    .teacher-dashboard .custom-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(44, 55, 35, .09);
    }

    .teacher-dashboard .stat-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 15px;
        font-size: 1.35rem;
        background: var(--uni-light);
        color: var(--uni-green);
        flex-shrink: 0;
    }

    .teacher-dashboard .profile-avatar {
        width: 108px;
        height: 108px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid white;
        box-shadow: 0 0 0 2px #dfe5d3;
    }

    .teacher-dashboard .profile-avatar-compact {
        width: 78px;
        height: 78px;
    }

    .teacher-dashboard .profile-placeholder.profile-placeholder-compact {
        width: 78px;
        height: 78px;
        font-size: 2.2rem;
    }

    .teacher-dashboard .profile-card-compact .info-row {
        margin-bottom: 10px;
    }

    .teacher-dashboard .profile-location-card {
        min-height: 0;
    }

    .teacher-dashboard .profile-placeholder {
        width: 108px;
        height: 108px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--uni-light);
        color: var(--uni-green);
        font-size: 3rem;
        border: 4px solid white;
        box-shadow: 0 0 0 2px #dfe5d3;
    }

    .teacher-dashboard .section-title {
        font-size: 1.15rem;
        font-weight: 750;
        letter-spacing: -.3px;
    }

    .teacher-dashboard .muted-label {
        color: #899080;
        font-size: .72rem;
        letter-spacing: 1px;
        font-weight: 750;
        text-transform: uppercase;
    }

    .teacher-dashboard .info-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 18px;
    }

    .teacher-dashboard .info-row:last-child {
        margin-bottom: 0;
    }

    .teacher-dashboard .info-icon {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--uni-light);
        color: var(--uni-green);
        border-radius: 11px;
        flex-shrink: 0;
    }

    .teacher-dashboard .schedule-item {
        border: 1px solid var(--uni-border);
        border-radius: 15px;
        padding: 18px;
        transition: background .2s, border-color .2s;
    }

    .teacher-dashboard .schedule-item:hover {
        background: #fafbf7;
        border-color: #cbd5b9;
    }

    .teacher-dashboard .time-pill {
        background: #edf2e5;
        color: #6f7e49;
        border-radius: 10px;
        padding: 7px 11px;
        font-size: .85rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .teacher-dashboard .btn-uni {
        background: var(--uni-green);
        color: white;
        border: 1px solid var(--uni-green);
    }

    .teacher-dashboard .btn-uni:hover {
        background: #6f7e49;
        color: white;
    }

    .teacher-dashboard .empty-state {
        background: #fafbf7;
        border: 1px dashed #d9dfce;
        border-radius: 16px;
        padding: 30px 15px;
        text-align: center;
    }

    .teacher-dashboard .modal-content {
        border: 0;
        border-radius: 22px;
        overflow: hidden;
    }

    .teacher-dashboard .modal-header-uni {
        background: #6f7e49;
        color: white;
        padding: 24px;
    }

    .teacher-dashboard .form-control:focus,
    .teacher-dashboard .form-select:focus {
        border-color: #6f7e49;
        box-shadow: 0 0 0 .2rem rgba(111,126,73,.15);
    }

    @media (max-width: 576px) {
        .teacher-dashboard .welcome-banner {
            padding: 24px 20px;
        }

        .teacher-dashboard .schedule-heading {
            align-items: flex-start !important;
            flex-direction: column;
        }
    }
</style>

<div class="container py-4 py-lg-5 teacher-dashboard">
    {{-- Mensajes de respuesta --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm"
             role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger rounded-4 border-0 shadow-sm">
            <strong>Revisa los datos del formulario:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bienvenida --}}
    <div class="welcome-banner mb-4">
        <div class="welcome-content d-flex flex-wrap justify-content-between align-items-center gap-4">
            <div>
                <div class="eyebrow mb-3">
                    <i class="bi bi-mortarboard-fill me-2"></i>
                    Panel de Control de Profesores
                </div>

                <h1 class="fw-bold mb-2">
                    ¡Hola, {{ $profesor->nombre }}!
                </h1>

                <p class="mb-0 text-white-100">
                    Bienvenido a tu espacio de trabajo.
                    Consulta tu jornada y organiza tus horarios.
                </p>
            </div>

        <div class="d-flex align-items-center gap-3">

            {{-- Botón Editar Perfil --}}
<button type="button"
        class="btn btn-light rounded-pill px-4 py-2 fw-semibold"
        data-bs-toggle="modal"
        data-bs-target="#editarPerfilModal">
    <i class="bi bi-pencil-square me-2"></i>
    Editar Perfil
</button>

            {{-- Notificaciones --}}
            <div class="notificaciones-wrapper" id="notificacionesWrapper">

                <!-- Botón de notificaciones -->
                <button
                    type="button"
                    class="notificaciones-toggle"
                    id="notificacionesToggle"
                    aria-label="Abrir notificaciones"
                    aria-expanded="false"
                    aria-controls="notificacionesPanel"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>

                    @if ($notificacionesNoLeidas->count() > 0)
                        <span class="notificaciones-contador">
                            {{ $notificacionesNoLeidas->count() > 99 ? '99+' : $notificacionesNoLeidas->count() }}
                        </span>
                    @endif
                </button>

                <!-- Panel desplegable -->
                <div
                    class="notificaciones-panel"
                    id="notificacionesPanel"
                    aria-hidden="true"
                    hidden
                >

                    <div class="notificaciones-header">
                        <div>
                            <h3>Notificaciones</h3>
                            <p>
                                Tienes
                                <strong>{{ $notificacionesNoLeidas->count() }}</strong>
                                pendientes de leer
                            </p>
                        </div>

                        <button
                            type="button"
                            class="notificaciones-cerrar"
                            id="notificacionesCerrar"
                            aria-label="Cerrar notificaciones"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="notificaciones-lista">

                        @forelse ($notificaciones as $notificacion)

                            <div class="notificacion-item {{ $notificacion->read_at ? 'leida' : 'no-leida' }}">

                                <div class="notificacion-icono">
                                    @if (($notificacion->data['tipo'] ?? '') === 'clase_proxima')
                                        <svg viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="1.8"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                                            <path d="M16 3v4M8 3v4M3 10h18"/>
                                            <path d="m9 15 2 2 4-4"/>
                                        </svg>
                                    @else
                                        <svg viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="1.8">
                                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                                        </svg>
                                    @endif
                                </div>

                                <div class="notificacion-contenido">

                                    <div class="notificacion-titulo">
                                        <h4>
                                            {{ $notificacion->data['titulo'] ?? 'Notificación' }}
                                        </h4>

                                        @if (!$notificacion->read_at)
                                            <span class="notificacion-punto"></span>
                                        @endif
                                    </div>

                                    <p>
                                        {{ $notificacion->data['mensaje'] ?? '' }}
                                    </p>

                                    @if (isset($notificacion->data['aula']))
                                        <div class="notificacion-detalles">
                                            <span>
                                                {{ $notificacion->data['edificio'] ?? '' }}
                                                · Aula {{ $notificacion->data['aula'] }}
                                            </span>
                                        </div>
                                    @endif

                                    <div class="notificacion-pie">
                                        <small>
                                            {{ $notificacion->created_at->diffForHumans() }}
                                        </small>

                                        @if (!$notificacion->read_at)
                                            <form
                                                action="{{ route('profesor.notificaciones.leer', $notificacion->id) }}"
                                                method="POST"
                                            >
                                                @csrf
                                                @method('PATCH')

                                                <button type="submit" class="notificacion-marcar">
                                                    Marcar como leída
                                                </button>
                                            </form>
                                        @else
                                            <span class="notificacion-estado">
                                                <svg viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2">
                                                    <path d="m5 12 4 4L19 6"/>
                                                </svg>
                                                Leída
                                            </span>
                                        @endif
                                    </div>

                                </div>
                            </div>

                        @empty

                            <div class="notificaciones-vacio">
                                <div class="notificaciones-vacio-icono">
                                    <svg viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.5"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                                        <path d="M10 21h4"/>
                                    </svg>
                                </div>

                                <h4>¡Todo al día!</h4>
                                <p>No tienes notificaciones por el momento.</p>
                            </div>

                        @endforelse

                    </div>

                    <div class="notificaciones-footer">
                        <span>Notificaciones de tu actividad académica</span>
                    </div>

                </div>
            </div>
 
        </div> {{-- Cierre notificaciones-wrapper --}}

    </div> {{-- Cierre contenedor de botones --}}

</div>

{{-- Indicadores --}}
@php
    use Illuminate\Support\Carbon;

    // Fecha y hora actuales
    $ahora = now();
    $horaActual = $ahora->format('H:i:s');

    // Día actual en español: lunes, martes, miércoles...
    $diaActual = mb_strtolower($ahora->locale('es')->dayName);

    // Normalizar texto para comparar los días
    $normalizarDia = function ($dia) {
        $dia = mb_strtolower(trim($dia));

        return str_replace(
            ['á', 'é', 'í', 'ó', 'ú'],
            ['a', 'e', 'i', 'o', 'u'],
            $dia
        );
    };

    // Obtener solamente los horarios del profesor correspondientes a hoy
    $horariosDeHoy = $profesor->horarios
        ->filter(function ($horario) use ($diaActual, $normalizarDia) {

            if (!$horario->dia || !$horario->hora_inicio || !$horario->hora_fin) {
                return false;
            }

            return $normalizarDia($horario->dia) ===
                   $normalizarDia($diaActual);
        })
        ->sortBy('hora_inicio')
        ->values();

    // CLASE ACTUAL
    $claseActual = $horariosDeHoy->first(function ($horario) use ($horaActual) {

        $inicio = Carbon::parse($horario->hora_inicio)->format('H:i:s');
        $fin = Carbon::parse($horario->hora_fin)->format('H:i:s');

        return $horaActual >= $inicio && $horaActual < $fin;
    });

    // SIGUIENTE CLASE
    $siguienteClase = $horariosDeHoy->first(function ($horario) use ($horaActual) {

        $inicio = Carbon::parse($horario->hora_inicio)->format('H:i:s');

        return $inicio > $horaActual;
    });
@endphp
<div class="row g-3 mb-4 w-100 mx-0">

    {{-- Clase actual --}}
    <div class="col-12 col-md-6">
        <div class="custom-card p-3 h-100 w-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-book-half"></i>
                </div>

                <div class="min-w-0">
                    <div class="muted-label">Clase actual</div>

                    @if($claseActual)
                        <div class="fw-bold text-truncate">
                            {{ $claseActual->materia }}
                        </div>

                        <small class="text-secondary">
                            {{ \Illuminate\Support\Carbon::parse($claseActual->hora_inicio)->format('H:i') }}
                            –
                            {{ \Illuminate\Support\Carbon::parse($claseActual->hora_fin)->format('H:i') }}
                        </small>
                    @else
                        <div class="fw-bold">Sin Clase Ahora</div>
                        <small class="text-secondary">
                            No hay clase asignada en este horario
                        </small>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Siguiente clase --}}
    <div class="col-12 col-md-6">
        <div class="custom-card p-3 h-100 w-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-calendar2-event"></i>
                </div>

                <div class="min-w-0">
                    <div class="muted-label">Siguiente clase</div>

                    @if($siguienteClase)
                        <div class="fw-bold text-truncate">
                            {{ $siguienteClase->materia }}
                        </div>

                        <small class="text-secondary">
                            {{ \Illuminate\Support\Carbon::parse($siguienteClase->hora_inicio)->format('H:i') }}
                            –
                            {{ \Illuminate\Support\Carbon::parse($siguienteClase->hora_fin)->format('H:i') }}
                        </small>
                    @else
                        <div class="fw-bold">Sin Más Clases</div>
                        <small class="text-secondary">
                            No quedan clases posteriores por hoy
                        </small>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

    <div class="row g-4 align-items-stretch">
        {{-- Columna izquierda: perfil compacto y ubicación --}}
        <div class="col-lg-4 d-flex flex-column">
            <div class="custom-card p-3 profile-card-compact mb-3">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="section-title mb-0">Mi Perfil</h2>
                    <i class="bi bi-person-badge fs-4 text-secondary"></i>
                </div>

                <div class="text-center mb-3">
                    <div class="d-flex justify-content-center align-items-center mb-2">

                        @if($profesor->foto)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profesor->foto) }}"
                                alt="Foto de {{ $profesor->nombre }}"
                                class="profile-avatar profile-avatar-compact"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                            <div class="profile-placeholder profile-placeholder-compact"
                                style="display:none;">
                                <i class="bi bi-person"></i>
                            </div>

                        @else

                            <div class="profile-placeholder profile-placeholder-compact">
                                <i class="bi bi-person"></i>
                            </div>

                        @endif

                    </div>

                    <h5 class="fw-bold mb-1">{{ $profesor->nombre }}</h5>

                    <p class="text-secondary small mb-2">
                        {{ $profesor->departamento ?: 'Departamento No Asignado' }}
                    </p>


@php
    $estatusCodigo = $profesor->estatus_automatico_codigo;

    $clasesEstatus = [
        'en_clase' => 'bg-warning-subtle text-warning',
        'disponible' => 'bg-success-subtle text-success',
        'fuera_zona' => 'bg-danger-subtle text-danger',
        'no_disponible' => 'bg-danger-subtle text-danger',
        'ubicacion_no_disponible' => 'bg-secondary-subtle text-secondary',
    ];
@endphp

<span
    id="estatusAutomatico"
    class="badge rounded-pill px-3 py-2 {{ $clasesEstatus[$estatusCodigo] ?? 'bg-secondary-subtle text-secondary' }}"
>
    <i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>
    {{ $profesor->estatus_automatico }}
</span>

                </div>


                <div class="info-row">
                    <div class="info-icon">
                        <i class="bi bi-envelope"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="muted-label mb-1">Correo Electrónico</div>
                        <div class="text-break">
                            {{ $profesor->email ?: 'No Registrado' }}
                        </div>
                    </div>
                </div>

                <div class="info-row">
                    <div class="info-icon">
                        <i class="bi bi-geo-alt"></i>
                    </div>
                    <div>
                        <div class="muted-label mb-1">Ubicación</div>
                        <div>{{ $profesor->ubicacion ?: 'No Asignada' }}</div>
                    </div>
                </div>

                <button type="button"
                        class="btn btn-uni rounded-pill w-100 py-2 mt-2"
                        data-bs-toggle="modal"
                        data-bs-target="#editarPerfilModal">
                    <i class="bi bi-pencil me-2"></i>
                    Actualizar Información
                </button>
            </div>

        <div class="custom-card p-3 flex-grow-1 d-flex flex-column profile-location-card">
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="stat-icon" style="width:40px;height:40px;">
                    <i class="bi bi-geo-alt-fill"></i>
                </div>
                <div>
                    <h2 class="section-title mb-1">Mi Ubicación</h2>
                    <p class="text-secondary small mb-0">Comparte tu ubicación disponible para estudiantes y calcular tu cercanía</p>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3">
                <button type="button" id="btnActivarUbicacion" class="btn btn-uni rounded-pill px-3 btn-sm">
                    <i class="bi bi-geo-alt me-1"></i> Activar
                </button>
                <button type="button" id="btnDetenerUbicacion" class="btn btn-outline-secondary rounded-pill px-3 btn-sm" disabled>
                    <i class="bi bi-pause-circle me-1"></i> Detener
                </button>
            </div>

            <div id="mapaProfesor" style="height:300px;width:100%;border-radius:16px;z-index:1;"></div>

            <div class="row g-2 mt-2">
                <div class="col-12">
                    <div class="p-2 rounded-4 h-100" style="background:#f5f7f0">
                        <div class="muted-label mb-1">Estado Ubicación</div>
                        <strong id="estadoUbicacion" class="small">GPS Apagado</strong>
                    </div>
                </div>
                <div class="col-12">
                    <div class="p-2 rounded-4 h-100" style="background:#f5f7f0">
                        <div class="muted-label mb-1">Distancia</div>
                        <strong id="distanciaUTP" class="small">Sin Información</strong>
                    </div>
                </div>
            </div>

            <small class="text-secondary d-block mt-auto pt-3">
                <i class="bi bi-shield-lock me-1"></i>
                Puedes detener tu seguimiento cuando quieras.
            </small>
        </div>
        </div>

        {{-- Columna derecha: jornada y horarios --}}
        <div class="col-lg-8 d-flex flex-column">

{{-- Mi Jornada Laboral --}}
<div class="row g-3 mb-4">

    {{-- Hora de entrada --}}
    <div class="col-12 col-md-6">
        <div class="custom-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-sunrise"></i>
                </div>

                <div class="min-w-0">
                    <div class="muted-label">Hora Entrada</div>

                    <div class="fw-bold">
                        {{ $profesor->entrada ? substr((string) $profesor->entrada, 0, 5) : '--:--' }}
                    </div>

                    <small class="text-secondary">
                        Inicio Jornada Laboral
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- Hora de salida --}}
    <div class="col-12 col-md-6">
        <div class="custom-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-sunset"></i>
                </div>

                <div class="min-w-0">
                    <div class="muted-label">Hora Salida</div>

                    <div class="fw-bold">
                        {{ $profesor->salida ? substr((string) $profesor->salida, 0, 5) : '--:--' }}
                    </div>

                    <small class="text-secondary">
                        Fin Jornada Laboral
                    </small>
                </div>
            </div>
        </div>
    </div>

</div>

            {{-- Mis Horarios y Grupos --}}
            <div class="custom-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h2 class="section-title mb-1">Mis Horarios y Grupos</h2>
                        <p class="text-secondary small mb-0">
                            Consulta, modifica y organiza tus materias y espacios asignados.
                        </p>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge rounded-pill px-3 py-3"
                              style="background:#edf2e5;color:#53663a">
                            {{ $profesor->horarios->count() }}
                            {{ $profesor->horarios->count() === 1 ? 'Horario' : 'Horarios' }}
                        </span>

                        <button type="button"
                                class="btn btn-uni rounded-pill px-3"
                                data-bs-toggle="modal"
                                data-bs-target="#editarHorariosModal">
                            <i class="bi bi-calendar-week me-1"></i>
                            Editar Horarios
                        </button>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    @forelse($profesor->horarios as $horario)
                        <div class="col-12 col-md-6">
                            <div class="horario-compacto h-100">
                                <div class="horario-compacto-icono">
                                    <i class="bi bi-book"></i>
                                </div>

                                <div class="horario-compacto-info">
                                    <div class="horario-compacto-titulo">
                                        {{ $horario->materia }}
                                    </div>

                                    <div class="horario-compacto-detalle">
                                        <span>
                                            <i class="bi bi-people me-1"></i>
                                            Grupo: {{ $horario->grupo_asignado ?? $horario->grupo ?? 'Sin Asignar' }}
                                        </span>
                                        <span>
                                            <i class="bi bi-geo-alt me-1"></i>
                                            {{ $horario->edificio ?: 'Sin Edificio' }}
                                            · Aula {{ $horario->aula ?: 'Sin Asignar' }}
                                        </span>
                                        <span>
                                            <i class="bi bi-calendar3 me-1"></i>
                                            {{ $horario->dia ?: 'Día no asignado' }}
                                        </span>
                                    </div>

                                    <div class="horario-compacto-horas mt-2 d-inline-block">
                                        <i class="bi bi-clock me-1"></i>
                                        {{ \Illuminate\Support\Carbon::parse($horario->hora_inicio)->format('H:i') }}
                                        – {{ \Illuminate\Support\Carbon::parse($horario->hora_fin)->format('H:i') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="empty-state mt-2">
                                <i class="bi bi-calendar-x fs-2" style="color:#8b9873"></i>
                                <p class="fw-bold mt-2 mb-1">Todavía no tienes horarios</p>
                                <p class="text-secondary small mb-0">
                                    Agrega una materia y su horario para comenzar.
                                </p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>


{{-- ESTILOS DEL MODAL DE PERFIL --}}
<style>
    #editarPerfilModal .modal-dialog {
        max-width: 1050px;
        margin: 1rem auto;
    }

    #editarPerfilModal .modal-content {
        border: none;
        border-radius: 18px;
        overflow: hidden;
        max-height: calc(100vh - 2rem);
        box-shadow: 0 12px 40px rgba(0, 0, 0, .18);
    }

    #editarPerfilModal .modal-header-uni {
        background: #6f7e49;
        color: white;
        padding: 18px 28px;
    }

    #editarPerfilModal .modal-body {
        padding: 22px 28px !important;
        overflow-y: auto;
    }

    #editarPerfilModal .modal-footer {
        padding: 14px 28px;
        background: #f8f9f6;
        border-top: 1px solid #e9ece5;
    }

    #editarPerfilModal .seccion-perfil {
        background: #f8f9f6;
        border: 1px solid #e9ece5;
        border-radius: 14px;
        padding: 20px;
        height: 100%;
    }

    #editarPerfilModal .titulo-seccion {
        color: #53643b;
        font-size: 15px;
        font-weight: 700;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 9px;
    }

    #editarPerfilModal .form-label {
        font-size: 13px;
        margin-bottom: 6px;
        color: #42483c;
    }

    #editarPerfilModal .form-control {
        min-height: 40px;
        font-size: 13px;
        border-color: #dfe3d9;
    }

    #editarPerfilModal .form-control:focus {
        border-color: #87966a;
        box-shadow: 0 0 0 .2rem rgba(111, 126, 73, .12);
    }

    #editarPerfilModal .foto-perfil-preview {
        width: 64px;
        height: 64px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid white;
        box-shadow: 0 2px 8px rgba(0,0,0,.12);
        flex-shrink: 0;
    }

    #editarPerfilModal .foto-perfil-vacia {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: #e8ecdf;
        color: #6f7e49;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 27px;
        flex-shrink: 0;
    }

    #editarPerfilModal .bloque-jornada {
        background: white;
        border: 1px solid #e4e8dd;
        border-radius: 12px;
        padding: 16px;
    }

    #editarPerfilModal .texto-ayuda {
        font-size: 12px;
        color: #777f70;
        margin-top: 12px;
        line-height: 1.5;
    }

    @media (max-width: 767px) {
        #editarPerfilModal .modal-dialog {
            margin: .5rem;
        }

        #editarPerfilModal .modal-content {
            max-height: calc(100vh - 1rem);
        }

        #editarPerfilModal .modal-header-uni {
            padding: 16px 18px;
        }

        #editarPerfilModal .modal-body {
            padding: 16px !important;
        }

        #editarPerfilModal .seccion-perfil {
            padding: 16px;
        }

        #editarPerfilModal .modal-footer {
            padding: 12px 16px;
        }
    }
</style>


{{-- MODAL PARA EDITAR EL PERFIL --}}
<div class="modal fade teacher-dashboard"
     id="editarPerfilModal"
     tabindex="-1"
     aria-labelledby="editarPerfilModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">

            {{-- ENCABEZADO --}}
            <div class="modal-header-uni d-flex justify-content-between align-items-center">

                <div>
                    <h4 class="eyebrow mb-1" id="editarPerfilModalLabel">
                        Editar Mi Perfil
                    </h4>

                    <p class="text-white-800 small mb-0">
                        Actualiza tus datos personales y jornada laboral
                    </p>
                </div>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar"></button>
            </div>


            <form method="POST"
                  action="{{ route('profesor.perfil.actualizar') }}"
                  enctype="multipart/form-data">

                @csrf
                @method('PATCH')

                <input type="hidden" name="formulario" value="perfil">


                {{-- CONTENIDO --}}
                <div class="modal-body">

                    <div class="row g-3">

                        {{-- COLUMNA IZQUIERDA: INFORMACIÓN PERSONAL --}}
                        <div class="col-12 col-md-7">

                            <div class="seccion-perfil">

                                <h5 class="titulo-seccion">
                                    <i class="bi bi-person-circle"></i>
                                    Información Personal
                                </h5>


                                {{-- FOTO --}}
                                <div class="d-flex align-items-center gap-3 mb-3">

                                    @if($profesor->foto)
                                        <img
                                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profesor->foto) }}"
                                            alt="Foto de perfil"
                                            class="foto-perfil-preview"
                                            onerror="this.style.display='none';">
                                    @else
                                        <div class="foto-perfil-vacia">
                                            <i class="bi bi-person"></i>
                                        </div>
                                    @endif

                                    <div class="flex-grow-1 min-w-0">

                                        <label for="foto" class="form-label fw-semibold">
                                            Fotografía de Perfil
                                        </label>

                                        <input type="file"
                                               id="foto"
                                               name="foto"
                                               class="form-control rounded-3"
                                               accept="image/jpeg,image/png,image/webp">

                                        <small class="text-secondary" style="font-size:11px;">
                                            JPG, PNG o WEBP. Máximo 2 MB.
                                        </small>

                                    </div>
                                </div>


                                <div class="row g-3">

                                    {{-- NOMBRE --}}
                                    <div class="col-12">
                                        <label for="nombre" class="form-label fw-semibold">
                                            Nombre Completo
                                        </label>

                                        <input type="text"
                                               id="nombre"
                                               name="nombre"
                                               class="form-control rounded-3"
                                               value="{{ old('nombre', $profesor->nombre) }}"
                                               maxlength="255"
                                               required>
                                    </div>


                                    {{-- CORREO --}}
                                    <div class="col-12">
                                        <label for="email" class="form-label fw-semibold">
                                            Correo Electrónico
                                        </label>

                                        <input type="email"
                                               id="email"
                                               name="email"
                                               class="form-control rounded-3"
                                               value="{{ old('email', $profesor->email) }}"
                                               maxlength="255"
                                               required>
                                    </div>


                                    {{-- DEPARTAMENTO --}}
                                    <div class="col-md-6">
                                        <label for="departamento" class="form-label fw-semibold">
                                            Departamento
                                        </label>

                                        <input type="text"
                                               id="departamento"
                                               name="departamento"
                                               class="form-control rounded-3"
                                               value="{{ old('departamento', $profesor->departamento) }}"
                                               maxlength="255">
                                    </div>


{{-- ESTATUS --}}
<div class="col-md-6">
    <label class="form-label fw-semibold">
        Estatus Laboral Actual
    </label>

    <input
        type="text"
        id="estatusAutomaticoTexto"
        class="form-control rounded-3 bg-white"
        value="{{ $profesor->estatus_automatico }}"
        readonly
    >
</div>


                                    {{-- UBICACIÓN --}}
                                    <div class="col-12">
                                        <label for="ubicacion" class="form-label fw-semibold">
                                            Ubicación
                                        </label>

                                        <input type="text"
                                               id="ubicacion"
                                               name="ubicacion"
                                               class="form-control rounded-3"
                                               value="{{ old('ubicacion', $profesor->ubicacion) }}"
                                               maxlength="255">
                                    </div>

                                </div>

                            </div>
                        </div>


                        {{-- COLUMNA DERECHA: JORNADA LABORAL --}}
                        <div class="col-12 col-md-5">

                            <div class="seccion-perfil">

                                <h5 class="titulo-seccion">
                                    <i class="bi bi-clock-history"></i>
                                    Jornada Laboral
                                </h5>

                                <p class="text-secondary small mb-3">
                                    Define el horario en el que realizas tus actividades
                                    dentro de la universidad.
                                </p>


                                <div class="bloque-jornada">

                                    {{-- ENTRADA --}}
                                    <div class="mb-4">

                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <i class="bi bi-sunrise text-success fs-5"></i>

                                            <label for="entrada" class="form-label fw-semibold mb-0">
                                                Hora Entrada
                                            </label>
                                        </div>

                                        <input type="time"
                                               id="entrada"
                                               name="entrada"
                                               class="form-control rounded-3"
                                               value="{{ old('entrada', $profesor->entrada ? substr((string) $profesor->entrada, 0, 5) : '') }}">

                                    </div>


                                    <hr class="my-3">


                                    {{-- SALIDA --}}
                                    <div>

                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <i class="bi bi-sunset text-danger fs-5"></i>

                                            <label for="salida" class="form-label fw-semibold mb-0">
                                                Hora Salida
                                            </label>
                                        </div>

                                        <input type="time"
                                               id="salida"
                                               name="salida"
                                               class="form-control rounded-3"
                                               value="{{ old('salida', $profesor->salida ? substr((string) $profesor->salida, 0, 5) : '') }}">

                                    </div>

                                </div>


                                {{-- INFORMACIÓN DEL ESTATUS --}}
                                <div class="mt-3 p-3 rounded-3"
                                     style="background:#eef1e8;">

                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <i class="bi bi-info-circle text-success"></i>

                                        <strong class="small">
                                            Estatus Laboral Actual
                                        </strong>
                                    </div>

                                    <p class="texto-ayuda mb-0">
                                        Tu estatus laboral se calcula automáticamente
                                        de acuerdo con tu jornada y las clases
                                        registradas en tu horario.
                                    </p>

                                </div>

                            </div>
                        </div>

                    </div>
                </div>


                {{-- BOTONES --}}
                <div class="modal-footer d-flex justify-content-between">

                    <small class="text-secondary d-none d-sm-block">
                        <i class="bi bi-shield-check me-1"></i>
                        Tus datos se actualizarán al guardar.
                    </small>

                    <div class="d-flex gap-2 ms-auto">

                        <button type="button"
                                class="btn btn-cancelar rounded-pill px-4"
                                data-bs-dismiss="modal">
                            Cancelar
                        </button>

                        <button type="submit"
                                class="btn btn-uni rounded-pill px-4">
                            <i class="bi bi-check-lg me-1"></i>
                            Guardar Cambios
                        </button>

                    </div>

                </div>

            </form>

        </div>
    </div>
</div>


{{-- MODAL PARA EDITAR HORARIOS --}}
<div class="modal fade teacher-dashboard"
     id="editarHorariosModal"
     tabindex="-1"
     aria-labelledby="editarHorariosModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">

            <div class="modal-header-uni d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="eyebrow mb-1" id="editarHorariosModalLabel">
                        Editar Horarios y Grupos
                    </h4>

                    <p class="text-white-800 small mb-0">
                        Organiza tus materias, grupos y espacios asignados
                    </p>
                </div>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar"></button>
            </div>

            <form method="POST"
                action="{{ route('profesor.horarios.actualizar') }}"
                novalidate>

                @csrf
                @method('PATCH')

                <input type="hidden" name="horarios_present" value="1">
                <input type="hidden" name="formulario" value="horarios">

                <div class="modal-body p-4">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">
                                <i class="bi bi-calendar-week me-2 text-success"></i>
                                Mis Horarios y Grupos
                            </h5>

                            <p class="text-secondary small mb-0">
                                Modifica los existentes o agrega una nueva materia.
                            </p>
                        </div>

                        <button type="button"
                                class="btn btn-outline-success rounded-pill"
                                id="agregarHorario">
                            <i class="bi bi-plus-lg me-1"></i>
                            Nuevo Horario
                        </button>
                    </div>

                    <div id="listaHorarios">

    @foreach(old('horarios', $profesor->horarios) as $i => $horario)

        <div class="horario-form">

            <input type="hidden"
                   name="horarios[{{ $i }}][id]"
                   value="{{ old("horarios.$i.id", data_get($horario, 'id')) }}">

            {{-- RESUMEN COMPACTO --}}
            <div class="horario-resumen">

                <div class="horario-resumen-info">

                    <div class="horario-resumen-titulo">
                        <span class="numero-horario">{{ $i + 1 }}</span>.
                        <span class="resumen-materia">
                            {{ data_get($horario, 'materia', 'Nueva Materia') }}
                        </span>
                    </div>

                    <div class="horario-resumen-detalle">
                        <span class="resumen-dia">
                            {{ data_get($horario, 'dia', 'Sin Día') }}
                        </span>

                        <span>
                            Grupo:
                            <span class="resumen-grupo">
                                {{ data_get($horario, 'grupo', 'Sin Grupo') ?: 'Sin Grupo' }}
                            </span>
                        </span>

                        <span>
                            Aula:
                            <span class="resumen-aula">
                                {{ data_get($horario, 'aula', 'Sin Aula') ?: 'Sin Aula' }}
                            </span>
                        </span>
                    </div>

                </div>

                <div class="horario-resumen-horas">
                    <span class="resumen-inicio">
                        {{ data_get($horario, 'hora_inicio') ? \Illuminate\Support\Carbon::parse(data_get($horario, 'hora_inicio'))->format('H:i') : '--:--' }}
                    </span>
                    -
                    <span class="resumen-fin">
                        {{ data_get($horario, 'hora_fin') ? \Illuminate\Support\Carbon::parse(data_get($horario, 'hora_fin'))->format('H:i') : '--:--' }}
                    </span>
                </div>

                <div class="horario-acciones">

                    <button type="button"
                            class="btn btn-sm btn-outline-success rounded-pill editar-horario">
                        <i class="bi bi-pencil"></i>
                        Editar
                    </button>

                    <button type="button"
                            class="btn btn-sm btn-outline-danger rounded-pill quitar-horario">
                        <i class="bi bi-trash"></i>
                    </button>

                </div>

            </div>

            {{-- CAMPOS OCULTOS --}}
            <div class="horario-detalles">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Materia</label>
                        <input type="text"
                               name="horarios[{{ $i }}][materia]"
                               class="form-control campo-materia"
                               value="{{ old("horarios.$i.materia", data_get($horario, 'materia')) }}"
                               maxlength="255"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Día</label>

                        <select name="horarios[{{ $i }}][dia]"
                                class="form-select campo-dia"
                                required>
                            <option value="">Selecciona un día</option>

                            @foreach(['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'] as $dia)
                                <option value="{{ $dia }}"
                                    {{ old("horarios.$i.dia", data_get($horario, 'dia')) === $dia ? 'selected' : '' }}>
                                    {{ $dia }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Grupo</label>
                        <input type="text"
                               name="horarios[{{ $i }}][grupo]"
                               class="form-control campo-grupo"
                               value="{{ old("horarios.$i.grupo", data_get($horario, 'grupo')) }}"
                               maxlength="100"
                               placeholder="Ej. 10D, 3A, 5B"
                               pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]+">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Edificio</label>
                        <input type="text"
                               name="horarios[{{ $i }}][edificio]"
                               class="form-control"
                               value="{{ old("horarios.$i.edificio", data_get($horario, 'edificio')) }}"
                               maxlength="100">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Aula</label>
                        <input type="text"
                               name="horarios[{{ $i }}][aula]"
                               class="form-control campo-aula"
                               value="{{ old("horarios.$i.aula", data_get($horario, 'aula')) }}"
                               maxlength="100">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Hora Inicio</label>
                        <input type="time"
                               name="horarios[{{ $i }}][hora_inicio]"
                               class="form-control campo-inicio"
                               value="{{ old("horarios.$i.hora_inicio", data_get($horario, 'hora_inicio') ? \Illuminate\Support\Carbon::parse(data_get($horario, 'hora_inicio'))->format('H:i') : '') }}"
                               required>
                    </div>

<div class="col-md-4">
    <label class="form-label">Hora Fin</label>
    <input type="time"
           name="horarios[{{ $i }}][hora_fin]"
           class="form-control campo-fin"
           value="{{ old("horarios.$i.hora_fin", data_get($horario, 'hora_fin') ? \Illuminate\Support\Carbon::parse(data_get($horario, 'hora_fin'))->format('H:i') : '') }}"
           required>
</div>

<div class="col-12">
    <div class="error-empalme" style="display:none;"></div>
</div>                   

                    <div class="col-md-12 d-flex justify-content-end mt-2">
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary rounded-pill cerrar-edicion">
                            <i class="bi bi-chevron-up me-1"></i>
                            Contraer
                        </button>
                    </div>

                </div>
            </div>
        </div>
    @endforeach
</div>

                    <div id="sinHorarios"
                         class="alert alert-light border text-secondary small"
                         style="{{ count(old('horarios', $profesor->horarios)) ? 'display:none' : '' }}">

                        No hay horarios. Puedes agregar uno con el botón anterior.
                    </div>

                    <div class="alert alert-light border rounded-3 mt-4 mb-0 small">
                        <i class="bi bi-info-circle text-success me-2"></i>

                        Los cambios se aplicarán al guardar. Si quitas un horario
                        existente, se eliminará de tus asignaciones.
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-cancelar rounded-pill px-4"
                            data-bs-dismiss="modal">
                        Cancelar
                    </button>

                    <button type="submit"
                            class="btn btn-uni rounded-pill px-4">
                        <i class="bi bi-check-lg me-1"></i>
                        Guardar Horarios
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(
                "{{ asset('sw.js') }}"
            )
            .then(registration => {
                console.log(
                    'PWA registrada:',
                    registration.scope
                );
            })
            .catch(error => {
                console.error(
                    'Error al registrar PWA:',
                    error
                );
            });
        });
    }
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const lista = document.getElementById('listaHorarios');
    const botonAgregar = document.getElementById('agregarHorario');
    const sinHorarios = document.getElementById('sinHorarios');

    if (!lista || !botonAgregar || !sinHorarios) return;

    let siguienteIndice = {{ count(old('horarios', $profesor->horarios)) }};
    

    const modalBody = document.querySelector('#editarHorariosModal .modal-body');

    // Jornada laboral configurada para el profesor.
    const horaEntradaJornada = @json(
        $profesor->entrada
            ? \Illuminate\Support\Carbon::parse($profesor->entrada)->format('H:i')
            : null
    );

    const horaSalidaJornada = @json(
        $profesor->salida
            ? \Illuminate\Support\Carbon::parse($profesor->salida)->format('H:i')
            : null
    );

    function actualizarNumeros() {
        const tarjetas = lista.querySelectorAll('.horario-form');

        tarjetas.forEach((tarjeta, index) => {
            tarjeta.querySelector('.numero-horario').textContent = index + 1;
        });

        sinHorarios.style.display = tarjetas.length ? 'none' : 'block';
    }

    function contraerTodos(excepto = null) {
        lista.querySelectorAll('.horario-form').forEach(tarjeta => {
            if (tarjeta !== excepto) {
                tarjeta.classList.remove('expandido');
            }
        });
    }

    function expandir(tarjeta) {
        contraerTodos(tarjeta);
        tarjeta.classList.add('expandido');

        setTimeout(() => {
            tarjeta.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }, 100);
    }

    function actualizarResumen(tarjeta) {
        const materia = tarjeta.querySelector('.campo-materia')?.value || 'Nueva Materia';
        const dia = tarjeta.querySelector('.campo-dia')?.value || 'Sin Día';
        const grupo = tarjeta.querySelector('.campo-grupo')?.value || 'Sin Grupo';
        const aula = tarjeta.querySelector('.campo-aula')?.value || 'Sin Aula';
        const inicio = tarjeta.querySelector('.campo-inicio')?.value || '--:--';
        const fin = tarjeta.querySelector('.campo-fin')?.value || '--:--';

        tarjeta.querySelector('.resumen-materia').textContent = materia;
        tarjeta.querySelector('.resumen-dia').textContent = dia;
        tarjeta.querySelector('.resumen-grupo').textContent = grupo;
        tarjeta.querySelector('.resumen-aula').textContent = aula;
        tarjeta.querySelector('.resumen-inicio').textContent = inicio;
        tarjeta.querySelector('.resumen-fin').textContent = fin;
    }

    // Editar un horario existente.
    lista.addEventListener('click', function (evento) {

        const botonEditar = evento.target.closest('.editar-horario');
        const botonCerrar = evento.target.closest('.cerrar-edicion');
        const botonQuitar = evento.target.closest('.quitar-horario');

        if (botonEditar) {
            const tarjeta = botonEditar.closest('.horario-form');
            expandir(tarjeta);
        }

        if (botonCerrar) {
            const tarjeta = botonCerrar.closest('.horario-form');
            tarjeta.classList.remove('expandido');
            actualizarResumen(tarjeta);
        }

        if (botonQuitar) {
            const tarjeta = botonQuitar.closest('.horario-form');

            if (confirm('¿Deseas quitar este horario?')) {
                tarjeta.remove();
                actualizarNumeros();
            }
        }

    });

    // Crear un nuevo horario y enfocar automáticamente el formulario.
    botonAgregar.addEventListener('click', function () {

        const i = siguienteIndice++;

        contraerTodos();

        const tarjeta = document.createElement('div');
        tarjeta.className = 'horario-form nuevo expandido';

        tarjeta.innerHTML = `
            <input type="hidden" name="horarios[${i}][id]" value="">

            <div class="horario-resumen">

                <div class="horario-resumen-info">
                    <div class="horario-resumen-titulo">
                        <span class="numero-horario"></span>.
                        <span class="resumen-materia">Nueva Materia</span>
                    </div>

                    <div class="horario-resumen-detalle">
                        <span class="resumen-dia">Sin Día</span>
                        <span>Grupo: <span class="resumen-grupo">Sin Grupo</span></span>
                        <span>Aula: <span class="resumen-aula">Sin Aula</span></span>
                    </div>
                </div>

                <div class="horario-resumen-horas">
                    <span class="resumen-inicio">--:--</span> -
                    <span class="resumen-fin">--:--</span>
                </div>

            </div>

            <div class="horario-detalles">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Materia</label>
                        <input type="text"
                               name="horarios[${i}][materia]"
                               class="form-control campo-materia"
                               maxlength="255"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Día</label>
                        <select name="horarios[${i}][dia]"
                                class="form-select campo-dia"
                                required>
                            <option value="">Selecciona un día</option>
                            <option value="Lunes">Lunes</option>
                            <option value="Martes">Martes</option>
                            <option value="Miércoles">Miércoles</option>
                            <option value="Jueves">Jueves</option>
                            <option value="Viernes">Viernes</option>
                            <option value="Sábado">Sábado</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Grupo</label>
                        <input type="text"
                               name="horarios[${i}][grupo]"
                               class="form-control campo-grupo"
                               maxlength="100"
                               placeholder="Ej. 10D, 3A, 5B"
                               pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]+">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Edificio</label>
                        <input type="text"
                               name="horarios[${i}][edificio]"
                               class="form-control"
                               maxlength="100">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Aula</label>
                        <input type="text"
                               name="horarios[${i}][aula]"
                               class="form-control campo-aula"
                               maxlength="100">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Hora Inicio</label>
                        <input type="time"
                               name="horarios[${i}][hora_inicio]"
                               class="form-control campo-inicio"
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Hora Fin</label>
                        <input type="time"
                               name="horarios[${i}][hora_fin]"
                               class="form-control campo-fin"
                               required>
                    </div>

<div class="col-12">
    <div class="error-empalme" style="display:none;"></div>
</div>                  

                </div>

                <div class="text-end mt-3">
                    <button type="button"
                            class="btn btn-sm btn-outline-secondary rounded-pill cerrar-edicion">
                        <i class="bi bi-chevron-up me-1"></i>
                        Contraer
                    </button>
                </div>

            </div>
        `;

        lista.appendChild(tarjeta);

        actualizarNumeros();

        expandir(tarjeta);

        setTimeout(() => {
            tarjeta.querySelector('.campo-materia')?.focus();
        }, 450);


    });


// ============================================
// VALIDAR HORARIOS EMPALMADOS
// ============================================

const formularioHorarios = document.querySelector(
    '#editarHorariosModal form'
);

formularioHorarios?.addEventListener('submit', function (e) {

    const tarjetas = [...lista.querySelectorAll('.horario-form')];
    const horarios = [];

// Limpiar errores anteriores
tarjetas.forEach(tarjeta => {

    tarjeta.querySelectorAll('.is-invalid').forEach(campo => {
        campo.classList.remove('is-invalid');
    });

    const error = tarjeta.querySelector('.error-empalme');

    if (error) {
        error.textContent = '';
        error.style.display = 'none';
    }
});

    const convertirMinutos = hora => {
        const [horas, minutos] = hora.split(':').map(Number);
        return horas * 60 + minutos;
    };

    // Revisar que cada horario esté completo y sea válido
    for (const tarjeta of tarjetas) {

        const materia = tarjeta.querySelector('.campo-materia');
        const dia = tarjeta.querySelector('.campo-dia');
        const inicio = tarjeta.querySelector('.campo-inicio');
        const fin = tarjeta.querySelector('.campo-fin');
        const error = tarjeta.querySelector('.error-empalme');

        if (!materia.value.trim() || !dia.value || !inicio.value || !fin.value) {

            e.preventDefault();
            expandir(tarjeta);

            const campoVacio = [materia, dia, inicio, fin]
                .find(campo => !campo.value.trim());

            campoVacio?.classList.add('is-invalid');
            campoVacio?.focus();

            if (error) {
                error.textContent = 'Completa todos los campos obligatorios de este horario.';
                error.style.setProperty('display', 'block', 'important');
            }

            return;
        }

        const inicioMinutos = convertirMinutos(inicio.value);
        const finMinutos = convertirMinutos(fin.value);

        if (inicioMinutos >= finMinutos) {

            e.preventDefault();
            expandir(tarjeta);

            inicio.classList.add('is-invalid');
            fin.classList.add('is-invalid');

            if (error) {
                error.textContent = 'La hora de fin debe ser posterior a la hora de inicio.';
                error.style.setProperty('display', 'block', 'important');
            }

            fin.focus();
            return;
        }

        if (!horaEntradaJornada || !horaSalidaJornada) {

            e.preventDefault();
            expandir(tarjeta);

            inicio.classList.add('is-invalid');
            fin.classList.add('is-invalid');

            if (error) {
                error.textContent =
                    'No tienes configurada tu jornada laboral. Actualiza tu perfil antes de registrar horarios.';

                error.style.setProperty('display', 'block', 'important');
            }

            inicio.focus();
            return;
        }

        const entradaMinutos = convertirMinutos(horaEntradaJornada);
        const salidaMinutos = convertirMinutos(horaSalidaJornada);

        // El horario debe comenzar dentro de la jornada
        // y terminar antes o exactamente a la hora de salida.
        if (
            inicioMinutos < entradaMinutos ||
            finMinutos > salidaMinutos
        ) {

            e.preventDefault();

            expandir(tarjeta);

            inicio.classList.add('is-invalid');
            fin.classList.add('is-invalid');

            // Crear el contenedor del error si es un horario nuevo.
            let errorJornada = tarjeta.querySelector('.error-empalme');

            if (!errorJornada) {
                errorJornada = document.createElement('div');
                errorJornada.className = 'invalid-feedback error-empalme d-block';

                fin.closest('.col-md-4').appendChild(errorJornada);
            }

            errorJornada.textContent =
                `El horario debe estar dentro de tu jornada laboral: ${horaEntradaJornada} a ${horaSalidaJornada}.`;

            errorJornada.style.setProperty('display', 'block', 'important');

            inicio.focus();
            return;
        }

        horarios.push({
            tarjeta,
            materia: materia.value.trim(),
            dia: dia.value.normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim(),
            inicio: inicioMinutos,
            fin: finMinutos
        });
    }

    // Comparar los horarios entre sí
    for (let i = 0; i < horarios.length; i++) {

        for (let j = i + 1; j < horarios.length; j++) {

            const a = horarios[i];
            const b = horarios[j];

            // Solo comparar clases del mismo día
            if (a.dia !== b.dia) continue;

            // Detectar horarios empalmados
            if (a.inicio < b.fin && a.fin > b.inicio) {

                e.preventDefault();

// Marcar el horario que se está editando o agregando (b)
expandir(b.tarjeta);

const campoInicio = b.tarjeta.querySelector('.campo-inicio');
const campoFin = b.tarjeta.querySelector('.campo-fin');
const error = b.tarjeta.querySelector('.error-empalme');

campoInicio.classList.add('is-invalid');
campoFin.classList.add('is-invalid');

if (error) {
    error.textContent =
        'No puedes asignar este horario porque se empalma con "' +
        a.materia + '". Cambia la hora para evitar coincidir con otra clase.';

    error.style.setProperty('display', 'block', 'important');
}

campoInicio.focus();
return;
            }
        }
    }

});


    // Actualizar el resumen cuando se editen los campos.
    lista.addEventListener('input', function (evento) {
        const tarjeta = evento.target.closest('.horario-form');

        if (tarjeta) actualizarResumen(tarjeta);
    });

    lista.addEventListener('change', function (evento) {
        const tarjeta = evento.target.closest('.horario-form');

        if (tarjeta) actualizarResumen(tarjeta);
    });

    // Al abrir el modal, todos los horarios empiezan contraídos.
    const modal = document.getElementById('editarHorariosModal');

    modal?.addEventListener('show.bs.modal', function () {
        contraerTodos();
    });

    actualizarNumeros();

});
</script>

{{-- Reabrir el modal correspondiente si la validación falla --}}
@if($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.bootstrap) return;

            const formulario = @json(old('formulario'));

            const modalId = formulario === 'horarios'
                ? 'editarHorariosModal'
                : 'editarPerfilModal';

            const modal = document.getElementById(modalId);

            if (modal) {
                bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        });
    </script>
@endif

<script>
    // Actualiza las tarjetas cada minuto para reflejar la hora actual.
    setInterval(function () {
        window.location.reload();
    }, 60000);
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ELEMENTOS DEL PANEL
    const wrapper = document.getElementById('notificacionesWrapper');
    const toggle = document.getElementById('notificacionesToggle');
    const panel = document.getElementById('notificacionesPanel');
    const cerrar = document.getElementById('notificacionesCerrar');

    // Comprobar que existen los elementos
    if (!wrapper || !toggle || !panel) {
        console.error('No se encontraron los elementos de notificaciones.');
        return;
    }

    // ABRIR PANEL
    function abrirNotificaciones() {
        panel.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        toggle.setAttribute('aria-expanded', 'true');
    }

    // CERRAR PANEL
    function cerrarNotificaciones() {
        panel.hidden = true;
        panel.setAttribute('aria-hidden', 'true');
        toggle.setAttribute('aria-expanded', 'false');
    }

    // CLIC EN LA CAMPANA
    toggle.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();

        if (panel.hidden) {
            abrirNotificaciones();
        } else {
            cerrarNotificaciones();
        }
    });

    // CLIC EN LA X
    if (cerrar) {
        cerrar.addEventListener('click', function (event) {
            event.preventDefault();
            cerrarNotificaciones();
        });
    }

    // CLIC FUERA DEL PANEL
    document.addEventListener('click', function (event) {
        if (!wrapper.contains(event.target)) {
            cerrarNotificaciones();
        }
    });

    // CERRAR CON ESCAPE
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            cerrarNotificaciones();
        }
    });

});
</script>

{{-- Leaflet: mapa de ubicación del profesor --}}
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // 1. CONFIGURACIÓN GENERAL
    // ==========================================

    const contenedorMapa = document.getElementById('mapaProfesor');

    if (!contenedorMapa || typeof L === 'undefined') {
        console.error('No se pudo inicializar Leaflet.');
        return;
    }

    const UTP = [19.058474, -98.151620];
    const RADIO_MAXIMO = 200;
    const INTERVALO_ACTUALIZACION = 10000;

    const urlActivar = @json(route('profesor.ubicacion.activar'));
    const urlActualizar = @json(route('profesor.ubicacion.actualizar'));
    const urlDetener = @json(route('profesor.ubicacion.detener'));
    const urlEstado = @json(route('profesor.ubicacion.estado'));

    const csrf = document.querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    const botonActivar = document.getElementById('btnActivarUbicacion');
    const botonDetener = document.getElementById('btnDetenerUbicacion');
    const estado = document.getElementById('estadoUbicacion');
    const distancia = document.getElementById('distanciaUTP');

    if (!botonActivar || !botonDetener || !estado || !distancia) {
        console.error('No se encontraron los controles de ubicación.');
        return;
    }

    let seguimientoId = null;
    let marcadorProfesor = null;
    let ultimaActualizacion = 0;
    let enviando = false;

    // ==========================================
    // 2. INICIALIZAR MAPA
    // ==========================================

    const mapa = L.map('mapaProfesor').setView(UTP, 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(mapa);

    L.marker(UTP)
        .addTo(mapa)
        .bindPopup('<strong>Universidad Tecnológica de Puebla</strong>');

    L.circle(UTP, {
        radius: RADIO_MAXIMO,
        color: '#6f7e49',
        fillColor: '#9caf72',
        fillOpacity: 0.12,
        weight: 2
    }).addTo(mapa)
      .bindPopup(`Zona de seguimiento: ${RADIO_MAXIMO} metros`);

    // ==========================================
    // 3. CALCULAR DISTANCIA
    // ==========================================

    function calcularDistancia(lat1, lon1, lat2, lon2) {

        const radioTierra = 6371000;

        const rad = valor => valor * Math.PI / 180;

        const dLat = rad(lat2 - lat1);
        const dLon = rad(lon2 - lon1);

        const a =
            Math.sin(dLat / 2) ** 2 +
            Math.cos(rad(lat1)) *
            Math.cos(rad(lat2)) *
            Math.sin(dLon / 2) ** 2;

        return radioTierra * 2 *
            Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function mostrarDistancia(metros) {

        if (metros === null || metros === undefined ||
            !Number.isFinite(Number(metros))) {
            distancia.textContent = 'Sin Información';
            return;
        }

        distancia.textContent = metros >= 1000
            ? (metros / 1000).toFixed(2) + ' km'
            : Math.round(metros) + ' m';
    }

    // ==========================================
    // 4. COMUNICACIÓN CON LARAVEL
    // ==========================================

    async function solicitar(url, datos = {}) {

        const respuesta = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(datos)
        });

        let resultado = {};

        try {
            resultado = await respuesta.json();
        } catch (error) {
            resultado = {};
        }

        if (!respuesta.ok) {
            throw new Error(
                resultado.message || 'Error al actualizar la ubicación.'
            );
        }

        return resultado;
    }

    // ==========================================
    // 5. ACTUALIZAR ESTADO GEOGRÁFICO
    // ==========================================

    function mostrarEstado(valor) {

        const etiquetas = {
            en_universidad: 'En Universidad',
            cerca: 'Cerca de Universidad',
            por_llegar: 'Por Llegar',
            fuera_zona: 'Fuera de Rango',
            sin_ubicacion: 'Sin Información',
            ubicacion_no_disponible: 'Ubicación No Disponible'
        };

        estado.textContent =
            etiquetas[valor] || 'Ubicación No Disponible';
    }

    // ==========================================
    // 6. ACTUALIZAR ESTATUS LABORAL AUTOMÁTICO
    // ==========================================

    function actualizarEstatusAutomatico(resultado) {

        if (!resultado.estatus_automatico_codigo) {
            return;
        }

        const badge = document.getElementById('estatusAutomatico');
        const campo = document.getElementById('estatusAutomaticoTexto');

        const clases = {
            en_clase: 'bg-warning-subtle text-warning',
            disponible: 'bg-success-subtle text-success',
            fuera_zona: 'bg-danger-subtle text-danger',
            no_disponible: 'bg-danger-subtle text-danger',
            ubicacion_no_disponible: 'bg-secondary-subtle text-secondary'
        };

        const codigo = resultado.estatus_automatico_codigo;

        const texto = resultado.estatus_automatico ||
            'Ubicación No Disponible';

        if (badge) {

            badge.className =
                'badge rounded-pill px-3 py-2 ' +
                (clases[codigo] || clases.ubicacion_no_disponible);

            badge.innerHTML =
                '<i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>';

            badge.appendChild(document.createTextNode(texto));
        }

        if (campo) {
            campo.value = texto;
        }
    }

    // ==========================================
    // 7. ACTUALIZAR MARCADOR DEL PROFESOR
    // ==========================================

    function actualizarMarcador(lat, lon) {

        const posicion = [lat, lon];

        if (!marcadorProfesor) {

            marcadorProfesor = L.marker(posicion)
                .addTo(mapa)
                .bindPopup('Ubicación aproximada del profesor.');

        } else {

            marcadorProfesor.setLatLng(posicion);
        }

        mapa.setView(posicion, 16);
    }

    function eliminarMarcador() {

        if (marcadorProfesor) {
            mapa.removeLayer(marcadorProfesor);
            marcadorProfesor = null;
        }
    }

    // ==========================================
    // 8. PROCESAR UBICACIÓN GPS
    // ==========================================

    async function procesarUbicacion(posicion) {

        const lat = posicion.coords.latitude;
        const lon = posicion.coords.longitude;
        const precision = posicion.coords.accuracy;

        const metros = calcularDistancia(
            lat,
            lon,
            UTP[0],
            UTP[1]
        );

        // Mostrar distancia en pantalla.
        mostrarDistancia(metros);

        // Evitar actualizaciones demasiado frecuentes.
        const ahora = Date.now();

        if (
            ahora - ultimaActualizacion < INTERVALO_ACTUALIZACION ||
            enviando
        ) {
            return;
        }

        ultimaActualizacion = ahora;
        enviando = true;

        try {

            const resultado = await solicitar(urlActualizar, {
                latitud: lat,
                longitud: lon,
                precision: precision
            });

            // Actualizar estatus laboral.
            actualizarEstatusAutomatico(resultado);

            // Actualizar estado geográfico.
            if (resultado.estatus_geografico) {
                mostrarEstado(resultado.estatus_geografico);
            }

            // Mostrar marcador solamente dentro de 200 metros.
            if (metros <= RADIO_MAXIMO) {

                actualizarMarcador(lat, lon);

            } else {

                eliminarMarcador();
            }

        } catch (error) {

            console.error('Error al actualizar GPS:', error);

            estado.textContent = error.message;

        } finally {

            enviando = false;
        }
    }

    // ==========================================
    // 9. ERRORES DEL GPS
    // ==========================================

    function errorUbicacion(error) {

        const mensajes = {
            1: 'Debes permitir el acceso al GPS.',
            2: 'No se pudo obtener tu ubicación.',
            3: 'Se agotó el tiempo de espera del GPS.'
        };

        estado.textContent =
            mensajes[error.code] || 'Error al obtener ubicación GPS.';

        console.error('Error de geolocalización:', error.message);
    }

    // ==========================================
    // 10. ACTIVAR SEGUIMIENTO GPS
    // ==========================================

    function iniciarSeguimiento() {

        if (!navigator.geolocation || seguimientoId !== null) {
            return;
        }

        ultimaActualizacion = 0;

        seguimientoId = navigator.geolocation.watchPosition(
            procesarUbicacion,
            errorUbicacion,
            {
                enableHighAccuracy: true,
                maximumAge: 5000,
                timeout: 15000
            }
        );

        botonActivar.disabled = true;
        botonDetener.disabled = false;

        estado.textContent = 'GPS Activado';
    }

    // ==========================================
    // 11. BOTÓN ACTIVAR
    // ==========================================

    botonActivar.addEventListener('click', async function () {

        if (!navigator.geolocation) {

            estado.textContent = 'Tu dispositivo no admite geolocalización.';
            return;
        }

        if (!window.isSecureContext) {

            estado.textContent = 'Se requiere HTTPS o localhost.';
            return;
        }

        botonActivar.disabled = true;

        estado.textContent = 'Activando GPS...';

        try {

            await solicitar(urlActivar);

            iniciarSeguimiento();

            setTimeout(() => mapa.invalidateSize(), 250);

        } catch (error) {

            estado.textContent = error.message;

            botonActivar.disabled = false;
        }
    });

    // ==========================================
    // 12. BOTÓN DETENER
    // ==========================================

    botonDetener.addEventListener('click', async function () {

        botonDetener.disabled = true;

        try {

            await solicitar(urlDetener);

            if (seguimientoId !== null) {

                navigator.geolocation.clearWatch(seguimientoId);
                seguimientoId = null;
            }

            enviando = false;
            ultimaActualizacion = 0;

            estado.textContent = 'GPS Apagado';

            botonActivar.disabled = false;

            eliminarMarcador();

            distancia.textContent = 'Sin Información';

        } catch (error) {

            estado.textContent = error.message;

            botonDetener.disabled = false;
        }
    });

    // ==========================================
    // 13. RECUPERAR ESTADO AL ABRIR EL PANEL
    // ==========================================

    async function recuperarSeguimiento() {

        try {

            const respuesta = await fetch(urlEstado, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!respuesta.ok) {
                throw new Error('No se pudo consultar el estado del GPS.');
            }

            const datos = await respuesta.json();

            // Recuperar estatus laboral.
            actualizarEstatusAutomatico(datos);

            // Recuperar estado geográfico.
            if (datos.estatus_geografico) {
                mostrarEstado(datos.estatus_geografico);
            }

            // Recuperar distancia, si el servidor la proporciona.
if (datos.distancia_utp !== null &&
    datos.distancia_utp !== undefined) {

    mostrarDistancia(Number(datos.distancia_utp));
}

if (
    datos.seguimiento_activo &&
    datos.latitud !== null &&
    datos.longitud !== null
) {
    actualizarMarcador(
        Number(datos.latitud),
        Number(datos.longitud)
    );
} else {
    eliminarMarcador();
}

            if (datos.seguimiento_activo) {

                iniciarSeguimiento();

            } else {

                botonActivar.disabled = false;
                botonDetener.disabled = true;

                if (!datos.estatus_geografico) {
                    estado.textContent = 'GPS Apagado';
                }
            }

        } catch (error) {

            console.error('Error al recuperar seguimiento:', error);

            estado.textContent = 'No se pudo consultar el GPS.';
        }
    }

    // ==========================================
    // 14. INICIALIZACIÓN FINAL
    // ==========================================

    recuperarSeguimiento();

    setTimeout(() => {
        mapa.invalidateSize();
    }, 300);

});
</script>


@endsection