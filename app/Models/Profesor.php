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

    // Radio máximo permitido para considerar al profesor en la UTP.
    const RADIO_UTP = 200;

    // Tiempo máximo para considerar vigente una ubicación GPS.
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
    // DISTANCIA GPS
    // ==========================================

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
        if (
            $this->latitud === null ||
            $this->longitud === null ||
            !$this->ubicacion_actualizada_en
        ) {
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

        $distancia = $this->calcularDistanciaUtp();

        if ($distancia === null) {
            return 'ubicacion_no_disponible';
        }

        return $distancia <= self::RADIO_UTP
            ? 'en_universidad'
            : 'fuera_zona';
    }

    // ==========================================
    // VALIDAR SI TIENE CLASE ACTUAL
    // ==========================================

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
            ->whereRaw('LOWER(dia) = ?', [
                Str::lower($diaActual)
            ])
            ->where('hora_inicio', '<=', $horaActual)
            ->where('hora_fin', '>', $horaActual)
            ->exists();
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
            return 'Fuera de jornada';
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

        // 2. Profesor fuera del radio permitido.
        if ($this->estatus_geografico === 'fuera_zona') {
            return 'no_disponible';
        }

        // 3. Revisar jornada laboral.
        $estatusLaboral = $this->calcularEstatusLaboral();

        if (in_array($estatusLaboral, [
            'Fuera de jornada',
            'Fin Jornada',
            'Sin jornada configurada',
        ], true)) {
            return 'no_disponible';
        }

        // 4. Revisar horario de clases.
        if ($estatusLaboral === 'En Clase') {
            return 'en_clase';
        }

        // 5. Está dentro de la UTP, en jornada y sin clase.
        return 'disponible';
    }

    // ==========================================
    // TEXTO DEL ESTATUS AUTOMÁTICO
    // ==========================================

    public function getEstatusAutomaticoAttribute(): string
    {
        return match ($this->estatus_automatico_codigo) {
            'en_clase' => 'En Clase',
            'disponible' => 'Disponible',
            'no_disponible' => 'Fuera de Zona o No Disponible',
            'ubicacion_no_disponible' => 'Ubicación No Disponible',
            default => 'Ubicación No Disponible',
        };
    }

    // ==========================================
    // ETIQUETA DEL ESTATUS GEOGRÁFICO
    // ==========================================

    public function getEstatusGeograficoLabelAttribute(): string
    {
        return match ($this->estatus_geografico) {
            'en_universidad' => 'Dentro de la Universidad',
            'fuera_zona' => 'Fuera de la Universidad',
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
