<?php

return [

    /*
    |--------------------------------------------------------------------------
    | LOTO Application Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used throughout the LOTO application
    | for various messages that we need to display to the user.
    |
    */

    // Mensajes generales
    'success' => 'Operación realizada exitosamente',
    'error' => 'Ha ocurrido un error',
    'not_found' => 'Recurso no encontrado',
    'unauthorized' => 'No autorizado',
    'forbidden' => 'Acceso denegado',
    'validation_error' => 'Error de validación',

    // Autenticación
    'login_success' => 'Inicio de sesión exitoso',
    'logout_success' => 'Sesión cerrada exitosamente',
    'invalid_credentials' => 'Las credenciales proporcionadas son incorrectas',
    'account_inactive' => 'La cuenta está inactiva',
    'profile_updated' => 'Perfil actualizado exitosamente',
    'password_updated' => 'Contraseña actualizada exitosamente',

    // Usuarios
    'user_created' => 'Usuario creado exitosamente',
    'user_updated' => 'Usuario actualizado exitosamente',
    'user_deleted' => 'Usuario eliminado exitosamente',
    'user_activated' => 'Usuario activado exitosamente',
    'user_deactivated' => 'Usuario desactivado exitosamente',
    'password_reset' => 'Contraseña restablecida exitosamente',
    'cannot_self_supervise' => 'Un usuario no puede ser supervisor de sí mismo',
    'invalid_supervisor' => 'El supervisor seleccionado no es válido o no está activo',
    'user_has_active_lockouts' => 'No se puede desactivar el usuario porque tiene :count bloqueo(s) activo(s)',
    'user_cannot_delete_with_lockouts' => 'No se puede eliminar el usuario porque tiene :count bloqueo(s) activo(s)',
    'user_is_supervisor' => 'No se puede eliminar el usuario porque es supervisor de :count usuario(s) activo(s)',

    // Bloqueos (Lockouts)
    'lockout_created' => 'Bloqueo creado exitosamente',
    'lockout_updated' => 'Bloqueo actualizado exitosamente',
    'lockout_released' => 'Bloqueo liberado exitosamente',
    'lockout_extended' => 'Bloqueo extendido exitosamente',
    'lockout_not_found' => 'Bloqueo no encontrado',
    'lockout_already_released' => 'El bloqueo ya ha sido liberado',
    'lockout_cannot_release' => 'No tiene permisos para liberar este bloqueo',
    'lockout_expired' => 'El bloqueo ha expirado',
    'lockout_expiring_soon' => 'El bloqueo expira pronto',
    'equipment_already_locked' => 'El equipo ya está bloqueado',
    'equipment_not_available' => 'El equipo no está disponible para bloqueo',

    // Equipos
    'equipment_created' => 'Equipo creado exitosamente',
    'equipment_updated' => 'Equipo actualizado exitosamente',
    'equipment_deleted' => 'Equipo eliminado exitosamente',
    'equipment_not_found' => 'Equipo no encontrado',
    'equipment_in_use' => 'El equipo está en uso y no puede ser eliminado',

    // FS-82 Records
    'fs82_created' => 'Registro FS-82 creado exitosamente',
    'fs82_updated' => 'Registro FS-82 actualizado exitosamente',
    'fs82_authorized' => 'Registro FS-82 autorizado exitosamente',
    'fs82_not_found' => 'Registro FS-82 no encontrado',
    'fs82_already_authorized' => 'El registro FS-82 ya ha sido autorizado',
    'fs82_cannot_authorize' => 'No tiene permisos para autorizar registros FS-82',
    'fs82_pending_authorization' => 'FS-82 pendiente de autorización',

    // Alertas
    'alert_lockout_expiring' => 'Bloqueo próximo a expirar',
    'alert_lockout_expired' => 'Bloqueo expirado',
    'alert_fs82_pending' => 'FS-82 pendiente de autorización',
    'alert_lockout_expiring_message' => 'El bloqueo :code del equipo :equipment expira pronto',
    'alert_lockout_expired_message' => 'El bloqueo :code del equipo :equipment ha expirado',
    'alert_fs82_pending_message' => 'Registro FS-82 #:id requiere autorización',

    // Estados
    'status_active' => 'Activo',
    'status_inactive' => 'Inactivo',
    'status_pending' => 'Pendiente',
    'status_completed' => 'Completado',
    'status_expired' => 'Expirado',
    'status_released' => 'Liberado',
    'status_maintenance' => 'Mantenimiento',
    'status_available' => 'Disponible',
    'status_locked' => 'Bloqueado',

    // Roles
    'role_operator' => 'Operador',
    'role_supervisor' => 'Supervisor',
    'role_hse_manager' => 'Gerente HSE',
    'role_admin' => 'Administrador',

    // Permisos
    'permission_denied' => 'Permiso denegado',
    'insufficient_permissions' => 'Permisos insuficientes',

    // Errores del servidor
    'server_error' => 'Error interno del servidor. Por favor, intenta más tarde.',
    'database_error' => 'Error de base de datos',
    'connection_error' => 'Error de conexión',

];