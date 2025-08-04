<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lockout;
use App\Models\Equipment;
use App\Models\User;
use App\Models\Fs03Record;
use App\Models\Fs81Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class FormController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Generar formulario FS-03 (Formulario de Bloqueo)
     */
    public function generateFS03(Request $request, $lockout_id)
    {
        try {
            $lockout = Lockout::with(['equipment', 'creator', 'workers'])->findOrFail($lockout_id);
            
            // Verificar permisos
            if (!$request->user()->canCreateLockouts() && $lockout->created_by !== $request->user()->id) {
                return response()->json(['message' => 'No autorizado'], 403);
            }

            $data = [
                'lockout' => $lockout,
                'equipment' => $lockout->equipment,
                'creator' => $lockout->creator,
                'workers' => $lockout->workers,
                'generated_at' => Carbon::now(),
                'generated_by' => $request->user(),
            ];

            if ($request->get('format') === 'pdf') {
                $pdf = Pdf::loadView('forms.fs03', $data);
                return $pdf->download("FS-03-{$lockout->lockout_code}.pdf");
            }

            return response()->json([
                'data' => $data,
                'download_url' => route('api.forms.fs03.pdf', $lockout_id)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al generar formulario FS-03',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear registro FS-03 con geolocalización e imágenes
     */
    public function createFS03(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lockout_id' => 'required|exists:lockouts,id',
            'work_description' => 'required|string|max:1000',
            'safety_measures' => 'required|array',
            'energy_sources' => 'required|array',
            'isolation_points' => 'required|array',
            'verification_steps' => 'required|array',
            'geolocation' => 'required|array',
            'geolocation.latitude' => 'required|numeric|between:-90,90',
            'geolocation.longitude' => 'required|numeric|between:-180,180',
            'geolocation.accuracy' => 'nullable|numeric',
            'inspection_images' => 'nullable|array|max:5',
            'inspection_images.*' => 'image|mimes:jpeg,png,jpg|max:5120', // 5MB max
            'notes' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Datos de validación incorrectos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $lockout = Lockout::findOrFail($request->lockout_id);
            
            // Verificar permisos
            if (!$request->user()->canCreateLockouts() && $lockout->created_by !== $request->user()->id) {
                return response()->json(['message' => 'No autorizado'], 403);
            }

            // Procesar imágenes de inspección
            $imagesPaths = [];
            if ($request->hasFile('inspection_images')) {
                foreach ($request->file('inspection_images') as $index => $image) {
                    $filename = 'fs03_' . $lockout->id . '_' . time() . '_' . $index . '.' . $image->getClientOriginalExtension();
                    $path = $image->storeAs('forms/fs03/images', $filename, 'public');
                    $imagesPaths[] = $path;
                }
            }

            // Crear registro FS-03
            $fs03Record = Fs03Record::create([
                'lockout_id' => $request->lockout_id,
                'created_by' => $request->user()->id,
                'work_description' => $request->work_description,
                'safety_measures' => $request->safety_measures,
                'energy_sources' => $request->energy_sources,
                'isolation_points' => $request->isolation_points,
                'verification_steps' => $request->verification_steps,
                'geolocation' => $request->geolocation,
                'inspection_images' => $imagesPaths,
                'notes' => $request->notes,
                'status' => 'completed',
                'completed_at' => Carbon::now(),
            ]);

            return response()->json([
                'message' => 'Formulario FS-03 creado exitosamente',
                'data' => $fs03Record->load(['lockout.equipment', 'creator'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al crear formulario FS-03',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportar formulario FS-81 (Formulario de Liberación)
     */
    public function exportFS81(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lockout_ids' => 'required|array',
            'lockout_ids.*' => 'exists:lockouts,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Datos de validación incorrectos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $query = Lockout::with(['equipment', 'creator', 'workers'])
                ->whereIn('id', $request->lockout_ids);

            if ($request->date_from) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->date_to) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            $lockouts = $query->get();

            $data = [
                'lockouts' => $lockouts,
                'generated_at' => Carbon::now(),
                'generated_by' => $request->user(),
                'period' => [
                    'from' => $request->date_from,
                    'to' => $request->date_to,
                ]
            ];

            if ($request->get('format') === 'pdf') {
                $pdf = Pdf::loadView('forms.fs81', $data);
                return $pdf->download("FS-81-" . Carbon::now()->format('Y-m-d') . ".pdf");
            }

            return response()->json([
                'data' => $data,
                'download_url' => route('api.forms.fs81.pdf') . '?' . http_build_query($request->only(['lockout_ids', 'date_from', 'date_to', 'format' => 'pdf']))
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al exportar formulario FS-81',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear registro FS-81 con geolocalización e imágenes
     */
    public function createFS81(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lockout_id' => 'required|exists:lockouts,id',
            'release_reason' => 'required|string|max:1000',
            'verification_checklist' => 'required|array',
            'final_inspection' => 'required|array',
            'equipment_condition' => 'required|string|in:normal,requires_attention,maintenance_needed',
            'geolocation' => 'required|array',
            'geolocation.latitude' => 'required|numeric|between:-90,90',
            'geolocation.longitude' => 'required|numeric|between:-180,180',
            'geolocation.accuracy' => 'nullable|numeric',
            'release_images' => 'nullable|array|max:5',
            'release_images.*' => 'image|mimes:jpeg,png,jpg|max:5120', // 5MB max
            'notes' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Datos de validación incorrectos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $lockout = Lockout::findOrFail($request->lockout_id);
            
            // Verificar permisos para liberar
            if (!$request->user()->canReleaseLockouts() && $lockout->created_by !== $request->user()->id) {
                return response()->json(['message' => 'No autorizado para liberar este bloqueo'], 403);
            }

            // Verificar que el bloqueo esté activo
            if ($lockout->status !== 'active') {
                return response()->json(['message' => 'El bloqueo no está activo'], 422);
            }

            // Procesar imágenes de liberación
            $imagesPaths = [];
            if ($request->hasFile('release_images')) {
                foreach ($request->file('release_images') as $index => $image) {
                    $filename = 'fs81_' . $lockout->id . '_' . time() . '_' . $index . '.' . $image->getClientOriginalExtension();
                    $path = $image->storeAs('forms/fs81/images', $filename, 'public');
                    $imagesPaths[] = $path;
                }
            }

            // Crear registro FS-81
            $fs81Record = Fs81Record::create([
                'lockout_id' => $request->lockout_id,
                'released_by' => $request->user()->id,
                'release_reason' => $request->release_reason,
                'verification_checklist' => $request->verification_checklist,
                'final_inspection' => $request->final_inspection,
                'equipment_condition' => $request->equipment_condition,
                'geolocation' => $request->geolocation,
                'release_images' => $imagesPaths,
                'notes' => $request->notes,
                'status' => 'completed',
                'released_at' => Carbon::now(),
            ]);

            // Actualizar el estado del bloqueo
            $lockout->update([
                'status' => 'released',
                'actual_end_time' => Carbon::now(),
            ]);

            // Actualizar el estado del equipo
            $lockout->equipment->update([
                'status' => 'available'
            ]);

            return response()->json([
                'message' => 'Formulario FS-81 creado y bloqueo liberado exitosamente',
                'data' => $fs81Record->load(['lockout.equipment', 'releasedBy'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al crear formulario FS-81',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener formularios FS-03
     */
    public function getFS03Records(Request $request)
    {
        $query = Fs03Record::with(['lockout.equipment', 'creator']);

        if ($request->lockout_id) {
            $query->where('lockout_id', $request->lockout_id);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $records = $query->latest()->paginate(15);

        return response()->json($records);
    }

    /**
     * Obtener formularios FS-81
     */
    public function getFS81Records(Request $request)
    {
        $query = Fs81Record::with(['lockout.equipment', 'releasedBy']);

        if ($request->lockout_id) {
            $query->where('lockout_id', $request->lockout_id);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $records = $query->latest()->paginate(15);

        return response()->json($records);
    }
}