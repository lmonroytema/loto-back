<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Lockout;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\QueryBuilder;

class LockoutController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $lockouts = QueryBuilder::for(Lockout::class)
            ->allowedFilters([
                'status',
                'work_type',
                'is_emergency',
                'equipment.department',
                'creator.name'
            ])
            ->allowedSorts([
                'created_at',
                'start_time',
                'estimated_end_time',
                'status'
            ])
            ->with(['equipment', 'creator', 'workers', 'releaser'])
            ->paginate($request->get('per_page', 15));

        return response()->json($lockouts);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'equipment_id' => 'required|exists:equipment,id',
            'work_type' => 'required|string|max:100',
            'work_description' => 'required|string',
            'estimated_duration' => 'required|integer|min:1|max:72',
            'energy_sources_blocked' => 'required|array',
            'energy_sources_blocked.*' => 'string',
            'is_emergency' => 'boolean',
            'notes' => 'nullable|string',
            'workers' => 'array',
            'workers.*' => 'exists:users,id'
        ]);

        // Verificar que el equipo esté disponible
        $equipment = Equipment::findOrFail($request->equipment_id);
        if (!$equipment->isAvailable()) {
            return response()->json([
                'message' => 'El equipo no está disponible para bloqueo'
            ], 422);
        }

        // Verificar permisos del usuario
        if (!$request->user()->canCreateLockouts()) {
            return response()->json([
                'message' => 'No tiene permisos para crear bloqueos'
            ], 403);
        }

        DB::beginTransaction();
        try {
            // Crear el bloqueo
            $lockout = Lockout::create([
                'equipment_id' => $request->equipment_id,
                'created_by' => $request->user()->id,
                'work_type' => $request->work_type,
                'work_description' => $request->work_description,
                'estimated_duration' => $request->estimated_duration,
                'energy_sources_blocked' => $request->energy_sources_blocked,
                'is_emergency' => $request->get('is_emergency', false),
                'notes' => $request->notes,
                'status' => 'activo'
            ]);

            // Agregar trabajadores
            if ($request->has('workers')) {
                foreach ($request->workers as $workerId) {
                    $lockout->workers()->attach($workerId, [
                        'joined_at' => now(),
                        'join_notes' => 'Asignado al crear el bloqueo'
                    ]);
                }
            }

            // Agregar al creador como trabajador si no está incluido
            if (!in_array($request->user()->id, $request->get('workers', []))) {
                $lockout->workers()->attach($request->user()->id, [
                    'joined_at' => now(),
                    'join_notes' => 'Creador del bloqueo'
                ]);
            }

            DB::commit();

            $lockout->load(['equipment', 'creator', 'workers']);

            return response()->json([
                'message' => 'Bloqueo creado exitosamente',
                'lockout' => $lockout
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'message' => 'Error al crear el bloqueo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Lockout $lockout)
    {
        $lockout->load([
            'equipment',
            'creator',
            'workers',
            'releaser',
            'fs82Records.authorizer'
        ]);

        return response()->json([
            'lockout' => $lockout,
            'is_active' => $lockout->isActive(),
            'is_expiring_soon' => $lockout->isExpiringSoon(),
            'is_expired' => $lockout->isExpired(),
            'can_extend' => $lockout->isActive() && !$lockout->isExpired(),
            'can_release' => $lockout->isActive(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Lockout $lockout)
    {
        // Solo permitir actualizar bloqueos activos
        if (!$lockout->isActive()) {
            return response()->json([
                'message' => 'Solo se pueden actualizar bloqueos activos'
            ], 422);
        }

        $request->validate([
            'work_description' => 'sometimes|string',
            'notes' => 'sometimes|nullable|string',
            'energy_sources_blocked' => 'sometimes|array',
            'energy_sources_blocked.*' => 'string',
        ]);

        $lockout->update($request->only([
            'work_description',
            'notes',
            'energy_sources_blocked'
        ]));

        return response()->json([
            'message' => 'Bloqueo actualizado exitosamente',
            'lockout' => $lockout->load(['equipment', 'creator', 'workers'])
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lockout $lockout)
    {
        // Solo permitir eliminar bloqueos que no han sido iniciados
        if ($lockout->status !== 'pending') {
            return response()->json([
                'message' => 'Solo se pueden eliminar bloqueos pendientes'
            ], 422);
        }

        $lockout->delete();

        return response()->json([
            'message' => 'Bloqueo eliminado exitosamente'
        ]);
    }

    /**
     * Extender duración del bloqueo
     */
    public function extend(Request $request, Lockout $lockout)
    {
        $request->validate([
            'additional_hours' => 'required|integer|min:1|max:24',
            'reason' => 'required|string|max:500'
        ]);

        if (!$lockout->isActive()) {
            return response()->json([
                'message' => 'Solo se pueden extender bloqueos activos'
            ], 422);
        }

        $maxExtensionHours = config('loto.max_extension_hours', 24);
        if ($request->additional_hours > $maxExtensionHours) {
            return response()->json([
                'message' => "No se puede extender más de {$maxExtensionHours} horas"
            ], 422);
        }

        $success = $lockout->extend($request->additional_hours, $request->reason);

        if ($success) {
            return response()->json([
                'message' => 'Bloqueo extendido exitosamente',
                'lockout' => $lockout->fresh()
            ]);
        }

        return response()->json([
            'message' => 'No se pudo extender el bloqueo'
        ], 422);
    }

    /**
     * Liberar bloqueo
     */
    public function release(Request $request, Lockout $lockout)
    {
        $request->validate([
            'release_notes' => 'required|string|max:1000'
        ]);

        if (!$lockout->isActive()) {
            return response()->json([
                'message' => 'Solo se pueden liberar bloqueos activos'
            ], 422);
        }

        // Verificar permisos
        if (!$request->user()->canReleaseLockouts()) {
            return response()->json([
                'message' => 'No tiene permisos para liberar bloqueos'
            ], 403);
        }

        $success = $lockout->release($request->user()->id, $request->release_notes);

        if ($success) {
            return response()->json([
                'message' => 'Bloqueo liberado exitosamente',
                'lockout' => $lockout->fresh()->load(['equipment', 'creator', 'releaser'])
            ]);
        }

        return response()->json([
            'message' => 'No se pudo liberar el bloqueo'
        ], 422);
    }

    /**
     * Agregar trabajador al bloqueo
     */
    public function addWorker(Request $request, Lockout $lockout)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'join_notes' => 'nullable|string|max:500'
        ]);

        if (!$lockout->isActive()) {
            return response()->json([
                'message' => 'Solo se pueden agregar trabajadores a bloqueos activos'
            ], 422);
        }

        // Verificar que el trabajador no esté ya en el bloqueo
        if ($lockout->workers()->where('user_id', $request->user_id)->exists()) {
            return response()->json([
                'message' => 'El trabajador ya está asignado a este bloqueo'
            ], 422);
        }

        $lockout->workers()->attach($request->user_id, [
            'joined_at' => now(),
            'join_notes' => $request->join_notes ?? 'Agregado manualmente'
        ]);

        return response()->json([
            'message' => 'Trabajador agregado exitosamente',
            'lockout' => $lockout->fresh()->load(['workers'])
        ]);
    }

    /**
     * Remover trabajador del bloqueo
     */
    public function removeWorker(Request $request, Lockout $lockout, User $user)
    {
        $request->validate([
            'leave_notes' => 'nullable|string|max:500'
        ]);

        if (!$lockout->isActive()) {
            return response()->json([
                'message' => 'Solo se pueden remover trabajadores de bloqueos activos'
            ], 422);
        }

        $lockoutWorker = $lockout->workers()
            ->where('user_id', $user->id)
            ->wherePivot('left_at', null)
            ->first();

        if (!$lockoutWorker) {
            return response()->json([
                'message' => 'El trabajador no está actualmente en este bloqueo'
            ], 422);
        }

        // Actualizar el registro pivot
        $lockout->workers()->updateExistingPivot($user->id, [
            'left_at' => now(),
            'leave_notes' => $request->leave_notes ?? 'Removido manualmente'
        ]);

        return response()->json([
            'message' => 'Trabajador removido exitosamente',
            'lockout' => $lockout->fresh()->load(['workers'])
        ]);
    }

    /**
     * Obtener bloqueos activos
     */
    public function active()
    {
        $lockouts = Lockout::active()
            ->with(['equipment', 'creator', 'workers'])
            ->orderBy('start_time')
            ->get();

        return response()->json($lockouts);
    }

    /**
     * Obtener bloqueos que expiran pronto
     */
    public function expiringSoon()
    {
        $lockouts = Lockout::expiringSoon()
            ->with(['equipment', 'creator', 'workers'])
            ->orderBy('estimated_end_time')
            ->get();

        return response()->json($lockouts);
    }

    /**
     * Obtener estadísticas de bloqueos
     */
    public function stats()
    {
        $stats = [
            'total_active' => Lockout::active()->count(),
            'expiring_soon' => Lockout::expiringSoon()->count(),
            'expired' => Lockout::expired()->count(),
            'total_today' => Lockout::whereDate('created_at', today())->count(),
            'by_department' => Lockout::join('equipment', 'lockouts.equipment_id', '=', 'equipment.id')
                ->selectRaw('equipment.department, COUNT(*) as count')
                ->where('lockouts.status', 'active')
                ->groupBy('equipment.department')
                ->get(),
            'by_work_type' => Lockout::selectRaw('work_type, COUNT(*) as count')
                ->where('status', 'active')
                ->groupBy('work_type')
                ->get(),
        ];

        return response()->json($stats);
    }
}
