<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLotoPermissions
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permission
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'No autenticado'
            ], 401);
        }

        // Verificar si el usuario tiene el permiso específico
        if (!$user->can($permission)) {
            return response()->json([
                'message' => 'No tienes permisos para realizar esta acción',
                'required_permission' => $permission
            ], 403);
        }

        // Verificaciones adicionales específicas del sistema LOTO
        switch ($permission) {
            case 'create_lockouts':
                if (!$this->canCreateLockouts($user)) {
                    return response()->json([
                        'message' => 'No puedes crear bloqueos en este momento'
                    ], 403);
                }
                break;

            case 'release_lockouts':
                if (!$this->canReleaseLockouts($user, $request)) {
                    return response()->json([
                        'message' => 'No puedes liberar este bloqueo'
                    ], 403);
                }
                break;

            case 'authorize_fs82':
                if (!$this->canAuthorizeFs82($user)) {
                    return response()->json([
                        'message' => 'No puedes autorizar registros FS-82'
                    ], 403);
                }
                break;

            case 'manage_equipment':
                if (!$this->canManageEquipment($user, $request)) {
                    return response()->json([
                        'message' => 'No puedes gestionar este equipo'
                    ], 403);
                }
                break;
        }

        return $next($request);
    }

    /**
     * Verificar si el usuario puede crear bloqueos
     */
    private function canCreateLockouts($user): bool
    {
        // El usuario debe estar activo
        if (!$user->is_active) {
            return false;
        }

        // Verificar si el usuario no tiene demasiados bloqueos activos
        $activeLockouts = $user->lockouts()->active()->count();
        $maxActiveLockouts = config('loto.max_active_lockouts_per_user', 5);

        return $activeLockouts < $maxActiveLockouts;
    }

    /**
     * Verificar si el usuario puede liberar bloqueos
     */
    private function canReleaseLockouts($user, $request): bool
    {
        // Si es una ruta específica de bloqueo, verificar permisos adicionales
        if ($request->route('lockout')) {
            $lockout = $request->route('lockout');
            
            // El creador del bloqueo siempre puede liberarlo
            if ($lockout->created_by === $user->id) {
                return true;
            }

            // Los supervisores y gerentes HSE pueden liberar cualquier bloqueo
            return $user->hasAnyRole(['supervisor', 'hse_manager']);
        }

        return true;
    }

    /**
     * Verificar si el usuario puede autorizar FS-82
     */
    private function canAuthorizeFs82($user): bool
    {
        // Solo supervisores y gerentes HSE pueden autorizar FS-82
        return $user->hasAnyRole(['supervisor', 'hse_manager']);
    }

    /**
     * Verificar si el usuario puede gestionar equipos
     */
    private function canManageEquipment($user, $request): bool
    {
        // Si es una actualización o eliminación, verificar si el equipo está bloqueado
        if (in_array($request->method(), ['PUT', 'PATCH', 'DELETE'])) {
            $equipment = $request->route('equipment');
            
            if ($equipment && $equipment->isLocked()) {
                // Solo gerentes HSE pueden modificar equipos bloqueados
                return $user->hasRole('hse_manager');
            }
        }

        return true;
    }
}
