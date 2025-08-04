<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;

class Lockout extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_id',
        'created_by',
        'status',
        'work_type',
        'work_description',
        'estimated_duration',
        'start_time',
        'estimated_end_time',
        'actual_end_time',
        'notes',
        'lockout_code',
        'energy_sources_blocked',
        'is_emergency',
        'release_notes',
        'released_by',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'estimated_end_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'energy_sources_blocked' => 'array',
        'is_emergency' => 'boolean',
        'estimated_duration' => 'integer',
    ];

    /**
     * Boot del modelo para generar código automáticamente
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($lockout) {
            if (empty($lockout->lockout_code)) {
                $lockout->lockout_code = 'LOTO-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            }
            
            if (empty($lockout->start_time)) {
                $lockout->start_time = now();
            }
            
            if (empty($lockout->estimated_end_time) && $lockout->estimated_duration) {
                $lockout->estimated_end_time = Carbon::parse($lockout->start_time)
                    ->addMinutes($lockout->estimated_duration);
            }
        });
    }

    /**
     * Relación: Equipo bloqueado
     */
    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    /**
     * Relación: Usuario que creó el bloqueo
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relación: Usuario que liberó el bloqueo
     */
    public function releaser()
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    /**
     * Relación: Trabajadores participando en el bloqueo
     */
    public function workers()
    {
        return $this->belongsToMany(User::class, 'lockout_workers')
                    ->withPivot(['joined_at', 'left_at', 'join_notes', 'leave_notes'])
                    ->withTimestamps();
    }

    /**
     * Relación: Trabajadores actualmente en el bloqueo
     */
    public function activeWorkers()
    {
        return $this->workers()->wherePivot('left_at', null);
    }

    /**
     * Relación: Registros FS-82 asociados
     */
    public function fs82Records()
    {
        return $this->hasMany(Fs82Record::class);
    }

    /**
     * Verificar si el bloqueo está activo
     */
    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'activo', 'extendido']);
    }

    /**
     * Verificar si el bloqueo está próximo a vencer
     */
    public function isExpiringSoon(): bool
    {
        if (!$this->isActive()) {
            return false;
        }
        
        $warningMinutes = config('loto.warning_before_expiry', 60);
        return $this->estimated_end_time->diffInMinutes(now()) <= $warningMinutes;
    }

    /**
     * Verificar si el bloqueo está vencido
     */
    public function isExpired(): bool
    {
        return $this->isActive() && $this->estimated_end_time->isPast();
    }

    /**
     * Extender el bloqueo
     */
    public function extend(int $additionalMinutes, ?string $reason = null): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        $this->estimated_end_time = $this->estimated_end_time->addMinutes($additionalMinutes);
        $this->status = 'extendido';
        $this->notes = ($this->notes ? $this->notes . "\n" : '') . 
                      "Extendido {$additionalMinutes} minutos. Razón: " . ($reason ?? 'No especificada');
        
        return $this->save();
    }

    /**
     * Liberar el bloqueo
     */
    public function release(int $userId, ?string $notes = null): bool
    {
        if (!$this->isActive() && $this->status !== 'extendido') {
            return false;
        }

        $this->status = 'liberado';
        $this->actual_end_time = now();
        $this->released_by = $userId;
        $this->release_notes = $notes;

        // Marcar que todos los trabajadores han salido
        $this->workers()->wherePivot('left_at', null)->updateExistingPivot(
            $this->workers()->wherePivot('left_at', null)->pluck('users.id'),
            ['left_at' => now()]
        );

        // Cambiar estado del equipo
        $this->equipment->update(['status' => 'disponible']);

        return $this->save();
    }

    /**
     * Scope para bloqueos activos
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['active', 'activo', 'extendido']);
    }

    /**
     * Scope para bloqueos próximos a vencer
     */
    public function scopeExpiringSoon($query, int $minutes = 60)
    {
        return $query->active()
                    ->where('estimated_end_time', '<=', now()->addMinutes($minutes));
    }

    /**
     * Scope para bloqueos vencidos
     */
    public function scopeExpired($query)
    {
        return $query->active()
                    ->where('estimated_end_time', '<', now());
    }
}
