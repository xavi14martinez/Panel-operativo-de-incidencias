---
name: Panel incidencias Laravel
overview: Construir desde el repositorio vacío el panel operativo de incidencias en Laravel, Blade/Livewire y Tailwind, con MySQL local, trazabilidad transaccional y un comando de diagnóstico con simulación previa a la corrección.
todos:
  - id: local-mysql
    content: Instalar/arrancar MySQL, crear base panel_incidencias y usuario panel
    status: completed
  - id: laravel-skeleton
    content: Crear Laravel en el repo e instalar Livewire y Tailwind
    status: completed
  - id: schema
    content: Migraciones, enums, modelos, relaciones e índices
    status: completed
  - id: domain
    content: IncidentService con transiciones, transacciones y logs
    status: completed
  - id: ui
    content: "Panel Livewire: listado, filtros, alta, detalle, confirmación e historial"
    status: completed
  - id: diagnosis
    content: Seeder con 3 inconsistencias y comando incidents:diagnose (dry-run y --fix)
    status: completed
  - id: docs-verify
    content: README, ai-process y verificación en navegador
    status: completed
isProject: false
---

# Panel operativo de incidencias

Prueba mid/senior: app pequeña en Laravel + MySQL + Blade/Livewire + Tailwind. Sin autenticación, sin Docker y sin Next.js. El repo hoy solo tiene el README y el PDF; el proyecto Laravel se crea dentro de este directorio.

## Decisiones

- Estados en base de datos: `abierta`, `en_revision`, `bloqueada`, `resuelta`. Prioridades: `baja`, `media`, `alta`, `critica`. Etiquetas en español centralizadas en enums PHP (`App\Enums\IncidentStatus`, `App\Enums\IncidentPriority`), no strings sueltos.
- Transiciones: `abierta` solo pasa a `en_revision`; `en_revision` a `bloqueada` o `resuelta`; `bloqueada` vuelve a `en_revision`; `resuelta` solo vuelve a `abierta` con una acción explícita de reapertura y motivo. Cualquier otro salto se rechaza.
- Cada alta, cambio de estado, reapertura y comentario va en una transacción y deja fila en `incident_logs`.
- Actor sin login: campo "Tu nombre", por defecto `Operador`, guardado en sesión.
- "Vencida" para el resaltado: incidencia no resuelta con `created_at` de más de 7 días. No hace falta columna extra.
- Diagnóstico prudente: solo se corrige sola la resolución sin log. El desajuste estado/último log y el log duplicado se informan y no se tocan.

```mermaid
stateDiagram-v2
    abierta --> en_revision
    en_revision --> bloqueada
    en_revision --> resuelta
    bloqueada --> en_revision
    resuelta --> abierta: reapertura con motivo
```

## 1. Base de datos local (macOS)

Comprobar herramientas y, si faltan, instalarlas con Homebrew:

```bash
php -v
composer -V
node -v
mysql --version
```

PHP 8.2 o superior, Composer, Node 20+ y MySQL 8. Si falta algo: `brew install php composer node mysql` y `brew services start mysql`.

Crear la base (en Homebrew, `root` local suele entrar sin contraseña):

```bash
mysql -u root -e "CREATE DATABASE panel_incidencias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER 'panel'@'localhost' IDENTIFIED BY 'panel';"
mysql -u root -e "GRANT ALL PRIVILEGES ON panel_incidencias.* TO 'panel'@'localhost'; FLUSH PRIVILEGES;"
```

En [`.env`](.env) (y lo mismo en [`.env.example`](.env.example), sin secretos reales; esta contraseña de práctica es la documentada):

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=panel_incidencias
DB_USERNAME=panel
DB_PASSWORD=panel
```

Comprobar conexión: `php artisan db:show` después de crear el proyecto. Migrar y cargar datos: `php artisan migrate:fresh --seed`.

## 2. Crear Laravel en este repo

El directorio no está vacío, así que `composer create-project` directo en `.` fallaría. Crear el esqueleto en un temporal, moverlo aquí conservando `.git`, el PDF y el README, y luego instalar Livewire y Tailwind (Vite, flujo actual de Laravel):

```bash
composer create-project laravel/laravel /tmp/panel-incidencias
# mover el esqueleto al repo, sin pisar .git
composer require livewire/livewire
npm install && npm run build
```

Ajustar el README existente; no dejar el placeholder de una línea.

## 3. Modelo

Migraciones:

- `incidents`: `id`, `title`, `description`, `status`, `priority`, `requester_name`, `assigned_to` nullable, timestamps. Índices en `status`, `priority` y `created_at`.
- `incident_logs`: `incident_id` FK, `action`, `old_value` nullable, `new_value` nullable, `user_name`, `metadata` json nullable, `created_at`. Índice `(incident_id, created_at)`. Sin `updated_at`.
- `incident_comments`: `incident_id` FK, `author_name`, `body`, timestamps. Índice en `incident_id`.

FK con `restrictOnDelete`. Modelos `Incident`, `IncidentLog`, `IncidentComment` con casts de enum y relaciones.

Servicio [`app/Services/IncidentService.php`](app/Services/IncidentService.php): `create`, `changeStatus`, `reopen`, `addComment`. Cada método abre `DB::transaction`, valida la transición y escribe el log en la misma transacción. Acciones de log: `created`, `status_changed`, `reopened`, `comment_added`.

## 4. Pantalla

Rutas en [`routes/web.php`](routes/web.php): `/` listado y alta; `/incidencias/{incident}` detalle.

Componentes Livewire:

- `IncidentPanel`: cabecera (nombre y descripción), contadores por estado, filtros por estado, prioridad y texto (título, descripción, solicitante, responsable) sin recarga completa, tabla responsive. Filas bloqueadas o vencidas resaltadas.
- `IncidentForm`: alta con validación visible (título, descripción, prioridad, solicitante, responsable opcional). El estado inicial siempre es `abierta`.
- `IncidentDetail`: datos, selector solo con transiciones permitidas, confirmación Alpine/`wire:confirm` antes de resolver o bloquear, reapertura con motivo obligatorio, historial de logs y formulario de comentario.

Layout Blade + Tailwind, usable en escritorio y móvil. Un componente por responsabilidad, sin un único archivo gigante.

## 5. Inconsistencias y diagnóstico

Seeder con datos coherentes (unas 10 incidencias variadas) y tres rotas, creadas a propósito después de los datos buenos:

- Resuelta sin log de resolución.
- Estado actual distinto del `new_value` del último log de estado.
- Dos logs de cambio idénticos (duplicado).

Comando `php artisan incidents:diagnose`. Sin flags es simulación (dry-run) y no escribe. Con `--fix` aplica solo la corrección segura.

Consultas (también en el README):

- Resuelta sin log: `status = resuelta` y no existe log `status_changed` o `reopened` con `new_value = resuelta`. Corrección: insertar log `status_changed`, `user_name = sistema`, `metadata.source = backfill`.
- Desajuste: último log de estado cuyo `new_value` no coincide con `incidents.status`. Solo informe: no se sabe cuál de los dos es el bueno.
- Duplicado: mismo `incident_id`, `action`, `old_value`, `new_value` y `created_at` con count > 1. Solo informe: borrar sería destructivo.

La query y el criterio de "no tocar" quedan explicados en el README.

## 6. Entrega

README con versiones, instalación, SQL de la base, `.env`, `migrate:fresh --seed`, `composer run dev` (o `php artisan serve` + `npm run dev`), comando de diagnóstico, usuario de prueba no aplicable, y notas de transiciones y de qué no se autocorrige.

[`ai-process/USO-DE-IA.md`](ai-process/USO-DE-IA.md): herramienta, resumen de prompts, qué se generó, qué se decidió a mano y qué se corrigió.

Verificación: migrar, seed, dry-run (3 hallazgos, 0 escrituras), `--fix` (solo el log faltante), y en el navegador crear, filtrar, cambiar estado con confirmación, reabrir, comentar y ver el historial en escritorio y en ancho móvil.
