<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Profesor extends Model
{
    use Notifiable;

    protected $table = 'profesores';

    protected $fillable = [
        'nombre',
        'email',
        'foto',
        'departamento',
        'oficina',
        'entrada',
        'salida',
        'estatus',
        'estatus_detalle',
        'ubicacion',
        'latitud',
        'longitud',
        'precision_ubicacion',
        'ubicacion_actualizada_en',
        'seguimiento_activo',
        'distancia_utp',
    ];

    protected $casts = [
        'entrada' => 'string',
        'salida' => 'string',
        'latitud' => 'float',
        'longitud' => 'float',
        'precision_ubicacion' => 'float',
        'ubicacion_actualizada_en' => 'datetime',
        'seguimiento_activo' => 'boolean',
        'distancia_utp' => 'integer',
    ];

    // Coordenadas de la Universidad Tecnológica de Puebla.
    const UTP_LATITUD = 19.058474;
    const UTP_LONGITUD = -98.151620;

    // Radio permitido para considerar que está dentro de la UTP.
    const RADIO_UTP = 300;

    // Una ubicación se considera reciente si tiene máximo 5 minutos.
    const MINUTOS_UBICACION_RECIENTE = 5;

    public function horarios(): HasMany
    {
        return $this->hasMany(HorarioProfesor::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    public function usuario(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * Calcula la distancia entre el profesor y la UTP en metros.
     */
    public function calcularDistanciaUtp(): ?float
    {
        if ($this->latitud === null || $this->longitud === null) {
            return null;
        }

        $radioTierra = 6371000;

        $lat1 = deg2rad(self::UTP_LATITUD);
        $lat2 = deg2rad($this->latitud);

        $dLat = deg2rad($this->latitud - self::UTP_LATITUD);
        $dLon = deg2rad($this->longitud - self::UTP_LONGITUD);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos($lat1) * cos($lat2)
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $radioTierra * $c;
    }

    /**
     * Comprueba que la ubicación GPS esté actualizada.
     */
    public function tieneUbicacionReciente(): bool
    {
        if (
            $this->latitud === null ||
            $this->longitud === null ||
            !$this->ubicacion_actualizada_en
        ) {
            return false;
        }

        return $this->ubicacion_actualizada_en
            ->greaterThanOrEqualTo(now()->subMinutes(self::MINUTOS_UBICACION_RECIENTE));
    }

    /**
     * Devuelve el estado geográfico del profesor.
     */
    public function getEstatusGeograficoAttribute(): string
    {
        if (!$this->tieneUbicacionReciente()) {
            return 'ubicacion_no_disponible';
        }

        $distancia = $this->calcularDistanciaUtp();

        if ($distancia === null) {
            return 'ubicacion_no_disponible';
        }

        return $distancia <= self::RADIO_UTP
            ? 'en_universidad'
            : 'fuera_zona';
    }

    /**
     * Comprueba si el profesor tiene una clase en este momento.
     */
    public function tieneClaseActual(): bool
    {
        $dias = [
            0 => 'Domingo',
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
        ];

        $diaActual = $dias[now()->dayOfWeek];
        $horaActual = now()->format('H:i');

        return $this->horarios()
            ->whereRaw('LOWER(dia) = ?', [Str::lower($diaActual)])
            ->where('hora_inicio', '<=', $horaActual)
            ->where('hora_fin', '>', $horaActual)
            ->exists();
    }

    /**
     * Código automático del estatus.
     */
    public function getEstatusAutomaticoCodigoAttribute(): string
    {
        // Sin ubicación reciente no podemos confirmar su disponibilidad.
        if ($this->estatus_geografico === 'ubicacion_no_disponible') {
            return 'ubicacion_no_disponible';
        }

        // Fuera del radio de la UTP.
        if ($this->estatus_geografico === 'fuera_zona') {
            return 'no_disponible';
        }

        // Dentro de la UTP: revisar su horario.
        return $this->tieneClaseActual()
            ? 'en_clase'
            : 'disponible';
    }

    /**
     * Texto que se muestra en las vistas.
     */
    public function getEstatusAutomaticoAttribute(): string
    {
        return match ($this->estatus_automatico_codigo) {
            'en_clase' => 'En clase',
            'disponible' => 'Disponible',
            'no_disponible' => 'No disponible',
            'ubicacion_no_disponible' => 'Ubicación No Disponible',
            default => 'Ubicación No Disponible',
        };
    }

    public function getEstatusGeograficoLabelAttribute(): string
    {
        return match ($this->estatus_geografico) {
            'en_universidad' => 'En la UTP',
            'fuera_zona' => 'Fuera de la UTP',
            default => 'Ubicación No Disponible',
        };
    }

    // Se conservan estos atributos por compatibilidad con otras vistas.
    public function getEstatusLabelAttribute(): string
    {
        return match ($this->estatus) {
            'en_clase' => 'En Clase',
            'libre' => 'Libre',
            'comida' => 'Horario de comida',
            'por_llegar' => 'Ya no tarda en llegar',
            'ya_se_fue' => 'Ya se fue',
            'cerca' => 'Está cerca',
            'ubicado' => 'Ubicado en edificio',
            default => 'Sin información',
        };
    }

    public function getEstatusClassAttribute(): string
    {
        return match ($this->estatus) {
            'en_clase' => 'status-class',
            'libre' => 'status-free',
            'comida' => 'status-food',
            'por_llegar' => 'status-coming',
            'ya_se_fue' => 'status-gone',
            'cerca' => 'status-near',
            'ubicado' => 'status-building',
            default => 'status-default',
        };
    }

    /**
 * Calcular el estatus laboral según la jornada y las clases.
 */
public function calcularEstatusLaboral(): string
{
    if (!$this->entrada || !$this->salida) {
        return 'Sin jornada configurada';
    }

    $horaActual = now()->format('H:i');
    $entrada = substr((string) $this->entrada, 0, 5);
    $salida = substr((string) $this->salida, 0, 5);

    if ($horaActual < $entrada) {
        return 'Fuera de jornada';
    }

    if ($horaActual >= $salida) {
        return 'Fin Jornada';
    }

    $tieneClase = $this->tieneClaseActual();

    return $tieneClase ? 'En Clase' : 'Libre';
}
}