<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Fs81Record extends Model
{
    use HasFactory;

    protected $fillable = [
        'lockout_id',
        'released_by',
        'release_reason',
        'verification_checklist',
        'final_inspection',
        'equipment_condition',
        'geolocation',
        'release_images',
        'notes',
        'status',
        'released_at',
    ];

    protected $casts = [
        'verification_checklist' => 'array',
        'final_inspection' => 'array',
        'geolocation' => 'array',
        'release_images' => 'array',
        'released_at' => 'datetime',
    ];

    /**
     * Relación con el bloqueo
     */
    public function lockout()
    {
        return $this->belongsTo(Lockout::class);
    }

    /**
     * Relación con el usuario que liberó el bloqueo
     */
    public function releasedBy()
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    /**
     * Scope para registros completados
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope para registros de hoy
     */
    public function scopeToday($query)
    {
        return $query->whereDate('created_at', Carbon::today());
    }

    /**
     * Scope para registros de esta semana
     */
    public function scopeThisWeek($query)
    {
        return $query->where('created_at', '>=', Carbon::now()->startOfWeek());
    }

    /**
     * Scope para equipos que requieren atención
     */
    public function scopeRequiresAttention($query)
    {
        return $query->whereIn('equipment_condition', ['requires_attention', 'maintenance_needed']);
    }

    /**
     * Obtener URLs completas de las imágenes
     */
    public function getReleaseImagesUrlsAttribute()
    {
        if (!$this->release_images) {
            return [];
        }

        return array_map(function ($path) {
            return asset('storage/' . $path);
        }, $this->release_images);
    }

    /**
     * Verificar si tiene geolocalización válida
     */
    public function hasValidGeolocation()
    {
        return isset($this->geolocation['latitude']) && 
               isset($this->geolocation['longitude']) &&
               is_numeric($this->geolocation['latitude']) &&
               is_numeric($this->geolocation['longitude']);
    }

    /**
     * Obtener coordenadas formateadas
     */
    public function getFormattedCoordinates()
    {
        if (!$this->hasValidGeolocation()) {
            return null;
        }

        return [
            'latitude' => round($this->geolocation['latitude'], 6),
            'longitude' => round($this->geolocation['longitude'], 6),
            'accuracy' => $this->geolocation['accuracy'] ?? null,
        ];
    }

    /**
     * Verificar si el equipo requiere atención
     */
    public function requiresAttention()
    {
        return in_array($this->equipment_condition, ['requires_attention', 'maintenance_needed']);
    }

    /**
     * Obtener el color del estado del equipo
     */
    public function getEquipmentConditionColorAttribute()
    {
        return match($this->equipment_condition) {
            'normal' => 'green',
            'requires_attention' => 'yellow',
            'maintenance_needed' => 'red',
            default => 'gray'
        };
    }

    /**
     * Obtener el texto del estado del equipo
     */
    public function getEquipmentConditionTextAttribute()
    {
        return match($this->equipment_condition) {
            'normal' => 'Normal',
            'requires_attention' => 'Requiere Atención',
            'maintenance_needed' => 'Necesita Mantenimiento',
            default => 'Desconocido'
        };
    }
}