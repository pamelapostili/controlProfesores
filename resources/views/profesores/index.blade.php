
@extends('layouts.app')

@section('title', 'Directorio de profesores')

@section('content')

<div class="pagina-profesores">
    <div class="contenido-profesores">

        {{-- ENCABEZADO --}}
        <section class="profesores-hero mb-4">
            <div class="hero-content">
                <div class="hero-info">
                    <span class="hero-tag">
                        <i class="bi bi-mortarboard-fill"></i>
                        DIRECTORIO UNIVERSITARIO
                    </span>

                    <h1>Encuentra a tu profesor</h1>

                    <p>
                        Consulta la disponibilidad, ubicación, horarios
                        y datos de contacto de tus profesores.
                    </p>
                </div>

                <div class="hero-stats">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div>
                            <strong id="totalProfesores">
                                {{ $profesores->count() }}
                            </strong>
                            <span>Profesores</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="bi bi-calendar-week"></i>
                        </div>
                        <div>
                            <strong id="totalHorarios">
                                {{ $profesores->sum(fn($p) => $p->horarios->count()) }}
                            </strong>
                            <span>Horarios</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hero-decoration">
                <i class="bi bi-mortarboard"></i>
            </div>
        </section>

        {{-- BUSCADOR --}}
        <section class="search-panel mb-4">
            <div class="search-heading">
                <div>
                    <h5>Directorio de profesores</h5>
                    <p>Encuentra rápidamente la información que necesitas.</p>
                </div>

                <span class="directory-label">
                    <i class="bi bi-broadcast"></i>
                    Consulta en tiempo real
                </span>
            </div>

            <form id="formBusqueda">
                <div class="row g-3">
                    <div class="col-lg">
                        <div class="search-input">
                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="buscarProfesor"
                                placeholder="Buscar por nombre, departamento, edificio o correo..."
                                autocomplete="off"
                            >
                        </div>
                    </div>

                    <div class="col-lg-3">
                        <div class="filter-input">
                            <i class="bi bi-funnel"></i>

                            <select id="filtrarEstatus">
                                <option value="">Todos los estatus</option>

                                @foreach($estatuses as $key => $label)
                                    <option value="{{ $key }}">
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-auto">
                        <button
                            type="button"
                            id="limpiarBusqueda"
                            class="clear-button"
                            title="Limpiar filtros"
                        >
                            <i class="bi bi-arrow-counterclockwise"></i>
                            Limpiar
                        </button>
                    </div>
                </div>
            </form>
        </section>

        {{-- RESULTADOS --}}
        <div class="results-heading">
            <div>
                <h5>Profesores registrados</h5>
                <p>Información académica y disponibilidad.</p>
            </div>

            <span class="results-indicator">
                <i class="bi bi-grid-fill"></i>
                Directorio
            </span>
        </div>

        <div class="row g-4" id="listaProfesores">

            @forelse($profesores as $profesor)

                <div
                    class="col-md-6 col-xl-4 tarjeta-profesor"
                    data-estatus="{{ $profesor->estatus }}"
                    data-search="{{ \Illuminate\Support\Str::lower(
                        $profesor->nombre . ' ' .
                        $profesor->departamento . ' ' .
                        $profesor->ubicacion . ' ' .
                        $profesor->email
                    ) }}"
                    data-horarios="{{ $profesor->horarios->count() }}"
                >

                    <article class="teacher-card h-100">

<<<<<<< HEAD
                        <div class="card-top">
                            <div class="d-flex gap-3 align-items-center">

                                {{-- Fotografía --}}
                                @if($profesor->foto)
                                    <img
                                        src="{{ asset('storage/' . $profesor->foto) }}"
                                        class="avatar"
                                        alt="Foto de {{ $profesor->nombre }}"
                                        loading="lazy"
                                    >
                                @else
                                    <div class="avatar avatar-placeholder">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                @endif

                                {{-- Nombre y departamento --}}
                                <div>
                                    <div class="teacher-name">
                                        {{ $profesor->nombre }}
                                    </div>

                                    <div class="department" style="color: #6f7e49">
                                        {{ $profesor->departamento }}
                                    </div>
                                </div>
                            </div>

                            {{-- Ubicación --}}
                            <div class="location mt-4">
                                <i class="bi bi-geo-alt-fill"
                                   style="color:#6f7e49"></i>
                                {{ $profesor->ubicacion }}
                            </div>

                            {{-- Correo --}}
                            <div class="location mt-2">
                                <i class="bi bi-envelope"></i>
                                {{ $profesor->email }}
                            </div>
                        </div>

                        {{-- Horario laboral --}}
                        <div class="meta-row">
                            <div class="row">
                                <div class="col-6 border-end">
                                    <div class="meta-label">Entrada</div>
                                    <div class="meta-value">
{{ $profesor->entrada ? \Carbon\Carbon::parse($profesor->entrada)->format('H:i') : 'No disponible' }}                                    </div>
                                </div>

                                <div class="col-6 ps-3">
                                    <div class="meta-label">Salida</div>
                                    <div class="meta-value">
                                        {{ $profesor->salida ? \Carbon\Carbon::parse($profesor->salida)->format('H:i') : 'No disponible' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Acciones --}}
                        <div class="card-actions">
                            <span class="small text-secondary">
                                <i class="bi bi-calendar3"></i>
                                {{ $profesor->horarios->count() }}
                                {{ $profesor->horarios->count() === 1 ? 'horario disponible' : 'horarios disponibles' }}
=======
                        {{-- ESTATUS --}}
                        <div class="teacher-header">
                            <span class="status-pill {{ $profesor->estatus_class }}">
                                <span class="status-dot"></span>
                                {{ $profesor->estatus_label }}
>>>>>>> miparte
                            </span>

                            <span class="teacher-id">
                                <i class="bi bi-person-badge"></i>
                                Profesor
                            </span>
                        </div>

                        {{-- PERFIL --}}
                        <div class="teacher-profile">

                            @if($profesor->foto)
                                <img
                                    src="{{ asset('storage/' . $profesor->foto) }}"
                                    class="avatar"
                                    alt="Foto de {{ $profesor->nombre }}"
                                    loading="lazy"
                                >
                            @else
                                <div class="avatar avatar-placeholder">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                            @endif

                            <div class="teacher-information">
                                <h3 class="teacher-name">
                                    {{ $profesor->nombre }}
                                </h3>

                                <span class="department">
                                    {{ $profesor->departamento }}
                                </span>
                            </div>
                        </div>

                        <div class="teacher-divider"></div>

                        {{-- INFORMACIÓN --}}
                        <div class="teacher-details">

                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="bi bi-geo-alt-fill"></i>
                                </div>

                                <div>
                                    <span>Ubicación</span>
                                    <strong>
                                        {{ $profesor->ubicacion ?: 'No disponible' }}
                                    </strong>
                                </div>
                            </div>

                            <div class="detail-item">
                                <div class="detail-icon">
                                    <i class="bi bi-envelope-fill"></i>
                                </div>

                                <div class="email-detail">
                                    <span>Correo electrónico</span>
                                    <strong title="{{ $profesor->email }}">
                                        {{ $profesor->email ?: 'No disponible' }}
                                    </strong>
                                </div>
                            </div>

                        </div>

                        {{-- HORARIO LABORAL --}}
                        <div class="schedule-section">
                            <div class="schedule-heading">
                                <i class="bi bi-clock"></i>
                                Horario laboral
                            </div>

                            <div class="schedule-grid">
                                <div class="schedule-box">
                                    <span>ENTRADA</span>
                                    <strong>
                                        {{ $profesor->entrada?->format('H:i') ?? '--:--' }}
                                    </strong>
                                </div>

                                <div class="schedule-arrow">
                                    <i class="bi bi-arrow-right"></i>
                                </div>

                                <div class="schedule-box">
                                    <span>SALIDA</span>
                                    <strong>
                                        {{ $profesor->salida?->format('H:i') ?? '--:--' }}
                                    </strong>
                                </div>
                            </div>
                        </div>

                        {{-- PIE DE TARJETA --}}
                        <div class="card-footer-custom">

                            <div class="schedule-count">
                                <i class="bi bi-calendar-check"></i>

                                <span>
                                    {{ $profesor->horarios->count() }}
                                    {{ $profesor->horarios->count() === 1
                                        ? 'horario disponible'
                                        : 'horarios disponibles' }}
                                </span>
                            </div>

                            <div class="card-actions">

                                <a
                                    href="mailto:{{ $profesor->email }}"
                                    class="action-button email-button"
                                    title="Enviar correo"
                                    aria-label="Enviar correo a {{ $profesor->nombre }}"
                                >
                                    <i class="bi bi-envelope"></i>
                                </a>

                                <a
                                    href="{{ route('profesores.show', $profesor) }}"
                                    class="action-button details-button"
                                    title="Ver detalles"
                                    aria-label="Ver detalles de {{ $profesor->nombre }}"
                                >
                                    Ver perfil
                                    <i class="bi bi-arrow-up-right"></i>
                                </a>

                            </div>
                        </div>

                    </article>
                </div>

            @empty

                <div class="col-12">
                    <div class="empty-state">
                        <i class="bi bi-people"></i>
                        <h3>No hay profesores registrados</h3>
                        <p>Cuando se registren profesores, aparecerán aquí.</p>
                    </div>
                </div>

            @endforelse

            {{-- SIN RESULTADOS --}}
            <div class="col-12 d-none" id="mensajeSinResultados">
                <div class="empty-state">
                    <i class="bi bi-search"></i>
                    <h3>No encontramos profesores</h3>
                    <p>Intenta otra búsqueda o cambia el estatus seleccionado.</p>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- ESTILOS --}}
<style>
.pagina-profesores {
    --olive: #6f7e49;
    --olive-dark: #566438;
    --olive-light: #eef1e7;
    --text: #263126;
    --muted: #849087;
    --border: #e9ede7;

    padding: 28px 0 50px;
    background: #f7f8f5;
    min-height: 100vh;
}

.contenido-profesores {
    max-width: 1450px;
    padding: 0 25px;
    margin: auto;
}

/* HERO */

.profesores-hero {
    position: relative;
    overflow: hidden;
    padding: 38px;
    border-radius: 22px;
    color: white;
    background: linear-gradient(120deg, #566438, #7f9056);
    box-shadow: 0 12px 30px rgba(75, 93, 53, .13);
}

.hero-content {
    position: relative;
    z-index: 2;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 30px;
}

.hero-tag {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
    color: #e0e9cd;
}

.hero-info h1 {
    margin: 15px 0 10px;
    font-size: clamp(27px, 4vw, 38px);
    font-weight: 800;
    letter-spacing: -.8px;
}

.hero-info p {
    max-width: 540px;
    margin: 0;
    color: #e5eadc;
    font-size: 14px;
    line-height: 1.7;
}

.hero-stats {
    display: flex;
    gap: 12px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 145px;
    padding: 17px;
    border-radius: 15px;
    background: rgba(255,255,255,.13);
    border: 1px solid rgba(255,255,255,.16);
    backdrop-filter: blur(8px);
}

.stat-icon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(255,255,255,.18);
    font-size: 19px;
}

.stat-card strong,
.stat-card span {
    display: block;
}

.stat-card strong {
    font-size: 23px;
    line-height: 1.2;
}

.stat-card span {
    margin-top: 4px;
    font-size: 11px;
    color: #e5eadc;
}

.hero-decoration {
    position: absolute;
    right: 280px;
    bottom: -65px;
    font-size: 190px;
    color: rgba(255,255,255,.045);
}

/* BUSCADOR */

.search-panel {
    padding: 25px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: 0 5px 20px rgba(35,50,30,.035);
}

.search-heading,
.results-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.search-heading h5,
.results-heading h5 {
    color: var(--text);
    font-size: 17px;
    font-weight: 750;
    margin: 0 0 5px;
}

.search-heading p,
.results-heading p {
    color: var(--muted);
    font-size: 12px;
    margin: 0;
}

.directory-label,
.results-indicator {
    padding: 8px 12px;
    border-radius: 8px;
    background: var(--olive-light);
    color: var(--olive-dark);
    font-size: 11px;
    font-weight: 700;
}

.directory-label i {
    margin-right: 5px;
}

.search-input,
.filter-input {
    height: 48px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 15px;
    border: 1px solid var(--border);
    border-radius: 11px;
    background: #fafbf9;
    transition: .2s;
}

.search-input:focus-within,
.filter-input:focus-within {
    border-color: var(--olive);
    box-shadow: 0 0 0 3px rgba(111,126,73,.10);
}

.search-input i,
.filter-input i {
    color: var(--olive);
}

.search-input input,
.filter-input select {
    width: 100%;
    height: 100%;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--text);
    font-size: 12px;
}

.filter-input select {
    cursor: pointer;
}

.clear-button {
    height: 48px;
    padding: 0 17px;
    border: 1px solid var(--border);
    border-radius: 11px;
    background: white;
    color: #697469;
    font-size: 12px;
    font-weight: 650;
    transition: .2s;
}

.clear-button:hover {
    color: white;
    background: var(--olive);
    border-color: var(--olive);
}

/* RESULTADOS */

.results-heading {
    margin: 30px 0 18px;
}

.results-indicator i {
    margin-right: 5px;
}

/* TARJETAS */

.teacher-card {
    position: relative;
    display: flex;
    flex-direction: column;
    padding: 22px;
    overflow: hidden;
    border: 1px solid #e9ede6;
    border-radius: 19px;
    background: white;
    box-shadow: 0 4px 16px rgba(40,55,35,.035);
    transition: transform .25s, box-shadow .25s, border-color .25s;
}

.teacher-card:hover {
    transform: translateY(-5px);
    border-color: #d9e1cb;
    box-shadow: 0 13px 28px rgba(40,55,35,.09);
}

.teacher-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 10px;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 11px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 750;
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
}

.teacher-id {
    color: #a0aaa0;
    font-size: 10px;
    font-weight: 600;
}

.teacher-profile {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

.avatar {
    flex-shrink: 0;
    width: 66px;
    height: 66px;
    object-fit: cover;
    border-radius: 17px;
    border: 3px solid #eef1e8;
}

.avatar-placeholder {
    display: grid;
    place-items: center;
    background: var(--olive-light);
    color: var(--olive);
    font-size: 30px;
}

.teacher-information {
    min-width: 0;
}

.teacher-name {
    margin: 0 0 6px;
    color: #263126;
    font-size: 15px;
    font-weight: 800;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.department {
    display: inline-block;
    color: var(--olive);
    font-size: 11px;
    font-weight: 700;
}

.teacher-divider {
    height: 1px;
    margin: 21px 0;
    background: var(--border);
}

/* DATOS */

.teacher-details {
    display: flex;
    flex-direction: column;
    gap: 17px;
    margin-bottom: 21px;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.detail-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--olive-light);
    color: var(--olive);
    font-size: 15px;
}

.detail-item span,
.detail-item strong {
    display: block;
}

.detail-item span {
    margin-bottom: 4px;
    color: #9aa39b;
    font-size: 10px;
    font-weight: 650;
}

.detail-item strong {
    max-width: 100%;
    color: #455044;
    font-size: 11px;
    font-weight: 650;
    overflow-wrap: anywhere;
}

.email-detail {
    min-width: 0;
}

/* HORARIOS */

.schedule-section {
    padding: 15px;
    margin-top: auto;
    border-radius: 13px;
    background: #f7f8f5;
}

.schedule-heading {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 13px;
    color: #65734a;
    font-size: 11px;
    font-weight: 750;
}

.schedule-grid {
    display: grid;
    grid-template-columns: 1fr 25px 1fr;
    align-items: center;
    gap: 8px;
}

.schedule-box {
    padding: 11px;
    border: 1px solid #e9ede6;
    border-radius: 9px;
    background: white;
}

.schedule-box span {
    display: block;
    margin-bottom: 5px;
    color: #a0aaa0;
    font-size: 9px;
    font-weight: 750;
    letter-spacing: .7px;
}

.schedule-box strong {
    color: #34402e;
    font-size: 17px;
    font-weight: 800;
}

.schedule-arrow {
    text-align: center;
    color: #a1ae8a;
}

/* PIE Y ACCIONES */

.card-footer-custom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    padding-top: 18px;
    margin-top: 17px;
    border-top: 1px solid var(--border);
}

.schedule-count {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #829080;
    font-size: 10px;
    font-weight: 650;
}

.schedule-count i {
    color: var(--olive);
    font-size: 14px;
}

.card-actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.action-button {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    height: 36px;
    padding: 0 11px;
    border-radius: 9px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    transition: .2s;
}

.email-button {
    width: 36px;
    padding: 0;
    color: var(--olive);
    background: var(--olive-light);
}

.email-button:hover {
    color: white;
    background: var(--olive);
}

.details-button {
    color: white;
    background: var(--olive);
}

.details-button:hover {
    color: white;
    background: var(--olive-dark);
}

/* ESTADOS VACÍOS */

.empty-state {
    padding: 55px 20px;
    text-align: center;
    border: 1px dashed #dce3d6;
    border-radius: 18px;
    background: white;
}

.empty-state > i {
    color: #a3af8e;
    font-size: 42px;
}

.empty-state h3 {
    margin: 15px 0 7px;
    color: var(--text);
    font-size: 18px;
    font-weight: 750;
}

.empty-state p {
    color: var(--muted);
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 991px) {
    .hero-content {
        align-items: flex-start;
        flex-direction: column;
    }

    .hero-stats {
        width: 100%;
    }

    .stat-card {
        flex: 1;
    }

    .hero-decoration {
        right: 10px;
    }
}

@media(max-width: 575px) {
    .pagina-profesores {
        padding-top: 15px;
    }

    .contenido-profesores {
        padding: 0 13px;
    }

    .profesores-hero {
        padding: 25px 20px;
        border-radius: 17px;
    }

    .hero-info h1 {
        font-size: 27px;
    }

    .hero-stats {
        gap: 8px;
    }

    .stat-card {
        min-width: 0;
        padding: 12px 9px;
        gap: 8px;
    }

    .stat-icon {
        width: 33px;
        height: 33px;
        font-size: 15px;
    }

    .search-panel {
        padding: 18px;
    }

    .directory-label {
        display: none;
    }

    .search-heading {
        margin-bottom: 16px;
    }

    .results-indicator {
        display: none;
    }

    .teacher-card {
        padding: 19px;
    }
}
</style>

{{-- BÚSQUEDA EN TIEMPO REAL --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const buscador = document.getElementById('buscarProfesor');
    const filtroEstatus = document.getElementById('filtrarEstatus');
    const botonLimpiar = document.getElementById('limpiarBusqueda');
    const formulario = document.getElementById('formBusqueda');

    const tarjetas = document.querySelectorAll('.tarjeta-profesor');
    const contadorProfesores = document.getElementById('totalProfesores');
    const contadorHorarios = document.getElementById('totalHorarios');
    const mensajeSinResultados = document.getElementById('mensajeSinResultados');

    function filtrarProfesores() {

        const texto = buscador.value.trim().toLocaleLowerCase('es');
        const estatusSeleccionado = filtroEstatus.value;

        let profesoresVisibles = 0;
        let horariosVisibles = 0;

        tarjetas.forEach(function (tarjeta) {

            const contenido = (tarjeta.dataset.search || '')
                .toLocaleLowerCase('es');

            const estatus = tarjeta.dataset.estatus || '';
            const cantidadHorarios = Number(tarjeta.dataset.horarios || 0);

            const coincideTexto = contenido.includes(texto);

            const coincideEstatus =
                estatusSeleccionado === '' ||
                estatus === estatusSeleccionado;

            const mostrar = coincideTexto && coincideEstatus;

            tarjeta.classList.toggle('d-none', !mostrar);

            if (mostrar) {
                profesoresVisibles++;
                horariosVisibles += cantidadHorarios;
            }
        });

        contadorProfesores.textContent = profesoresVisibles;
        contadorHorarios.textContent = horariosVisibles;

        mensajeSinResultados.classList.toggle(
            'd-none',
            profesoresVisibles > 0 || tarjetas.length === 0
        );
    }

    buscador.addEventListener('input', filtrarProfesores);
    filtroEstatus.addEventListener('change', filtrarProfesores);

    formulario.addEventListener('submit', function (e) {
        e.preventDefault();
        filtrarProfesores();
    });

    botonLimpiar.addEventListener('click', function () {
        buscador.value = '';
        filtroEstatus.value = '';

        filtrarProfesores();
        buscador.focus();
    });

    filtrarProfesores();
});
</script>

@endsection
