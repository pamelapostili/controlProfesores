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

        // Geolocalización
        'latitud' => 'decimal:7',
        'longitud' => 'decimal:7',
        'precision_ubicacion' => 'decimal:2',
        'ubicacion_actualizada_en' => 'datetime',
        'seguimiento_activo' => 'boolean',
        'distancia_utp' => 'integer',
    ];

    protected $casts = [
        'entrada' => 'datetime:H:i',
        'salida' => 'datetime:H:i',

        // Geolocalización
        'latitud' => 'float',
        'longitud' => 'float',
        'precision_ubicacion' => 'float',
        'ubicacion_actualizada_en' => 'datetime',
        'seguimiento_activo' => 'boolean',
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

    // Estado laboral actual
    public function getEstatusLabelAttribute(): string
    {
        return match ($this->estatus) {
            'en_clase' => 'En clase',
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
        return match ($this->estatus_geografico) {
            'en_universidad' => 'En la universidad',
            'cerca' => 'Está cerca',
            'por_llegar' => 'Ya no tarda en llegar',
            'fuera_zona' => 'Fuera de la zona',
            default => 'Ubicación no disponible',
        };
    }
}
