<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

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

        $tieneClase = $this->horarios()
            ->where('dia', $diaActual)
            ->where('hora_inicio', '<=', $horaActual)
            ->where('hora_fin', '>', $horaActual)
            ->exists();

        return $tieneClase ? 'En Clase' : 'Libre';
    }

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

    public function getEstatusGeograficoLabelAttribute(): string
    {
        return match ($this->estatus_geografico ?? null) {
            'en_universidad' => 'En la universidad',
            'cerca' => 'Está cerca',
            'por_llegar' => 'Ya no tarda en llegar',
            'fuera_zona' => 'Fuera de la zona',
            default => 'Ubicación no disponible',
        };
    }
}
