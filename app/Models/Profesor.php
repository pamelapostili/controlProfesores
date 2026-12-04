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

    // ==========================================
    // CONFIGURACIÓN DE LA UTP
    // ==========================================

    const UTP_LATITUD = 19.058474;
    const UTP_LONGITUD = -98.151620;

    // Radio máximo permitido: 200 metros.
    const RADIO_UTP = 200;

    // Tiempo máximo de vigencia de la ubicación GPS.
    const MINUTOS_UBICACION_RECIENTE = 5;

    // ==========================================
    // RELACIONES
    // ==========================================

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

    // ==========================================
    // CALCULAR DISTANCIA GPS
    // ==========================================

    public function calcularDistanciaUtp(
        ?float $latitud = null,
        ?float $longitud = null
    ): ?float {
        $latitud = $latitud ?? $this->latitud;
        $longitud = $longitud ?? $this->longitud;

        if ($latitud === null || $longitud === null) {
            return null;
        }

        $radioTierra = 6371000;

        $lat1 = deg2rad(self::UTP_LATITUD);
        $lat2 = deg2rad($latitud);

        $dLat = deg2rad($latitud - self::UTP_LATITUD);
        $dLon = deg2rad($longitud - self::UTP_LONGITUD);

        $a = sin($dLat / 2) ** 2
            + cos($lat1) * cos($lat2)
            * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $radioTierra * $c;
    }

    // ==========================================
    // VALIDAR UBICACIÓN GPS
    // ==========================================

    public function tieneUbicacionReciente(): bool
    {
        if (!$this->ubicacion_actualizada_en) {
            return false;
        }

        return $this->ubicacion_actualizada_en
            ->greaterThanOrEqualTo(
                now()->subMinutes(self::MINUTOS_UBICACION_RECIENTE)
            );
    }

    // ==========================================
    // ESTATUS GEOGRÁFICO
    // ==========================================

    public function getEstatusGeograficoAttribute(): string
    {
        if (
            !$this->seguimiento_activo ||
            !$this->tieneUbicacionReciente()
        ) {
            return 'ubicacion_no_disponible';
        }

        $distancia = $this->distancia_utp;

        if ($distancia === null) {
            $distancia = $this->calcularDistanciaUtp();
        }

        if ($distancia === null) {
            return 'ubicacion_no_disponible';
        }

        // Más de 200 metros: fuera de la zona.
        if ($distancia > self::RADIO_UTP) {
            return 'fuera_zona';
        }

        // Hasta 100 metros: dentro de la universidad.
        if ($distancia <= 100) {
            return 'en_universidad';
        }

        // Más de 100 y hasta 200 metros: cerca.
        return 'cerca';
    }

    // ==========================================
    // VALIDAR SI TIENE CLASE ACTUAL
    // ==========================================

// ==========================================
// OBTENER LA CLASE ACTUAL
// ==========================================

public function claseActual()
{
    $diaActual = Str::ascii(
        Str::lower(now()->locale('es')->dayName)
    );

    $horaActual = now()->format('H:i');

    return $this->horarios()->get()->first(function ($horario) use (
        $diaActual,
        $horaActual
    ) {
        $diaHorario = Str::ascii(
            Str::lower(trim($horario->dia))
        );

        $inicio = substr((string) $horario->hora_inicio, 0, 5);
        $fin = substr((string) $horario->hora_fin, 0, 5);

        return $diaHorario === $diaActual
            && $horaActual >= $inicio
            && $horaActual < $fin;
    });
}

// ==========================================
// VALIDAR SI TIENE CLASE ACTUAL
// ==========================================

public function tieneClaseActual(): bool
{
    return $this->claseActual() !== null;
}

// ==========================================
// CALCULAR ESTATUS LABORAL
// ==========================================

public function calcularEstatusLaboral(): string
{
    if (!$this->entrada || !$this->salida) {
        return 'Sin jornada configurada';
    }

    $horaActual = now()->format('H:i');

    $entrada = substr((string) $this->entrada, 0, 5);
    $salida = substr((string) $this->salida, 0, 5);

    if ($horaActual < $entrada) {
        return 'Fuera de Jornada Laboral';
    }

    if ($horaActual >= $salida) {
        return 'Fin Jornada';
    }

    return $this->tieneClaseActual()
        ? 'En Clase'
        : 'Libre';
}    

    // ==========================================
    // ESTATUS AUTOMÁTICO COMBINADO
    // ==========================================

    public function getEstatusAutomaticoCodigoAttribute(): string
    {
        // 1. GPS apagado o ubicación desactualizada.
        if ($this->estatus_geografico === 'ubicacion_no_disponible') {
            return 'ubicacion_no_disponible';
        }

        // 2. Profesor fuera del radio máximo de la UTP.
        if ($this->estatus_geografico === 'fuera_zona') {
            return 'fuera_zona';
        }

        // 3. Revisar jornada laboral.
        $estatusLaboral = $this->calcularEstatusLaboral();

        if (in_array($estatusLaboral, [
            'Fuera de Jornada Laboral',
            'Fin Jornada',
            'Sin jornada configurada',
        ], true)) {
            return 'no_disponible';
        }

        // 4. Revisar si tiene clase actualmente.
        if ($estatusLaboral === 'En Clase') {
            return 'en_clase';
        }

        // 5. Está dentro del radio, en jornada y sin clase.
        return 'disponible';
    }

    // ==========================================
    // TEXTO DEL ESTATUS AUTOMÁTICO
    // ==========================================

    public function getEstatusAutomaticoAttribute(): string
    {
        $estatus = match ($this->estatus_automatico_codigo) {
            'en_clase' => 'En Clase',
            'disponible' => 'Disponible',
            'fuera_zona' => 'Fuera de Rango',
            'no_disponible' => 'No Disponible',
            'ubicacion_no_disponible' => 'Ubicación No Disponible',
            default => 'Ubicación No Disponible',
        };

        // Agregar cercanía sin modificar el estado laboral.
        if ($this->estatus_geografico === 'cerca') {
            $estatus .= ' · Cerca de la UTP';
        }

        return $estatus;
    }

    // ==========================================
    // ETIQUETA DEL ESTATUS GEOGRÁFICO
    // ==========================================

    public function getEstatusGeograficoLabelAttribute(): string
    {
        return match ($this->estatus_geografico) {
            'en_universidad' => 'Dentro de Universidad',
            'cerca' => 'Está Cerca',
            'fuera_zona' => 'Fuera de Universidad',
            default => 'Ubicación No Disponible',
        };
    }

    // ==========================================
    // ESTATUS ANTERIORES POR COMPATIBILIDAD
    // ==========================================

    public function getEstatusLabelAttribute(): string
    {
        return match ($this->estatus) {
            'en_clase' => 'En Clase',
            'libre' => 'Libre',
            'comida' => 'Horario Comida',
            'por_llegar' => 'Por Llegar',
            'ya_se_fue' => 'Ya se Fue',
            'cerca' => 'Está cerca',
            'ubicado' => 'Ubicado en...',
            default => 'Sin Información',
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
}
