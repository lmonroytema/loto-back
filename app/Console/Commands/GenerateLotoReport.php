<?php

namespace App\Console\Commands;

use App\Models\Lockout;
use App\Models\Equipment;
use App\Models\User;
use App\Models\Fs82Record;
use Illuminate\Console\Command;
use Carbon\Carbon;

class GenerateLotoReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'loto:report 
                            {type=daily : Tipo de reporte (daily, weekly, monthly)}
                            {--date= : Fecha específica (YYYY-MM-DD)}
                            {--format=console : Formato de salida (console, json)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera reportes del sistema LOTO';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->argument('type');
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::now();
        $format = $this->option('format');

        $this->info("Generando reporte LOTO - Tipo: {$type}, Fecha: {$date->format('Y-m-d')}");

        $data = $this->generateReportData($type, $date);

        if ($format === 'json') {
            $this->line(json_encode($data, JSON_PRETTY_PRINT));
        } else {
            $this->displayConsoleReport($data, $type, $date);
        }

        return Command::SUCCESS;
    }

    private function generateReportData($type, $date)
    {
        switch ($type) {
            case 'daily':
                return $this->getDailyReport($date);
            case 'weekly':
                return $this->getWeeklyReport($date);
            case 'monthly':
                return $this->getMonthlyReport($date);
            default:
                return $this->getDailyReport($date);
        }
    }

    private function getDailyReport($date)
    {
        $startDate = $date->copy()->startOfDay();
        $endDate = $date->copy()->endOfDay();

        return [
            'date' => $date->format('Y-m-d'),
            'lockouts_created' => Lockout::whereBetween('created_at', [$startDate, $endDate])->count(),
            'lockouts_active' => Lockout::active()->count(),
            'lockouts_completed' => Lockout::where('status', 'completed')
                ->whereBetween('end_time', [$startDate, $endDate])->count(),
            'fs82_records' => Fs82Record::whereBetween('created_at', [$startDate, $endDate])->count(),
            'equipment_locked' => Equipment::whereHas('activeLockout')->count(),
            'total_equipment' => Equipment::active()->count(),
        ];
    }

    private function getWeeklyReport($date)
    {
        $startDate = $date->copy()->startOfWeek();
        $endDate = $date->copy()->endOfWeek();

        return [
            'week_start' => $startDate->format('Y-m-d'),
            'week_end' => $endDate->format('Y-m-d'),
            'lockouts_created' => Lockout::whereBetween('created_at', [$startDate, $endDate])->count(),
            'lockouts_completed' => Lockout::where('status', 'completed')
                ->whereBetween('end_time', [$startDate, $endDate])->count(),
            'fs82_records' => Fs82Record::whereBetween('created_at', [$startDate, $endDate])->count(),
            'average_lockout_duration' => $this->getAverageLockoutDuration($startDate, $endDate),
            'departments_activity' => $this->getDepartmentActivity($startDate, $endDate),
        ];
    }

    private function getMonthlyReport($date)
    {
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        return [
            'month' => $date->format('Y-m'),
            'lockouts_created' => Lockout::whereBetween('created_at', [$startDate, $endDate])->count(),
            'lockouts_completed' => Lockout::where('status', 'completed')
                ->whereBetween('end_time', [$startDate, $endDate])->count(),
            'fs82_records' => Fs82Record::whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_lockout_hours' => $this->getTotalLockoutHours($startDate, $endDate),
            'most_locked_equipment' => $this->getMostLockedEquipment($startDate, $endDate),
            'user_activity' => $this->getUserActivity($startDate, $endDate),
        ];
    }

    private function getAverageLockoutDuration($startDate, $endDate)
    {
        $completedLockouts = Lockout::where('status', 'completed')
            ->whereBetween('end_time', [$startDate, $endDate])
            ->whereNotNull('end_time')
            ->get();

        if ($completedLockouts->isEmpty()) {
            return 0;
        }

        $totalHours = $completedLockouts->sum(function ($lockout) {
            return $lockout->start_time->diffInHours($lockout->end_time);
        });

        return round($totalHours / $completedLockouts->count(), 2);
    }

    private function getDepartmentActivity($startDate, $endDate)
    {
        return Lockout::whereBetween('created_at', [$startDate, $endDate])
            ->join('equipment', 'lockouts.equipment_id', '=', 'equipment.id')
            ->selectRaw('equipment.department, COUNT(*) as lockout_count')
            ->groupBy('equipment.department')
            ->orderByDesc('lockout_count')
            ->get()
            ->toArray();
    }

    private function getTotalLockoutHours($startDate, $endDate)
    {
        $completedLockouts = Lockout::where('status', 'completed')
            ->whereBetween('end_time', [$startDate, $endDate])
            ->whereNotNull('end_time')
            ->get();

        return $completedLockouts->sum(function ($lockout) {
            return $lockout->start_time->diffInHours($lockout->end_time);
        });
    }

    private function getMostLockedEquipment($startDate, $endDate)
    {
        return Lockout::whereBetween('created_at', [$startDate, $endDate])
            ->join('equipment', 'lockouts.equipment_id', '=', 'equipment.id')
            ->selectRaw('equipment.name, equipment.equipment_code, COUNT(*) as lockout_count')
            ->groupBy('equipment.id', 'equipment.name', 'equipment.equipment_code')
            ->orderByDesc('lockout_count')
            ->limit(5)
            ->get()
            ->toArray();
    }

    private function getUserActivity($startDate, $endDate)
    {
        return Lockout::whereBetween('created_at', [$startDate, $endDate])
            ->join('users', 'lockouts.created_by', '=', 'users.id')
            ->selectRaw('users.name, users.employee_id, COUNT(*) as lockouts_created')
            ->groupBy('users.id', 'users.name', 'users.employee_id')
            ->orderByDesc('lockouts_created')
            ->limit(10)
            ->get()
            ->toArray();
    }

    private function displayConsoleReport($data, $type, $date)
    {
        $this->newLine();
        $this->info("=== REPORTE LOTO - " . strtoupper($type) . " ===");
        $this->newLine();

        switch ($type) {
            case 'daily':
                $this->displayDailyReport($data);
                break;
            case 'weekly':
                $this->displayWeeklyReport($data);
                break;
            case 'monthly':
                $this->displayMonthlyReport($data);
                break;
        }
    }

    private function displayDailyReport($data)
    {
        $this->line("Fecha: {$data['date']}");
        $this->newLine();
        
        $this->line("📊 Estadísticas del día:");
        $this->line("  • Bloqueos creados: {$data['lockouts_created']}");
        $this->line("  • Bloqueos activos: {$data['lockouts_active']}");
        $this->line("  • Bloqueos completados: {$data['lockouts_completed']}");
        $this->line("  • Registros FS-82: {$data['fs82_records']}");
        $this->line("  • Equipos bloqueados: {$data['equipment_locked']} de {$data['total_equipment']}");
    }

    private function displayWeeklyReport($data)
    {
        $this->line("Semana: {$data['week_start']} a {$data['week_end']}");
        $this->newLine();
        
        $this->line("📊 Estadísticas de la semana:");
        $this->line("  • Bloqueos creados: {$data['lockouts_created']}");
        $this->line("  • Bloqueos completados: {$data['lockouts_completed']}");
        $this->line("  • Registros FS-82: {$data['fs82_records']}");
        $this->line("  • Duración promedio: {$data['average_lockout_duration']} horas");
        
        if (!empty($data['departments_activity'])) {
            $this->newLine();
            $this->line("🏢 Actividad por departamento:");
            foreach ($data['departments_activity'] as $dept) {
                $this->line("  • {$dept['department']}: {$dept['lockout_count']} bloqueos");
            }
        }
    }

    private function displayMonthlyReport($data)
    {
        $this->line("Mes: {$data['month']}");
        $this->newLine();
        
        $this->line("📊 Estadísticas del mes:");
        $this->line("  • Bloqueos creados: {$data['lockouts_created']}");
        $this->line("  • Bloqueos completados: {$data['lockouts_completed']}");
        $this->line("  • Registros FS-82: {$data['fs82_records']}");
        $this->line("  • Total horas de bloqueo: {$data['total_lockout_hours']}");
        
        if (!empty($data['most_locked_equipment'])) {
            $this->newLine();
            $this->line("🔧 Equipos más bloqueados:");
            foreach ($data['most_locked_equipment'] as $equipment) {
                $this->line("  • {$equipment['name']} ({$equipment['equipment_code']}): {$equipment['lockout_count']} veces");
            }
        }
        
        if (!empty($data['user_activity'])) {
            $this->newLine();
            $this->line("👥 Usuarios más activos:");
            foreach ($data['user_activity'] as $user) {
                $this->line("  • {$user['name']} ({$user['employee_id']}): {$user['lockouts_created']} bloqueos");
            }
        }
    }
}
