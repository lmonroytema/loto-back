<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LockoutWorker extends Model
{
    use HasFactory;

    protected $fillable = [
        'lockout_id',
        'user_id',
        'joined_at',
        'left_at',
        'join_notes',
        'leave_notes',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
    ];

    /**
     * Relación: Bloqueo
     */
    public function lockout()
    {
        return $this->belongsTo(Lockout::class);
    }

    /**
     * Relación: Usuario/Trabajador
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Verificar si el trabajador está actualmente en el bloqueo
     */
    public function isActive(): bool
    {
        return is_null($this->left_at);
    }

    /**
     * Marcar salida del trabajador
     */
    public function markExit(?string $notes = null): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        $this->left_at = now();
        $this->leave_notes = $notes;
        
        return $this->save();
    }

    /**
     * Scope para trabajadores activos
     */
    public function scopeActive($query)
    {
        return $query->whereNull('left_at');
    }
}
