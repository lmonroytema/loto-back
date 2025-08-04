<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'employee_id',
        'role',
        'department',
        'phone',
        'is_active',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relación: Bloqueos creados por este usuario
     */
    public function lockouts()
    {
        return $this->hasMany(Lockout::class, 'created_by');
    }

    /**
     * Relación: Bloqueos activos donde participa este usuario
     */
    public function activeLockouts()
    {
        return $this->belongsToMany(Lockout::class, 'lockout_workers')
                    ->wherePivot('left_at', null)
                    ->withPivot(['joined_at', 'join_notes']);
    }

    /**
     * Relación: Todos los bloqueos donde ha participado
     */
    public function lockoutParticipations()
    {
        return $this->belongsToMany(Lockout::class, 'lockout_workers')
                    ->withPivot(['joined_at', 'left_at', 'join_notes', 'leave_notes'])
                    ->withTimestamps();
    }

    /**
     * Relación: Registros FS-82 autorizados por este usuario
     */
    public function authorizedFs82Records()
    {
        return $this->hasMany(Fs82Record::class, 'authorized_by');
    }

    /**
     * Verificar si el usuario puede crear bloqueos
     */
    public function canCreateLockouts(): bool
    {
        return in_array($this->role, ['supervisor', 'hse_manager']);
    }

    /**
     * Verificar si el usuario puede liberar bloqueos
     */
    public function canReleaseLockouts(): bool
    {
        return in_array($this->role, ['supervisor', 'hse_manager']);
    }

    /**
     * Verificar si el usuario puede autorizar rotura de candados
     */
    public function canAuthorizeFs82(): bool
    {
        return $this->role === 'hse_manager';
    }
}
