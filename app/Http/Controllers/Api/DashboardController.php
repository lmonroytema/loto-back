<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lockout;
use App\Models\Equipment;
use App\Models\User;
use App\Models\Fs82Record;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    /**
     * Obtener datos generales del dashboard
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $today = Carbon::today();
            $thisWeek = Carbon::now()->startOfWeek();
            $thisMonth = Carbon::now()->startOfMonth();

            // Usar cache para estadísticas que no cambian frecuentemente
            $stats = cache()->remember('dashboard_stats_' . $user->id, 300, function () use ($today, $thisWeek, $thisMonth) {
                return [
                    'lockouts' => [
                        'active' => Lockout::where('status', 'active')->count(),
                        'today' => Lockout::whereDate('created_at', $today)->count(),
                        'this_week' => Lockout::where('created_at', '>=', $thisWeek)->count(),
                        'this_month' => Lockout::where('created_at', '>=', $thisMonth)->count(),
                        'expiring_soon' => Lockout::where('status', 'active')
                            ->where('estimated_end_time', '<=', Carbon::now()->addHours(2))
                            ->count(),
                        'expired' => Lockout::where('status', 'active')
                            ->where('estimated_end_time', '<', Carbon::now())
                            ->count(),
                    ],
                    'equipment' => [
                        'total' => Equipment::where('is_active', true)->count(),
                        'locked' => Equipment::where('status', 'locked')->count(),
                        'available' => Equipment::where('status', 'available')->count(),
                        'maintenance' => Equipment::where('status', 'maintenance')->count(),
                    ],
                    'users' => [
                        'total' => User::where('is_active', true)->count(),
                        'with_active_lockouts' => DB::table('lockout_workers')
                            ->whereNull('left_at')
                            ->distinct('user_id')
                            ->count(),
                    ],
                    'fs82_records' => [
                        'today' => Fs82Record::whereDate('created_at', $today)->count(),
                        'this_week' => Fs82Record::where('created_at', '>=', $thisWeek)->count(),
                        'pending_authorization' => Fs82Record::whereNull('authorized_by')->count(),
                    ]
                ];
            });

            // Bloqueos recientes (sin cache para datos en tiempo real)
            $recentLockouts = Lockout::select([
                'id', 'lockout_code', 'equipment_id', 'created_by', 'status', 
                'start_time', 'estimated_end_time'
            ])
            ->with([
                'equipment:id,name,equipment_code',
                'creator:id,name'
            ])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($lockout) {
                return [
                    'id' => $lockout->id,
                    'lockout_code' => $lockout->lockout_code,
                    'equipment_name' => $lockout->equipment->name,
                    'equipment_code' => $lockout->equipment->equipment_code,
                    'creator_name' => $lockout->creator->name,
                    'status' => $lockout->status,
                    'start_time' => $lockout->start_time,
                    'estimated_end_time' => $lockout->estimated_end_time,
                    'workers_count' => DB::table('lockout_workers')
                        ->where('lockout_id', $lockout->id)
                        ->whereNull('left_at')
                        ->count(),
                    'is_expiring_soon' => $lockout->estimated_end_time <= Carbon::now()->addHours(2),
                    'is_expired' => $lockout->estimated_end_time < Carbon::now(),
                ];
            });

            // Datos específicos del usuario actual
            $userStats = [
                'active_lockouts' => DB::table('lockout_workers')
                    ->where('user_id', $user->id)
                    ->whereNull('left_at')
                    ->count(),
                'total_lockouts_created' => Lockout::where('created_by', $user->id)->count(),
                'lockouts_this_month' => Lockout::where('created_by', $user->id)
                    ->where('created_at', '>=', $thisMonth)
                    ->count(),
                'can_create_lockouts' => $user->canCreateLockouts(),
                'can_release_lockouts' => $user->canReleaseLockouts(),
                'can_authorize_fs82' => $user->canAuthorizeFs82(),
            ];

            return response()->json([
                'stats' => $stats,
                'recent_lockouts' => $recentLockouts,
                'user_stats' => $userStats,
                'generated_at' => Carbon::now(),
            ]);

        } catch (\Exception $e) {
            Log::error('Dashboard error: ' . $e->getMessage(), [
                'user_id' => $request->user()->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al cargar el dashboard',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500);
        }
    }

    /**
     * Obtener alertas y notificaciones
     */
    public function alerts(Request $request)
    {
        $alerts = [];

        // Bloqueos próximos a expirar
        $expiringSoon = Lockout::expiringSoon()
            ->with(['equipment', 'creator'])
            ->get();

        foreach ($expiringSoon as $lockout) {
            $alerts[] = [
                'type' => 'warning',
                'category' => 'lockout_expiring',
                'title' => 'Bloqueo próximo a expirar',
                'message' => "El bloqueo {$lockout->lockout_code} del equipo {$lockout->equipment->name} expira pronto",
                'data' => [
                    'lockout_id' => $lockout->id,
                    'lockout_code' => $lockout->lockout_code,
                    'equipment_name' => $lockout->equipment->name,
                    'estimated_end_time' => $lockout->estimated_end_time,
                ],
                'created_at' => $lockout->created_at,
            ];
        }

        // Bloqueos expirados
        $expired = Lockout::expired()
            ->with(['equipment', 'creator'])
            ->get();

        foreach ($expired as $lockout) {
            $alerts[] = [
                'type' => 'danger',
                'category' => 'lockout_expired',
                'title' => 'Bloqueo expirado',
                'message' => "El bloqueo {$lockout->lockout_code} del equipo {$lockout->equipment->name} ha expirado",
                'data' => [
                    'lockout_id' => $lockout->id,
                    'lockout_code' => $lockout->lockout_code,
                    'equipment_name' => $lockout->equipment->name,
                    'estimated_end_time' => $lockout->estimated_end_time,
                ],
                'created_at' => $lockout->created_at,
            ];
        }

        // Registros FS-82 pendientes de autorización
        $pendingFs82 = Fs82Record::whereNull('authorized_by')
            ->with(['lockout.equipment'])
            ->get();

        foreach ($pendingFs82 as $record) {
            $alerts[] = [
                'type' => 'info',
                'category' => 'fs82_pending',
                'title' => 'FS-82 pendiente de autorización',
                'message' => "Registro FS-82 #{$record->id} requiere autorización",
                'data' => [
                    'fs82_id' => $record->id,
                    'record_code' => "FS82-{$record->id}",
                    'lockout_code' => $record->lockout->lockout_code,
                    'equipment_name' => $record->lockout->equipment->name,
                ],
                'created_at' => $record->created_at,
            ];
        }

        // Ordenar alertas por fecha de creación (más recientes primero)
        usort($alerts, function ($a, $b) {
            return $b['created_at']->timestamp - $a['created_at']->timestamp;
        });

        return response()->json([
            'alerts' => $alerts,
            'count' => count($alerts),
            'generated_at' => Carbon::now(),
        ]);
    }

    /**
     * Obtener datos para gráficos
     */
    public function charts(Request $request)
    {
        $days = $request->get('days', 30);
        $startDate = Carbon::now()->subDays($days);

        // Bloqueos por día
        $lockoutsByDay = Lockout::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->pluck('count', 'date');

        // Completar días faltantes con 0
        $lockoutsChart = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $lockoutsChart[] = [
                'date' => $date,
                'count' => $lockoutsByDay->get($date, 0)
            ];
        }

        // Bloqueos por departamento
        $lockoutsByDepartment = DB::table('lockouts')
            ->join('equipment', 'lockouts.equipment_id', '=', 'equipment.id')
            ->where('lockouts.created_at', '>=', $startDate)
            ->select('equipment.department', DB::raw('COUNT(*) as count'))
            ->groupBy('equipment.department')
            ->orderByDesc('count')
            ->get();

        // Duración promedio de bloqueos por semana
        $weeklyDuration = Lockout::where('status', 'completed')
            ->where('end_time', '>=', $startDate)
            ->whereNotNull('end_time')
            ->selectRaw('WEEK(end_time) as week, AVG(TIMESTAMPDIFF(HOUR, start_time, end_time)) as avg_duration')
            ->groupBy('week')
            ->orderBy('week')
            ->get();

        // Estado de equipos
        $equipmentStatus = Equipment::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        return response()->json([
            'lockouts_by_day' => $lockoutsChart,
            'lockouts_by_department' => $lockoutsByDepartment,
            'weekly_duration' => $weeklyDuration,
            'equipment_status' => $equipmentStatus,
            'period' => [
                'days' => $days,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => Carbon::now()->format('Y-m-d'),
            ],
            'generated_at' => Carbon::now(),
        ]);
    }

    /**
     * Health check del sistema
     */
    public function health()
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
            'permissions' => $this->checkPermissions(),
        ];

        $allHealthy = collect($checks)->every(fn($check) => $check['status'] === 'ok');

        return response()->json([
            'status' => $allHealthy ? 'healthy' : 'unhealthy',
            'checks' => $checks,
            'timestamp' => Carbon::now(),
            'version' => config('app.version', '1.0.0'),
        ], $allHealthy ? 200 : 503);
    }

    private function checkDatabase()
    {
        try {
            DB::connection()->getPdo();
            $userCount = User::count();
            return [
                'status' => 'ok',
                'message' => 'Database connection successful',
                'details' => ['user_count' => $userCount]
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Database connection failed',
                'error' => $e->getMessage()
            ];
        }
    }

    private function checkCache()
    {
        try {
            cache()->put('health_check', 'ok', 60);
            $value = cache()->get('health_check');
            return [
                'status' => $value === 'ok' ? 'ok' : 'error',
                'message' => 'Cache system working'
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Cache system failed',
                'error' => $e->getMessage()
            ];
        }
    }

    private function checkStorage()
    {
        try {
            $path = storage_path('logs');
            $writable = is_writable($path);
            return [
                'status' => $writable ? 'ok' : 'error',
                'message' => $writable ? 'Storage is writable' : 'Storage is not writable',
                'path' => $path
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Storage check failed',
                'error' => $e->getMessage()
            ];
        }
    }

    private function checkPermissions()
    {
        try {
            $permissions = \Spatie\Permission\Models\Permission::count();
            $roles = \Spatie\Permission\Models\Role::count();
            return [
                'status' => 'ok',
                'message' => 'Permission system working',
                'details' => [
                    'permissions_count' => $permissions,
                    'roles_count' => $roles
                ]
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Permission system failed',
                'error' => $e->getMessage()
            ];
        }
    }
}
