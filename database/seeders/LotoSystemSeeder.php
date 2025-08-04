<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\User;
use App\Models\Lockout;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class LotoSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crear roles y permisos
        $this->createRolesAndPermissions();
        
        // Crear usuarios de prueba
        $this->createUsers();
        
        // Crear equipos de prueba
        $this->createEquipment();
        
        // Crear algunos bloqueos de prueba
        $this->createLockouts();
    }

    private function createRolesAndPermissions()
    {
        // Crear permisos
        $permissions = [
            'create_lockouts',
            'release_lockouts',
            'authorize_fs82',
            'manage_equipment',
            'manage_users',
            'view_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Crear roles
        $operadorRole = Role::firstOrCreate(['name' => 'operador']);
        $supervisorRole = Role::firstOrCreate(['name' => 'supervisor']);
        $hseManagerRole = Role::firstOrCreate(['name' => 'hse_manager']);

        // Asignar permisos a roles
        $operadorRole->givePermissionTo(['create_lockouts']);
        $supervisorRole->givePermissionTo(['create_lockouts', 'release_lockouts', 'view_reports']);
        $hseManagerRole->givePermissionTo(['create_lockouts', 'release_lockouts', 'authorize_fs82', 'manage_equipment', 'manage_users', 'view_reports']);
    }

    private function createUsers()
    {
        // HSE Manager
        $hseManager = User::create([
            'name' => 'Carlos Rodríguez',
            'email' => 'carlos.rodriguez@empresa.com',
            'password' => Hash::make('password123'),
            'employee_id' => 'HSE001',
            'role' => 'hse_manager',
            'department' => 'HSE',
            'phone' => '+1234567890',
            'is_active' => true,
        ]);
        $hseManager->assignRole('hse_manager');

        // Supervisor
        $supervisor = User::create([
            'name' => 'María González',
            'email' => 'maria.gonzalez@empresa.com',
            'password' => Hash::make('password123'),
            'employee_id' => 'SUP001',
            'role' => 'supervisor',
            'department' => 'Producción',
            'phone' => '+1234567891',
            'is_active' => true,
        ]);
        $supervisor->assignRole('supervisor');

        // Operadores
        $operadores = [
            [
                'name' => 'Juan Pérez',
                'email' => 'juan.perez@empresa.com',
                'employee_id' => 'OP001',
                'department' => 'Producción',
                'phone' => '+1234567892',
            ],
            [
                'name' => 'Ana López',
                'email' => 'ana.lopez@empresa.com',
                'employee_id' => 'OP002',
                'department' => 'Mantenimiento',
                'phone' => '+1234567893',
            ],
            [
                'name' => 'Pedro Martínez',
                'email' => 'pedro.martinez@empresa.com',
                'employee_id' => 'OP003',
                'department' => 'Producción',
                'phone' => '+1234567894',
            ],
        ];

        foreach ($operadores as $operadorData) {
            $operador = User::create([
                'name' => $operadorData['name'],
                'email' => $operadorData['email'],
                'password' => Hash::make('password123'),
                'employee_id' => $operadorData['employee_id'],
                'role' => 'operador',
                'department' => $operadorData['department'],
                'phone' => $operadorData['phone'],
                'is_active' => true,
            ]);
            $operador->assignRole('operador');
        }
    }

    private function createEquipment()
    {
        $equipments = [
            [
                'name' => 'Compresor Principal A1',
                'description' => 'Compresor de aire principal para línea de producción A',
                'department' => 'Producción',
                'energy_types' => ['electrical', 'pneumatic'],
                'location' => 'Planta A - Sector 1',
                'lockout_points' => [
                    [
                        'name' => 'Interruptor Principal',
                        'type' => 'electrical',
                        'description' => 'Interruptor principal 480V'
                    ],
                    [
                        'name' => 'Válvula de Aire',
                        'type' => 'pneumatic',
                        'description' => 'Válvula principal de suministro de aire'
                    ]
                ],
                'safety_notes' => 'Verificar presión cero antes de iniciar trabajos',
                'status' => 'disponible',
            ],
            [
                'name' => 'Bomba Centrífuga B2',
                'description' => 'Bomba centrífuga para sistema de enfriamiento',
                'department' => 'Mantenimiento',
                'energy_types' => ['electrical', 'hydraulic'],
                'location' => 'Planta B - Sector 2',
                'lockout_points' => [
                    [
                        'name' => 'Breaker 220V',
                        'type' => 'electrical',
                        'description' => 'Breaker en panel eléctrico B2'
                    ],
                    [
                        'name' => 'Válvula de Entrada',
                        'type' => 'hydraulic',
                        'description' => 'Válvula de entrada de agua'
                    ],
                    [
                        'name' => 'Válvula de Salida',
                        'type' => 'hydraulic',
                        'description' => 'Válvula de salida de agua'
                    ]
                ],
                'safety_notes' => 'Drenar completamente el sistema antes de trabajar',
                'status' => 'disponible',
            ],
            [
                'name' => 'Horno Industrial C1',
                'description' => 'Horno industrial para tratamiento térmico',
                'department' => 'Producción',
                'energy_types' => ['electrical', 'thermal', 'mechanical'],
                'location' => 'Planta C - Sector 1',
                'lockout_points' => [
                    [
                        'name' => 'Interruptor Principal',
                        'type' => 'electrical',
                        'description' => 'Interruptor principal 480V'
                    ],
                    [
                        'name' => 'Válvula de Gas',
                        'type' => 'thermal',
                        'description' => 'Válvula principal de gas natural'
                    ],
                    [
                        'name' => 'Sistema de Ventilación',
                        'type' => 'mechanical',
                        'description' => 'Motor del sistema de ventilación'
                    ]
                ],
                'safety_notes' => 'Esperar enfriamiento completo antes de acceder',
                'status' => 'disponible',
            ],
        ];

        foreach ($equipments as $equipmentData) {
            Equipment::create($equipmentData);
        }
    }

    private function createLockouts()
    {
        $equipment = Equipment::first();
        $user = User::where('role', 'supervisor')->first();

        if ($equipment && $user) {
            $lockout = Lockout::create([
                'equipment_id' => $equipment->id,
                'created_by' => $user->id,
                'work_type' => 'Mantenimiento Preventivo',
                'work_description' => 'Cambio de filtros y lubricación general',
                'estimated_duration' => 4,
                'energy_sources_blocked' => ['electrical', 'pneumatic'],
                'is_emergency' => false,
                'notes' => 'Mantenimiento programado mensual',
                'status' => 'activo'
            ]);

            // Agregar trabajadores al bloqueo
            $workers = User::where('role', 'operador')->limit(2)->get();
            foreach ($workers as $worker) {
                $lockout->workers()->attach($worker->id, [
                    'joined_at' => now(),
                    'join_notes' => 'Asignado para mantenimiento'
                ]);
            }
        }
    }
}
