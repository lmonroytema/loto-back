<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\Permission\Models\Role;
use Carbon\Carbon;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('permission:manage_users')->except(['index', 'show']);
    }

    /**
     * Listar usuarios con filtros y paginación
     */
    public function index(Request $request)
    {
        $users = QueryBuilder::for(User::class)
            ->with(['roles', 'permissions'])
            ->allowedFilters([
                'name',
                'email',
                'employee_id',
                'department',
                'position',
                AllowedFilter::exact('is_active'),
                AllowedFilter::scope('role'),
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('name', 'like', "%{$value}%")
                          ->orWhere('email', 'like', "%{$value}%")
                          ->orWhere('employee_id', 'like', "%{$value}%")
                          ->orWhere('department', 'like', "%{$value}%");
                    });
                }),
            ])
            ->allowedSorts(['name', 'email', 'employee_id', 'department', 'created_at'])
            ->defaultSort('name')
            ->paginate($request->get('per_page', 15));

        return response()->json($users);
    }

    /**
     * Crear nuevo usuario
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'employee_id' => 'required|string|max:50|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'department' => 'required|string|max:100',
            'position' => 'required|string|max:100',
            'supervisor_id' => 'nullable|exists:users,id',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        // Verificar que el supervisor existe y está activo
        if ($request->supervisor_id) {
            $supervisor = User::find($request->supervisor_id);
            if (!$supervisor || !$supervisor->is_active) {
                return response()->json([
                    'message' => 'El supervisor seleccionado no es válido o no está activo'
                ], 422);
            }
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'employee_id' => $request->employee_id,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'department' => $request->department,
            'position' => $request->position,
            'supervisor_id' => $request->supervisor_id,
            'is_active' => $request->get('is_active', true),
            'email_verified_at' => now(),
        ]);

        // Asignar roles
        $user->assignRole($request->roles);

        $user->load(['roles', 'permissions', 'supervisor']);

        return response()->json([
            'message' => 'Usuario creado exitosamente',
            'user' => $user
        ], 201);
    }

    /**
     * Mostrar usuario específico
     */
    public function show(User $user)
    {
        $user->load([
            'roles',
            'permissions',
            'supervisor',
            'subordinates' => function ($query) {
                $query->where('is_active', true);
            }
        ]);

        // Estadísticas del usuario
        $stats = [
            'total_lockouts_created' => $user->lockouts()->count(),
            'active_lockouts' => $user->activeLockouts()->count(),
            'lockouts_this_month' => $user->lockouts()
                ->whereMonth('created_at', Carbon::now()->month)
                ->count(),
            'total_lockouts_released' => $user->releasedLockouts()->count(),
            'fs82_records_created' => $user->fs82Records()->count(),
            'fs82_records_authorized' => $user->authorizedFs82Records()->count(),
        ];

        // Bloqueos recientes
        $recentLockouts = $user->lockouts()
            ->with(['equipment'])
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'user' => $user,
            'stats' => $stats,
            'recent_lockouts' => $recentLockouts,
        ]);
    }

    /**
     * Actualizar usuario
     */
    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id)
            ],
            'employee_id' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('users')->ignore($user->id)
            ],
            'password' => 'sometimes|nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'department' => 'sometimes|required|string|max:100',
            'position' => 'sometimes|required|string|max:100',
            'supervisor_id' => 'nullable|exists:users,id',
            'roles' => 'sometimes|required|array|min:1',
            'roles.*' => 'exists:roles,name',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        // Verificar que no se asigne como supervisor a sí mismo
        if ($request->supervisor_id && $request->supervisor_id == $user->id) {
            return response()->json([
                'message' => 'Un usuario no puede ser supervisor de sí mismo'
            ], 422);
        }

        // Verificar que el supervisor existe y está activo
        if ($request->supervisor_id) {
            $supervisor = User::find($request->supervisor_id);
            if (!$supervisor || !$supervisor->is_active) {
                return response()->json([
                    'message' => 'El supervisor seleccionado no es válido o no está activo'
                ], 422);
            }
        }

        // Si se está desactivando el usuario, verificar que no tenga bloqueos activos
        if ($request->has('is_active') && !$request->is_active) {
            $activeLockouts = $user->activeLockouts()->count();
            if ($activeLockouts > 0) {
                return response()->json([
                    'message' => "No se puede desactivar el usuario porque tiene {$activeLockouts} bloqueo(s) activo(s)"
                ], 422);
            }
        }

        $updateData = $request->only([
            'name', 'email', 'employee_id', 'phone', 
            'department', 'position', 'supervisor_id', 'is_active'
        ]);

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        // Actualizar roles si se proporcionan
        if ($request->has('roles')) {
            $user->syncRoles($request->roles);
        }

        $user->load(['roles', 'permissions', 'supervisor']);

        return response()->json([
            'message' => 'Usuario actualizado exitosamente',
            'user' => $user
        ]);
    }

    /**
     * Eliminar usuario (soft delete)
     */
    public function destroy(User $user)
    {
        // Verificar que no tenga bloqueos activos
        $activeLockouts = $user->activeLockouts()->count();
        if ($activeLockouts > 0) {
            return response()->json([
                'message' => "No se puede eliminar el usuario porque tiene {$activeLockouts} bloqueo(s) activo(s)"
            ], 422);
        }

        // Verificar que no sea supervisor de otros usuarios activos
        $subordinates = $user->subordinates()->where('is_active', true)->count();
        if ($subordinates > 0) {
            return response()->json([
                'message' => "No se puede eliminar el usuario porque es supervisor de {$subordinates} usuario(s) activo(s)"
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado exitosamente'
        ]);
    }

    /**
     * Obtener roles disponibles
     */
    public function roles()
    {
        $roles = Role::with('permissions')->get();
        
        return response()->json([
            'roles' => $roles
        ]);
    }

    /**
     * Obtener supervisores disponibles
     */
    public function supervisors()
    {
        $supervisors = User::where('is_active', true)
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', ['hse_manager', 'supervisor']);
            })
            ->select('id', 'name', 'employee_id', 'department', 'position')
            ->orderBy('name')
            ->get();

        return response()->json([
            'supervisors' => $supervisors
        ]);
    }

    /**
     * Activar/Desactivar usuario
     */
    public function toggleStatus(User $user)
    {
        if (!$user->is_active) {
            // Activar usuario
            $user->update(['is_active' => true]);
            $message = 'Usuario activado exitosamente';
        } else {
            // Verificar que no tenga bloqueos activos antes de desactivar
            $activeLockouts = $user->activeLockouts()->count();
            if ($activeLockouts > 0) {
                return response()->json([
                    'message' => "No se puede desactivar el usuario porque tiene {$activeLockouts} bloqueo(s) activo(s)"
                ], 422);
            }

            $user->update(['is_active' => false]);
            $message = 'Usuario desactivado exitosamente';
        }

        return response()->json([
            'message' => $message,
            'user' => $user
        ]);
    }

    /**
     * Restablecer contraseña
     */
    public function resetPassword(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'message' => 'Contraseña restablecida exitosamente'
        ]);
    }

    /**
     * Obtener estadísticas de usuarios
     */
    public function stats()
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'users_with_active_lockouts' => User::whereHas('activeLockouts')->count(),
            'users_by_department' => User::where('is_active', true)
                ->selectRaw('department, COUNT(*) as count')
                ->groupBy('department')
                ->orderByDesc('count')
                ->get(),
            'users_by_role' => User::where('is_active', true)
                ->join('model_has_roles', 'users.id', '=', 'model_has_roles.model_id')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->selectRaw('roles.name as role, COUNT(*) as count')
                ->groupBy('roles.name')
                ->orderByDesc('count')
                ->get(),
        ];

        return response()->json($stats);
    }
}
