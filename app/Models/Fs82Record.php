<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fs82Record extends Model
{
    use HasFactory;

    protected $fillable = [
        'lockout_id',
        'authorized_by',
        'reason',
        'broken_at',
        'verification_notes',
        'worker_contacted',
        'contact_attempts',
        'lock_serial_number',
        'witnesses',
    ];

    protected $casts = [
        'broken_at' => 'datetime',
        'worker_contacted' => 'boolean',
        'witnesses' => 'array',
    ];

    /**
     * Relación: Bloqueo asociado
     */
    public function lockout()
    {
        return $this->belongsTo(Lockout::class);
    }

    /**
     * Relación: Usuario que autorizó la rotura
     */
    public function authorizer()
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    /**
     * Obtener los testigos como usuarios
     */
    public function witnessUsers()
    {
        if (empty($this->witnesses)) {
            return collect();
        }
        
        return User::whereIn('id', $this->witnesses)->get();
    }

    /**
     * Agregar un testigo
     */
    public function addWitness(User $user): bool
    {
        $witnesses = $this->witnesses ?? [];
        
        if (!in_array($user->id, $witnesses)) {
            $witnesses[] = $user->id;
            $this->witnesses = $witnesses;
            return $this->save();
        }
        
        return false;
    }

    /**
     * Marcar como contactado al trabajador
     */
    public function markWorkerContacted(?string $contactDetails = null): bool
    {
        $this->worker_contacted = true;
        
        if ($contactDetails) {
            $attempts = $this->contact_attempts ? $this->contact_attempts . "\n" : '';
            $this->contact_attempts = $attempts . now()->format('Y-m-d H:i:s') . ': ' . $contactDetails;
        }
        
        return $this->save();
    }

    /**
     * Scope para registros por fecha
     */
    public function scopeByDate($query, $date)
    {
        return $query->whereDate('broken_at', $date);
    }

    /**
     * Scope para registros donde el trabajador fue contactado
     */
    public function scopeWorkerContacted($query)
    {
        return $query->where('worker_contacted', true);
    }
}
