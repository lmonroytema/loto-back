<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Equipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'department',
        'energy_types',
        'status',
        'location',
        'lockout_points',
        'equipment_code',
        'safety_notes',
        'is_active',
    ];

    protected $casts = [
        'energy_types' => 'array',
        'lockout_points' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Boot del modelo para generar código automáticamente
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($equipment) {
            if (empty($equipment->equipment_code)) {
                $equipment->equipment_code = 'EQ-' . strtoupper(Str::random(8));
            }
        });
    }

    /**
     * Relación: Bloqueos de este equipo
     */
    public function lockouts()
    {
        return $this->hasMany(Lockout::class);
    }

    /**
     * Relación: Bloqueo activo actual
     */
    public function activeLockout()
    {
        return $this->hasOne(Lockout::class)->where('status', 'activo');
    }

    /**
     * Verificar si el equipo está actualmente bloqueado
     */
    public function isLocked(): bool
    {
        return $this->status === 'bloqueado' && $this->activeLockout()->exists();
    }

    /**
     * Verificar si el equipo está disponible para bloqueo
     */
    public function isAvailable(): bool
    {
        return $this->status === 'disponible' && $this->is_active;
    }

    /**
     * Obtener el historial de bloqueos
     */
    public function lockoutHistory()
    {
        return $this->lockouts()
                    ->with(['creator', 'workers'])
                    ->orderBy('created_at', 'desc');
    }

    /**
     * Scope para equipos activos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para equipos por departamento
     */
    public function scopeByDepartment($query, $department)
    {
        return $query->where('department', $department);
    }

    /**
     * Scope para equipos disponibles
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', 'disponible')->where('is_active', true);
    }
}
