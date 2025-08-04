<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Fs03Record extends Model
{
    use HasFactory;

    protected $fillable = [
        'lockout_id',
        'created_by',
        'work_description',
        'safety_measures',
        'energy_sources',
        'isolation_points',
        'verification_steps',
        'geolocation',
        'inspection_images',
        'notes',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'safety_measures' => 'array',
        'energy_sources' => 'array',
        'isolation_points' => 'array',
        'verification_steps' => 'array',
        'geolocation' => 'array',
        'inspection_images' => 'array',
        'completed_at' => 'datetime',
    ];

    /**
     * Relación con el bloqueo
     */
    public function lockout()
    {
        return $this->belongsTo(Lockout::class);
    }

    /**
     * Relación con el usuario que creó el registro
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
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
     * Obtener URLs completas de las imágenes
     */
    public function getInspectionImagesUrlsAttribute()
    {
        if (!$this->inspection_images) {
            return [];
        }

        return array_map(function ($path) {
            return asset('storage/' . $path);
        }, $this->inspection_images);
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
}