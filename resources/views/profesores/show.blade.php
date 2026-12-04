@extends('layouts.app')

@section('title', $profesor->nombre)

@section('content')
@php
    $diasSemana = [
        'lunes'     => 'Lunes',
        'martes'    => 'Martes',
        'miercoles' => 'Miércoles',
        'jueves'    => 'Jueves',
        'viernes'   => 'Viernes',
        'sabado'    => 'Sábado',
    ];

    $normalizarDia = function ($dia) {
        $limpio = \Illuminate\Support\Str::of((string) $dia)
            ->lower()
            ->ascii()
            ->trim()
            ->toString();

        return match ($limpio) {
            'lun', 'lunes' => 'lunes',
            'mar', 'martes' => 'martes',
            'mie', 'mier', 'miercoles' => 'miercoles',
            'jue', 'jueves' => 'jueves',
            'vie', 'viernes' => 'viernes',
            'sab', 'sabado' => 'sabado',
            default => $limpio,
        };
    };

    $horariosPorDia = collect($diasSemana)->mapWithKeys(fn ($label, $key) => [$key => collect()]);

    foreach ($profesor->horarios as $horario) {
        $claveDia = $normalizarDia($horario->dia ?? '');
        if ($horariosPorDia->has($claveDia)) {
            $horariosPorDia[$claveDia]->push($horario);
        }
    }

    $horariosPorDia = $horariosPorDia->map(function ($items) {
        return $items->sortBy(fn ($item) => $item->hora_inicio ?? '99:99:99')->values();
    });
@endphp

<div class="pagina-profesores">
    <div class="contenido-profesores">

        {{-- Navegación --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <a href="{{ route('profesores.index') }}"
               class="volver-profesores">
                <i class="bi bi-arrow-left"></i>
                Volver
            </a>
        </div>

        {{-- Encabezado del perfil --}}
        <section class="perfil-profesor mb-4">
            <div class="perfil-fondo"></div>

            <div class="perfil-contenido">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center gap-4 flex-wrap">

                            {{-- Fotografía --}}
                            @if($profesor->foto)
                                <img
                                    src="{{ asset('storage/' . $profesor->foto) }}"
                                    alt="Fotografía de {{ $profesor->nombre }}"
                                    class="detail-avatar"
                                >
                            @else
                                <div class="detail-avatar detail-avatar-placeholder">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                            @endif

                            {{-- Datos principales --}}
                            <div class="perfil-identidad">
                                <span class="perfil-etiqueta">
                                    <i class="bi bi-mortarboard-fill"></i>
                                    Información Académica del Profesor
                                </span>

                                <h1>{{ $profesor->nombre }}</h1>

                                <p class="perfil-departamento">
                                    <i class="bi bi-building"></i>
                                    {{ $profesor->departamento ?: 'Departamento No Especificado' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="perfil-contacto">
                            <span class="dato-etiqueta">Correo Electrónico</span>

                            <div class="correo-profesor">
                                <i class="bi bi-envelope-fill"></i>
                                <span>{{ $profesor->email }}</span>
                            </div>

                            <a href="mailto:{{ $profesor->email }}"
                               class="btn btn-brand w-100 mt-3">
                                <i class="bi bi-send"></i>
                                Contactar Profesor
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Resumen --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="resumen-card">
                    <div class="resumen-icono">
                        <i class="bi bi-calendar-week"></i>
                    </div>
                    <div>
                        <div class="resumen-numero">
                            {{ $profesor->horarios->count() }}
                        </div>
                        <div class="resumen-texto">
                            {{ $profesor->horarios->count() === 1 ? 'Clase registrada' : 'Clases Registradas' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="resumen-card">
                    <div class="resumen-icono">
                        <i class="bi bi-clock"></i>
                    </div>
                    <div>
                        <div class="resumen-numero">
                            {{ $profesor->entrada ? \Illuminate\Support\Carbon::parse($profesor->entrada)->format('H:i') : '--:--' }}
                        </div>
                        <div class="resumen-texto">Hora Entrada</div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="resumen-card">
                    <div class="resumen-icono">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <div class="resumen-numero">
                            {{ $profesor->salida ? \Illuminate\Support\Carbon::parse($profesor->salida)->format('H:i') : '--:--' }}
                        </div>
                        <div class="resumen-texto">Hora Salida</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">

            {{-- Columna de información --}}
            <div class="col-lg-4">
                <div class="detail-box h-100">

                    <div class="seccion-titulo">
                        <div class="seccion-icono">
                            <i class="bi bi-info-circle"></i>
                        </div>
                        <div>
                            <h2>Datos</h2>
                            <p>Estado y ubicación del profesor</p>
                        </div>
                    </div>
{{-- ESTATUS AUTOMÁTICO DEL PROFESOR --}}
<div class="situacion-panel">

    <span class="dato-etiqueta">Estatus</span>

    <div class="situacion-estatus">
        <span class="status-pill estado-ubicacion-no-disponible"
              id="estadoBadge">

            <span class="punto-estatus"></span>

            <strong id="estatusProfesor">
                {{ $profesor->estatus_automatico }}
            </strong>

        </span>
    </div>

    {{-- Materia que está impartiendo actualmente --}}
    <div class="detalle-clase-actual mt-3">
        <span class="dato-etiqueta">Actividad Actual</span>

        <p id="detalleEstatusProfesor" class="mb-0">
            Consultando Horario Actual...
        </p>
    </div>

    {{-- Última actualización del GPS --}}
    <small id="ultimaActualizacion"
           class="text-secondary d-block mt-3">
        Consultando Ubicación/Estatus...
    </small>

</div>

{{-- UBICACIÓN GEOGRÁFICA --}}
<div class="dato-perfil">

    <div class="dato-icono">
        <i class="bi bi-geo-alt-fill"></i>
    </div>

    <div>
        <span class="dato-etiqueta">Ubicación del Profesor</span>

        <div class="dato-valor" id="ubicacionProfesor">
            {{ $profesor->estatus_geografico_label }}
        </div>
    </div>

</div>                   


                    <div class="dato-perfil">
                        <div class="dato-icono">
                            <i class="bi bi-door-open-fill"></i>
                        </div>
                        <div>
                            <span class="dato-etiqueta">Cubo</span>
                            <div class="dato-valor">
                                {{ $profesor->oficina ?: 'No Especificada' }}
                            </div>
                        </div>
                    </div>

                    <div class="dato-perfil">
                        <div class="dato-icono">
                            <i class="bi bi-envelope-fill"></i>
                        </div>
                        <div>
                            <span class="dato-etiqueta">Correo Electrónico</span>
                            <div class="dato-valor correo-lateral">
                                {{ $profesor->email }}
                            </div>
                        </div>
                    </div>

                    <a href="mailto:{{ $profesor->email }}"
                       class="btn btn-brand w-100 mt-4">
                        <i class="bi bi-envelope"></i>
                        Enviar Correo
                    </a>
                </div>
            </div>

            {{-- Columna de horarios semanales --}}
            <div class="col-lg-8">
                <div class="detail-box">

                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                        <div class="seccion-titulo mb-0">
                            <div class="seccion-icono">
                                <i class="bi bi-calendar3"></i>
                            </div>
                            <div>
                                <h2>Horario Semanal de Clases</h2>
                                <p>Distribución por día, hora, edificio y aula</p>
                            </div>
                        </div>

                        <span class="contador-clases">
                            {{ $profesor->horarios->count() }}
                            {{ $profesor->horarios->count() === 1 ? 'Clase' : 'Clases' }}
                        </span>
                    </div>

                    @if($profesor->horarios->isNotEmpty())
                        <div class="buscador-horarios mb-4">
                            <i class="bi bi-search"></i>
                            <input
                                type="text"
                                id="buscarHorario"
                                placeholder="Buscar materia, día, edificio o aula..."
                                autocomplete="off"
                                aria-label="Buscar en el horario semanal"
                            >
                        </div>

                        <div id="horarioSemanal" class="horario-semanal-grid">
                            @foreach($diasSemana as $claveDia => $nombreDia)
                                @php $clasesDia = $horariosPorDia[$claveDia] ?? collect(); @endphp
                                <div class="columna-dia" data-dia-col="{{ $claveDia }}">
                                    <div class="encabezado-dia">
                                        <span>{{ $nombreDia }}</span>
                                        <span class="badge-dia">{{ $clasesDia->count() }}</span>
                                    </div>

                                    <div class="cuerpo-dia">
                                        @forelse($clasesDia as $horario)
                                            <article
                                                class="clase-semanal"
                                                data-search="{{ \Illuminate\Support\Str::lower(
                                                    $nombreDia . ' ' .
                                                    ($horario->dia ?? '') . ' ' .
                                                    ($horario->materia ?? '') . ' ' .
                                                    ($horario->edificio ?? '') . ' ' .
                                                    ($horario->aula ?? '') . ' ' .
                                                    ($horario->tipo ?? '')
                                                ) }}"
                                            >
                                                <div class="horas-clase-sem">
                                                    <i class="bi bi-clock"></i>
                                                    {{ $horario->hora_inicio ? substr($horario->hora_inicio, 0, 5) : '--:--' }}
                                                    –
                                                    {{ $horario->hora_fin ? substr($horario->hora_fin, 0, 5) : '--:--' }}
                                                </div>

                                                <h3 class="materia-clase-sem">
                                                    {{ $horario->materia }}
                                                </h3>

                                                <div class="meta-clase-sem">
                                                    <span>
                                                        <i class="bi bi-building"></i>
                                                        {{ $horario->edificio ?: 'No Especificado' }}
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-door-closed"></i>
                                                        Aula {{ $horario->aula ?: 'Sin Asignar' }}
                                                    </span>
                                                </div>

                                                @if($horario->tipo)
                                                    <span class="tipo-clase mt-2">
                                                        {{ $horario->tipo }}
                                                    </span>
                                                @endif
                                            </article>
                                        @empty
                                            <div class="sin-clase-dia">
                                                Sin Clases Asignadas
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="estado-vacio">
                            <i class="bi bi-calendar-x"></i>
                            <h3>Sin horarios registrados</h3>
                            <p>Este profesor todavía no tiene clases registradas.</p>
                        </div>
                    @endif

                    <div id="horariosSinResultados" class="estado-vacio d-none">
                        <i class="bi bi-search"></i>
                        <h3>No se encontraron horarios</h3>
                        <p>Prueba con otra materia, día, edificio o aula.</p>
                    </div>

                </div>
            </div>
        </div>

        <div class="text-center mt-4 mb-3">
            <a href="{{ route('profesores.index') }}"
               class="volver-profesores">
                <i class="bi bi-arrow-left"></i>
                Volver al Inicio
            </a>
        </div>

    </div>
</div>

{{-- Filtro dinámico semanal --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const buscador = document.getElementById('buscarHorario');

    if (!buscador) {
        return;
    }

    const columnasDia = document.querySelectorAll('.columna-dia');
    const tarjetas = document.querySelectorAll('.clase-semanal');
    const mensajeVacio = document.getElementById('horariosSinResultados');

    buscador.addEventListener('input', function () {
        const texto = buscador.value.trim().toLocaleLowerCase('es');
        let totalVisibles = 0;

        tarjetas.forEach(function (tarjeta) {
            const contenido = (tarjeta.dataset.search || '').toLocaleLowerCase('es');
            const coincide = texto === '' || contenido.includes(texto);
            tarjeta.classList.toggle('d-none', !coincide);
            if (coincide) {
                totalVisibles++;
            }
        });

        columnasDia.forEach(function (col) {
            if (texto === '') {
                col.classList.remove('d-none');
                return;
            }
            const visiblesEnDia = col.querySelectorAll('.clase-semanal:not(.d-none)').length;
            col.classList.toggle('d-none', visiblesEnDia === 0);
        });

        mensajeVacio.classList.toggle('d-none', totalVisibles > 0);
    });
});
</script>

<style>
.pagina-profesores {
    width: 100%;
    padding: 30px 36px 48px;
}

.contenido-profesores {
    max-width: 1400px;
    width: 100%;
    margin: 0 auto;
}

.volver-profesores {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #979a8f;
    font-weight: 600;
    text-decoration: none;
    transition: color .2s, transform .2s;
}

.volver-profesores:hover {
    color: #787a71;
    transform: translateX(-3px);
}

.perfil-profesor {
    position: relative;
    overflow: hidden;
    background: #fff;
    border: 1px solid #e8ebdf;
    border-radius: 24px;
    box-shadow: 0 8px 28px rgba(39, 48, 27, .06);
}

.perfil-fondo {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 105px;
    background: linear-gradient(115deg, #e9eedf, #f7f8f2 75%);
}

.perfil-contenido {
    position: relative;
    padding: 38px;
}

.detail-avatar {
    width: 145px;
    height: 145px;
    flex: 0 0 145px;
    object-fit: cover;
    border-radius: 22px;
    border: 5px solid #fff;
    background: #eef1e7;
    box-shadow: 0 5px 18px rgba(0, 0, 0, .10);
}

.detail-avatar-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6f7e49;
    font-size: 4rem;
}

.perfil-etiqueta {
    display: inline-block;
    margin-bottom: 7px;
    color: #6f7e49;
    font-size: .75rem;
    font-weight: 800;
    letter-spacing: .09em;
    text-transform: uppercase;
}

.perfil-identidad h1 {
    margin: 0 0 8px;
    color: #252a20;
    font-size: clamp(1.7rem, 3vw, 2.4rem);
    font-weight: 800;
    overflow-wrap: anywhere;
}

.perfil-departamento {
    margin-bottom: 14px;
    color: #72776c;
}

.perfil-contacto {
    padding: 23px;
    background: #f8f9f5;
    border: 1px solid #e9ecdf;
    border-radius: 18px;
}

.dato-etiqueta {
    display: block;
    margin-bottom: 7px;
    color: #858a7c;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .08em;
}

.correo-profesor {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    color: #343a2d;
    font-size: .9rem;
    overflow-wrap: anywhere;
}

.correo-profesor i {
    color: #6f7e49;
    margin-top: 3px;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: .8rem;
    font-weight: 700;
}

.punto-estatus {
    display: inline-block;
    width: 8px;
    height: 8px;
    flex: 0 0 8px;
    background: currentColor;
    border-radius: 50%;
}

.resumen-card {
    display: flex;
    align-items: center;
    gap: 17px;
    height: 100%;
    padding: 22px;
    background: #fff;
    border: 1px solid #e9ecdf;
    border-radius: 18px;
    box-shadow: 0 5px 18px rgba(39, 48, 27, .035);
    transition: transform .2s, box-shadow .2s;
}

.resumen-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(39, 48, 27, .08);
}

.resumen-icono,
.seccion-icono,
.dato-icono {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: #647644;
    background: #edf1e4;
    border-radius: 14px;
}

.resumen-icono {
    width: 52px;
    height: 52px;
    font-size: 1.4rem;
}

.resumen-numero {
    color: #292e24;
    font-size: 1.5rem;
    font-weight: 800;
    line-height: 1.2;
}

.resumen-texto {
    margin-top: 4px;
    color: #777c70;
    font-size: .83rem;
}

.detail-box {
    padding: 28px;
    background: #fff;
    border: 1px solid #e9ecdf;
    border-radius: 22px;
    box-shadow: 0 6px 24px rgba(39, 48, 27, .045);
}

.seccion-titulo {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 24px;
}

.seccion-icono {
    width: 46px;
    height: 46px;
    font-size: 1.25rem;
}

.seccion-titulo h2 {
    margin: 0;
    color: #2d3228;
    font-size: 1.1rem;
    font-weight: 800;
}

.seccion-titulo p {
    margin: 4px 0 0;
    color: #85897f;
    font-size: .82rem;
}

.situacion-panel {
    padding: 18px;
    background: #f4f6ee;
    border: 1px solid #e8ecdc;
    border-radius: 16px;
}

.situacion-estatus {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #566a38;
}

.dato-perfil {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    margin-top: 24px;
}

.dato-icono {
    width: 42px;
    height: 42px;
    font-size: 1.1rem;
}

.dato-valor {
    color: #34392f;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.correo-lateral {
    font-size: .9rem;
}

.contador-clases {
    padding: 8px 13px;
    color: #5c6e3e;
    background: #edf1e4;
    border-radius: 12px;
    font-size: .8rem;
    font-weight: 800;
    white-space: nowrap;
}

.buscador-horarios {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 15px;
    background: #f8f9f5;
    border: 1px solid #e5e8dc;
    border-radius: 13px;
}

.buscador-horarios i {
    color: #77845d;
}

.buscador-horarios input {
    width: 100%;
    min-width: 0;
    padding: 14px 0;
    color: #34392f;
    background: transparent;
    border: 0;
    outline: none;
}

.buscador-horarios:focus-within {
    border-color: #87976a;
    box-shadow: 0 0 0 3px rgba(111, 126, 73, .10);
}

/* Cuadrícula semanal */
.horario-semanal-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.columna-dia {
    display: flex;
    flex-direction: column;
    background: #fafbf8;
    border: 1px solid #e8ebdf;
    border-radius: 16px;
    overflow: hidden;
}

.encabezado-dia {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 14px;
    background: #edf1e4;
    color: #4d5e32;
    font-weight: 800;
    font-size: .85rem;
}

.badge-dia {
    background: #fff;
    color: #5c6e3e;
    border-radius: 999px;
    padding: 2px 8px;
    font-size: .75rem;
    font-weight: 800;
}

.cuerpo-dia {
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    flex: 1;
}

.clase-semanal {
    padding: 12px;
    background: #fff;
    border: 1px solid #e6e9dc;
    border-left: 4px solid #6f7e49;
    border-radius: 12px;
    transition: transform .18s, border-color .18s;
}

.clase-semanal:hover {
    transform: translateY(-2px);
    border-color: #c8d2b6;
}

.horas-clase-sem {
    font-size: .78rem;
    font-weight: 800;
    color: #424c33;
    margin-bottom: 5px;
}

.horas-clase-sem i {
    color: #748253;
    margin-right: 3px;
}

.materia-clase-sem {
    margin: 0 0 7px;
    color: #252a20;
    font-size: .9rem;
    font-weight: 800;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.meta-clase-sem {
    display: flex;
    flex-direction: column;
    gap: 3px;
    color: #777c70;
    font-size: .75rem;
}

.meta-clase-sem i {
    color: #71814f;
    margin-right: 4px;
}

.sin-clase-dia {
    margin: auto;
    padding: 18px 8px;
    text-align: center;
    color: #969b8f;
    font-size: .78rem;
    font-style: italic;
}

.tipo-clase {
    display: inline-block;
    padding: 4px 8px;
    color: #69734f;
    background: #f1f3eb;
    border-radius: 8px;
    font-size: .7rem;
    font-weight: 700;
}

.estado-vacio {
    padding: 38px 18px;
    color: #777c70;
    text-align: center;
}

.estado-vacio > i {
    color: #9aa486;
    font-size: 2.6rem;
}

.estado-vacio h3 {
    margin-top: 13px;
    color: #34392f;
    font-size: 1.1rem;
    font-weight: 800;
}

.estado-vacio p {
    margin-bottom: 0;
    font-size: .9rem;
}

.btn-brand {
    color: #fff;
    background: #6f7e49;
    border: 1px solid #6f7e49;
    border-radius: 12px;
    padding: 12px 18px;
    font-weight: 700;
    transition: background .2s, transform .2s;
}

.btn-brand:hover {
    color: #fff;
    background: #59683a;
    border-color: #59683a;
    transform: translateY(-1px);
}

@media (max-width: 1199.98px) {
    .horario-semanal-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 991.98px) {
    .pagina-profesores {
        padding: 25px 22px 40px;
    }

    .perfil-contenido {
        padding: 28px;
    }

    .perfil-contacto {
        margin-top: 8px;
    }
}

@media (max-width: 575.98px) {
    .pagina-profesores {
        padding: 18px 14px 30px;
    }

    .perfil-contenido {
        padding: 22px 18px;
    }

    .detail-avatar {
        width: 112px;
        height: 112px;
        flex-basis: 112px;
        border-radius: 18px;
    }

    .detail-avatar-placeholder {
        font-size: 3.2rem;
    }

    .detail-box {
        padding: 20px 16px;
    }

    .resumen-card {
        padding: 16px;
    }

    .horario-semanal-grid {
        grid-template-columns: 1fr;
    }
}
/* ==========================================
   ESTATUS AUTOMÁTICO DEL PROFESOR
========================================== */

.situacion-estatus {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 9px 14px;
    border-radius: 30px;
    font-size: .85rem;
    font-weight: 700;
    transition: all .25s ease;
}

.status-pill strong {
    font-weight: 800;
}

.punto-estatus {
    display: inline-block;
    width: 9px;
    height: 9px;
    flex: 0 0 9px;
    border-radius: 50%;
    background: currentColor;
}

/* En clase */
.estado-en-clase {
    color: #856404;
    background: #fff3cd;
    border: 1px solid #ffe69c;
}

/* Disponible */
.estado-disponible {
    color: #276738;
    background: #dff3e4;
    border: 1px solid #b7dfc1;
}

/* Fuera del radio permitido */
.estado-fuera-zona {
    color: #b02a37;
    background: #f8d7da;
    border: 1px solid #f1aeb5;
}

/* Fuera de jornada o no disponible */
.estado-no-disponible {
    color: #842029;
    background: #f8d7da;
    border: 1px solid #f1aeb5;
}

/* GPS apagado o sin ubicación reciente */
.estado-ubicacion-no-disponible {
    color: #59616a;
    background: #e9ecef;
    border: 1px solid #ced4da;
}

/* Detalle de la clase actual */
.detalle-clase-actual {
    padding-top: 12px;
    border-top: 1px solid #e5e9dc;
}

#detalleEstatusProfesor {
    color: #555d4c;
    font-size: .88rem;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

#ultimaActualizacion {
    font-size: .73rem;
}

.estado-fuera-zona {
    color: #b02a37;
    background: #f8d7da;
}

.estado-no-disponible {
    color: #842029;
    background: #f8d7da;
}

.estado-ubicacion-no-disponible {
    color: #59616a;
    background: #e9ecef;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // 1. ELEMENTOS DE LA VISTA
    // ==========================================

    const urlEstado = @json(route('profesores.estado', $profesor->id));

    const badge = document.getElementById('estadoBadge');
    const estatus = document.getElementById('estatusProfesor');
    const detalle = document.getElementById('detalleEstatusProfesor');
    const ubicacion = document.getElementById('ubicacionProfesor');
    const actualizacion = document.getElementById('ultimaActualizacion');

    if (!badge || !estatus || !detalle || !ubicacion || !actualizacion) {
        console.error('No se encontraron los elementos del estatus del profesor.');
        return;
    }

    // ==========================================
    // 2. CLASES VISUALES
    // ==========================================

    const clasesEstatus = {
        en_clase: 'estado-en-clase',
        disponible: 'estado-disponible',
        fuera_zona: 'estado-fuera-zona',
        no_disponible: 'estado-no-disponible',
        ubicacion_no_disponible: 'estado-ubicacion-no-disponible'
    };

    // ==========================================
    // 3. CONSULTAR ESTADO EN LARAVEL
    // ==========================================

    async function consultarEstadoProfesor() {

        try {

            const respuesta = await fetch(urlEstado, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-store'
            });

            if (!respuesta.ok) {
                throw new Error('No se pudo consultar el estado del profesor.');
            }

            const datos = await respuesta.json();

            // ==========================================
            // 4. ESTATUS LABORAL
            // ==========================================

            estatus.textContent = datos.estatus || 'No disponible';

            badge.className = 'status-pill ' +
                (clasesEstatus[datos.estatus_codigo] ||
                 'estado-ubicacion-no-disponible');

            // ==========================================
            // 5. CLASE ACTUAL
            // ==========================================

            if (datos.clase_actual) {

                const clase = datos.clase_actual;

                let texto = 'Impartiendo: ' + clase.materia;

                if (clase.hora_inicio && clase.hora_fin) {
                    texto += ` | ${clase.hora_inicio} - ${clase.hora_fin}`;
                }

                if (clase.edificio) {
                    texto += ' | Edificio: ' + clase.edificio;
                }

                if (clase.aula) {
                    texto += ' | Aula: ' + clase.aula;
                }

                detalle.textContent = texto;

            } else {

                detalle.textContent =
                    datos.detalle || 'No tiene una clase en este momento.';

            }

            // ==========================================
            // 6. UBICACIÓN GEOGRÁFICA
            // ==========================================

            let textoUbicacion =
                datos.estatus_geografico_label ||
                'Ubicación No Disponible';

            if (
                datos.distancia_utp !== null &&
                datos.distancia_utp !== undefined
            ) {
                textoUbicacion +=
                    ` · A ${datos.distancia_utp} metros de la UTP`;
            }

            ubicacion.textContent = textoUbicacion;

            // ==========================================
            // 7. ÚLTIMA ACTUALIZACIÓN GPS
            // ==========================================

            if (datos.ubicacion_actualizada_en) {

                actualizacion.textContent =
                    'Última actualización GPS: ' +
                    datos.ubicacion_actualizada_en;

            } else if (datos.seguimiento_activo) {

                actualizacion.textContent =
                    'GPS activado. Esperando una nueva ubicación...';

            } else {

                actualizacion.textContent =
                    'El profesor no tiene seguimiento GPS activo.';

            }

        } catch (error) {

            console.error('Error actualizando estatus:', error);

            actualizacion.textContent =
                'No se pudo actualizar la información. Reintentando...';

        }
    }

    // ==========================================
    // 8. ACTUALIZACIÓN AUTOMÁTICA
    // ==========================================

    consultarEstadoProfesor();

    setInterval(consultarEstadoProfesor, 5000);

});
</script>
@endsection