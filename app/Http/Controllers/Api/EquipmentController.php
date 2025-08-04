<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;

class EquipmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $equipment = QueryBuilder::for(Equipment::class)
            ->allowedFilters([
                'name',
                'department',
                'status',
                'location',
                'is_active'
            ])
            ->allowedSorts([
                'name',
                'department',
                'status',
                'created_at'
            ])
            ->with(['activeLockout.creator', 'activeLockout.workers'])
            ->paginate($request->get('per_page', 15));

        return response()->json($equipment);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'department' => 'required|string|max:100',
            'energy_types' => 'required|array',
            'energy_types.*' => 'string|in:electrical,mechanical,hydraulic,pneumatic,thermal,chemical,gravitational',
            'location' => 'required|string|max:255',
            'lockout_points' => 'required|array',
            'lockout_points.*.name' => 'required|string',
            'lockout_points.*.type' => 'required|string',
            'lockout_points.*.description' => 'nullable|string',
            'safety_notes' => 'nullable|string',
        ]);

        $equipment = Equipment::create($request->all());

        return response()->json([
            'message' => 'Equipo creado exitosamente',
            'equipment' => $equipment
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Equipment $equipment)
    {
        $equipment->load([
            'lockouts' => function ($query) {
                $query->with(['creator', 'workers', 'releaser'])
                      ->orderBy('created_at', 'desc')
                      ->limit(10);
            },
            'activeLockout.creator',
            'activeLockout.workers'
        ]);

        return response()->json([
            'equipment' => $equipment,
            'lockout_history' => $equipment->lockouts,
            'is_locked' => $equipment->isLocked(),
            'is_available' => $equipment->isAvailable(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Equipment $equipment)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string',
            'department' => 'sometimes|string|max:100',
            'energy_types' => 'sometimes|array',
            'energy_types.*' => 'string|in:electrical,mechanical,hydraulic,pneumatic,thermal,chemical,gravitational',
            'location' => 'sometimes|string|max:255',
            'lockout_points' => 'sometimes|array',
            'lockout_points.*.name' => 'required|string',
            'lockout_points.*.type' => 'required|string',
            'lockout_points.*.description' => 'nullable|string',
            'safety_notes' => 'sometimes|nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        // No permitir actualizar si está bloqueado
        if ($equipment->isLocked() && $request->has(['energy_types', 'lockout_points'])) {
            return response()->json([
                'message' => 'No se puede modificar la configuración de energía mientras el equipo está bloqueado'
            ], 422);
        }

        $equipment->update($request->all());

        return response()->json([
            'message' => 'Equipo actualizado exitosamente',
            'equipment' => $equipment
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Equipment $equipment)
    {
        // No permitir eliminar si está bloqueado
        if ($equipment->isLocked()) {
            return response()->json([
                'message' => 'No se puede eliminar un equipo que está actualmente bloqueado'
            ], 422);
        }

        // Verificar si tiene historial de bloqueos
        if ($equipment->lockouts()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un equipo con historial de bloqueos. Considere desactivarlo en su lugar.'
            ], 422);
        }

        $equipment->delete();

        return response()->json([
            'message' => 'Equipo eliminado exitosamente'
        ]);
    }

    /**
     * Obtener equipos disponibles para bloqueo
     */
    public function available()
    {
        $equipment = Equipment::available()
            ->active()
            ->select(['id', 'name', 'department', 'location', 'energy_types', 'lockout_points'])
            ->get();

        return response()->json($equipment);
    }

    /**
     * Obtener estadísticas del equipo
     */
    public function stats(Equipment $equipment)
    {
        $stats = [
            'total_lockouts' => $equipment->lockouts()->count(),
            'active_lockouts' => $equipment->lockouts()->active()->count(),
            'average_lockout_duration' => $equipment->lockouts()
                ->whereNotNull('actual_end_time')
                ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, start_time, actual_end_time)) as avg_duration')
                ->value('avg_duration'),
            'last_lockout' => $equipment->lockouts()
                ->latest()
                ->with('creator')
                ->first(),
            'most_common_work_type' => $equipment->lockouts()
                ->selectRaw('work_type, COUNT(*) as count')
                ->groupBy('work_type')
                ->orderBy('count', 'desc')
                ->first(),
        ];

        return response()->json($stats);
    }
}
