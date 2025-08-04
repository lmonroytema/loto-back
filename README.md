# LOTO Digital - Sistema de Bloqueo y Etiquetado

Sistema digital para la gestión de procedimientos LOTO (Lockout/Tagout) en entornos industriales.

## 🚀 Características

- **Gestión de Equipos**: Registro y administración de equipos industriales con sus puntos de bloqueo
- **Bloqueos Digitales**: Creación, seguimiento y liberación de bloqueos de seguridad
- **Control de Trabajadores**: Asignación y seguimiento de trabajadores en bloqueos activos
- **Registros FS-82**: Gestión de registros de rotura de candados con autorización
- **Roles y Permisos**: Sistema de roles (Operador, Supervisor, Gerente HSE)
- **Notificaciones**: Alertas de bloqueos próximos a expirar
- **Reportes**: Generación de reportes en PDF y Excel
- **API RESTful**: API completa para integración con aplicaciones frontend

## 🛠️ Tecnologías

- **Backend**: Laravel 11
- **Base de Datos**: MySQL
- **Autenticación**: Laravel Sanctum
- **Permisos**: Spatie Laravel Permission
- **Reportes**: DomPDF, Laravel Excel
- **Filtros**: Spatie Query Builder

## 📋 Requisitos

- PHP 8.2+
- Composer
- MySQL 8.0+
- Node.js (para frontend)

## ⚙️ Instalación

### 1. Clonar el repositorio
```bash
git clone <repository-url>
cd LottoLitoclean/backend
```

### 2. Instalar dependencias
```bash
composer install
```

### 3. Configurar entorno
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configurar base de datos
Editar el archivo `.env` con los datos de tu base de datos:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=loto_digital
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Ejecutar migraciones y seeders
```bash
php artisan migrate
php artisan db:seed --class=LotoSystemSeeder
```

### 6. Iniciar servidor
```bash
php artisan serve
```

## 🔐 Usuarios de Prueba

El seeder crea los siguientes usuarios de prueba:

| Rol | Email | Password | Permisos |
|-----|-------|----------|----------|
| HSE Manager | carlos.rodriguez@empresa.com | password123 | Todos los permisos |
| Supervisor | maria.gonzalez@empresa.com | password123 | Crear/Liberar bloqueos, Ver reportes |
| Operador | juan.perez@empresa.com | password123 | Crear bloqueos |
| Operador | ana.lopez@empresa.com | password123 | Crear bloqueos |
| Operador | pedro.martinez@empresa.com | password123 | Crear bloqueos |

## 📚 API Endpoints

### Autenticación
- `POST /api/login` - Iniciar sesión
- `POST /api/logout` - Cerrar sesión
- `GET /api/profile` - Obtener perfil del usuario
- `PUT /api/profile` - Actualizar perfil

### Equipos
- `GET /api/equipment` - Listar equipos
- `POST /api/equipment` - Crear equipo
- `GET /api/equipment/{id}` - Obtener equipo específico
- `PUT /api/equipment/{id}` - Actualizar equipo
- `DELETE /api/equipment/{id}` - Eliminar equipo
- `GET /api/equipment-available` - Equipos disponibles para bloqueo
- `GET /api/equipment/{id}/stats` - Estadísticas del equipo

### Bloqueos
- `GET /api/lockouts` - Listar bloqueos
- `POST /api/lockouts` - Crear bloqueo
- `GET /api/lockouts/{id}` - Obtener bloqueo específico
- `PUT /api/lockouts/{id}` - Actualizar bloqueo
- `DELETE /api/lockouts/{id}` - Eliminar bloqueo
- `POST /api/lockouts/{id}/extend` - Extender bloqueo
- `POST /api/lockouts/{id}/release` - Liberar bloqueo
- `POST /api/lockouts/{id}/workers` - Agregar trabajador
- `DELETE /api/lockouts/{id}/workers/{user_id}` - Remover trabajador
- `GET /api/lockouts-active` - Bloqueos activos
- `GET /api/lockouts-expiring` - Bloqueos próximos a expirar
- `GET /api/lockouts-stats` - Estadísticas de bloqueos

### Usuarios
- `GET /api/users` - Listar usuarios
- `POST /api/users` - Crear usuario
- `GET /api/users/{id}` - Obtener usuario específico
- `PUT /api/users/{id}` - Actualizar usuario
- `DELETE /api/users/{id}` - Eliminar usuario

### Registros FS-82
- `GET /api/fs82-records` - Listar registros FS-82
- `POST /api/fs82-records` - Crear registro FS-82
- `GET /api/fs82-records/{id}` - Obtener registro específico
- `PUT /api/fs82-records/{id}` - Actualizar registro
- `POST /api/fs82-records/{id}/contact-worker` - Marcar trabajador contactado
- `POST /api/fs82-records/{id}/add-witness` - Agregar testigo

### Dashboard
- `GET /api/dashboard` - Datos del dashboard
- `GET /api/health` - Estado de la API

## 🔧 Configuración

### Variables de Entorno LOTO
```env
LOTO_DEFAULT_LOCKOUT_DURATION=8
LOTO_WARNING_BEFORE_EXPIRY=2
LOTO_MAX_EXTENSION_HOURS=24
LOTO_COMPANY_NAME="Tu Empresa"
```

### Configuración de Cache (Redis)
```env
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Configuración de Email
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu_email@gmail.com
MAIL_PASSWORD=tu_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=tu_email@gmail.com
MAIL_FROM_NAME="LOTO Digital"
```

## 📊 Modelos de Datos

### Equipment (Equipos)
- Información básica del equipo
- Tipos de energía
- Puntos de bloqueo
- Ubicación y departamento
- Notas de seguridad

### Lockout (Bloqueos)
- Equipo asociado
- Trabajadores asignados
- Duración estimada
- Fuentes de energía bloqueadas
- Estado del bloqueo

### User (Usuarios)
- Información personal
- Rol y departamento
- ID de empleado
- Permisos del sistema

### Fs82Record (Registros FS-82)
- Bloqueo asociado
- Autorización de rotura
- Testigos
- Notas de verificación

## 🔒 Seguridad

- Autenticación con Laravel Sanctum
- Sistema de roles y permisos
- Validación de datos en todas las operaciones
- Logs de auditoría
- Protección contra ataques comunes

## 📈 Monitoreo

- Logs de aplicación en `storage/logs/`
- Métricas de bloqueos activos
- Alertas de bloqueos próximos a expirar
- Estadísticas por departamento

## 🤝 Contribución

1. Fork el proyecto
2. Crear una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abrir un Pull Request

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Ver el archivo `LICENSE` para más detalles.

## 📞 Soporte

Para soporte técnico o consultas:
- Email: soporte@empresa.com
- Documentación: [Wiki del proyecto]
- Issues: [GitHub Issues]

---

**LOTO Digital** - Manteniendo la seguridad industrial en la era digital 🔒⚡
