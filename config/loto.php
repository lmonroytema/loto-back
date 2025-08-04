<?php

return [
    /*
    |--------------------------------------------------------------------------
    | LOTO System Configuration
    |--------------------------------------------------------------------------
    |
    | Configuración específica para el sistema LOTO (Lockout/Tagout)
    |
    */

    // Duración por defecto de bloqueos (en horas)
    'default_lockout_duration' => env('LOTO_DEFAULT_LOCKOUT_DURATION', 8),

    // Tiempo de advertencia antes de expiración (en horas)
    'warning_before_expiry' => env('LOTO_WARNING_BEFORE_EXPIRY', 2),

    // Máximo de horas para extensión
    'max_extension_hours' => env('LOTO_MAX_EXTENSION_HOURS', 24),

    // Nombre de la empresa
    'company_name' => env('LOTO_COMPANY_NAME', 'Empresa Industrial'),

    // Tipos de energía disponibles
    'energy_types' => [
        'electrical' => 'Eléctrica',
        'mechanical' => 'Mecánica',
        'hydraulic' => 'Hidráulica',
        'pneumatic' => 'Neumática',
        'thermal' => 'Térmica',
        'chemical' => 'Química',
        'gravitational' => 'Gravitacional',
    ],

    // Estados de equipos
    'equipment_statuses' => [
        'operational' => 'Operacional',
        'maintenance' => 'En Mantenimiento',
        'out_of_service' => 'Fuera de Servicio',
        'locked_out' => 'Bloqueado',
    ],

    // Estados de bloqueos
    'lockout_statuses' => [
        'pending' => 'Pendiente',
        'active' => 'Activo',
        'completed' => 'Completado',
        'cancelled' => 'Cancelado',
    ],

    // Roles del sistema
    'user_roles' => [
        'operador' => 'Operador',
        'supervisor' => 'Supervisor',
        'hse_manager' => 'Gerente HSE',
    ],

    // Configuración de notificaciones
    'notifications' => [
        'expiry_warning_enabled' => true,
        'fs82_notification_enabled' => true,
        'daily_report_enabled' => true,
    ],

    // Configuración de reportes
    'reports' => [
        'formats' => ['pdf', 'excel'],
        'retention_days' => 365,
    ],

    // Configuración de códigos
    'codes' => [
        'lockout_prefix' => 'LOTO',
        'equipment_prefix' => 'EQ',
        'fs82_prefix' => 'FS82',
    ],

    // Configuración de seguridad
    'security' => [
        'require_witness_for_fs82' => true,
        'min_witnesses_fs82' => 1,
        'require_supervisor_approval' => false,
    ],

    // Configuración de idioma
    'locale' => [
        'default' => 'es',
        'fallback' => 'en',
        'timezone' => 'America/Lima',
        'date_format' => 'd/m/Y',
        'datetime_format' => 'd/m/Y H:i',
        'time_format' => 'H:i',
    ],

    // Mensajes del sistema en español
    'messages' => [
        'success' => 'Operación realizada exitosamente',
        'error' => 'Ha ocurrido un error',
        'unauthorized' => 'No autorizado',
        'forbidden' => 'Acceso denegado',
        'not_found' => 'Recurso no encontrado',
        'validation_error' => 'Error de validación',
        'server_error' => 'Error interno del servidor',
        'database_error' => 'Error de base de datos',
    ],
];