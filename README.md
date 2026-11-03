# Panel operativo de incidencias

Panel pequeño para consultar incidencias, cambiar su estado con transiciones controladas y guardar un historial de cada cambio. Stack: PHP, Laravel, MySQL, Blade, Livewire y Tailwind.

La autenticación no forma parte de la aplicación. Quien opera escribe su nombre en la cabecera; se guarda en la sesión y firma los logs.

## Requisitos

- PHP 8.3 o superior
- Composer 2
- Node.js 20 o superior
- MySQL 8

## Base de datos local

Con Homebrew:

```bash
brew install mysql
brew services start mysql
```

Crear la base y un usuario de práctica. En una instalación local de Homebrew, `root` suele entrar sin contraseña:

```bash
mysql -u root -e "CREATE DATABASE panel_incidencias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER 'panel'@'localhost' IDENTIFIED BY 'panel';"
mysql -u root -e "CREATE USER 'panel'@'127.0.0.1' IDENTIFIED BY 'panel';"
mysql -u root -e "GRANT ALL PRIVILEGES ON panel_incidencias.* TO 'panel'@'localhost';"
mysql -u root -e "GRANT ALL PRIVILEGES ON panel_incidencias.* TO 'panel'@'127.0.0.1';"
mysql -u root -e "FLUSH PRIVILEGES;"
```

El usuario `panel` / `panel` es solo para este ejercicio. Está en `.env.example` y no es una credencial de producción.

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Revisa `.env` si tu MySQL no usa el usuario de arriba:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=panel_incidencias
DB_USERNAME=panel
DB_PASSWORD=panel
```

Migrar, cargar datos de ejemplo y compilar el frontend:

```bash
php artisan migrate:fresh --seed
npm install
npm run build
```

## Arranque

```bash
composer run dev
```

Ese comando levanta `php artisan serve` y Vite. La aplicación queda en `http://127.0.0.1:8000`.

Si prefieres dos terminales:

```bash
php artisan serve
npm run dev
```

## Uso

- El listado filtra por estado, prioridad y texto sin recargar la página. Los contadores también filtran al pulsarlos.
- Crear una incidencia la deja en `abierta` y escribe un log.
- Desde el detalle solo se ofrecen transiciones válidas. Bloquear o resolver pide confirmación.
- Una incidencia `resuelta` solo vuelve a `abierta` con el formulario de reapertura y un motivo.
- Los comentarios quedan en la incidencia y en `incident_logs`.

No hay usuario de acceso: la autenticación no está implementada.

## Diagnóstico de inconsistencias

El seeder deja tres casos rotos a propósito, con el prefijo `[INCONSISTENCIA]` en el título:

1. Una incidencia `resuelta` sin log de resolución.
2. Una incidencia cuyo estado no coincide con el `new_value` del último log de estado.
3. Dos logs de cambio idénticos (misma acción, valores y fecha).

Ver qué se detectaría, sin escribir:

```bash
php artisan incidents:diagnose
```

Aplicar solo la corrección segura:

```bash
php artisan incidents:diagnose --fix
```

`--fix` inserta el log de resolución que falta (`action = status_changed`, `new_value = resuelta`, `user_name = sistema`, `metadata.source = backfill`). No cambia el estado.

No se corrige el desajuste entre estado y último log: no hay forma de saber cuál de los dos es el bueno. No se borran los logs duplicados: borrarlos sería destructivo y tampoco está claro cuál sobra.

### Consultas

Resuelta sin log de cierre. Detecta el problema porque el estado dice `resuelta` pero ningún log `status_changed` o `reopened` deja `new_value = resuelta`. Un alta directa en resuelta no cuenta como cierre trazado.

```sql
SELECT id, title, status
FROM incidents
WHERE status = 'resuelta'
  AND NOT EXISTS (
    SELECT 1
    FROM incident_logs
    WHERE incident_logs.incident_id = incidents.id
      AND action IN ('status_changed', 'reopened')
      AND new_value = 'resuelta'
  );
```

Estado distinto del último log que fija estado (`created`, `status_changed` o `reopened`). La subconsulta se queda con el log más reciente por fecha e id.

```sql
SELECT i.id, i.title, i.status, l.new_value, l.id AS log_id
FROM incidents i
JOIN incident_logs l ON l.id = (
    SELECT l2.id
    FROM incident_logs l2
    WHERE l2.incident_id = i.id
      AND l2.action IN ('created', 'status_changed', 'reopened')
    ORDER BY l2.created_at DESC, l2.id DESC
    LIMIT 1
)
WHERE l.new_value <> i.status;
```

Log duplicado. Agrupa por los campos que deberían identificar un mismo cambio. `count(*) > 1` señala la copia, no un cambio distinto.

```sql
SELECT incident_id, action, old_value, new_value, created_at, COUNT(*) AS copies
FROM incident_logs
GROUP BY incident_id, action, old_value, new_value, created_at
HAVING COUNT(*) > 1;
```

## Decisiones

- Estados: `abierta` → `en_revision` → `bloqueada` o `resuelta`. Desde `bloqueada` se vuelve a `en_revision`. `resuelta` solo pasa a `abierta` con reapertura explícita.
- Esos valores viven en enums PHP (`App\Enums\IncidentStatus`, `IncidentPriority`, `IncidentLogAction`).
- Cada alta, cambio de estado, reapertura y comentario corre en una transacción y escribe en `incident_logs` dentro de la misma transacción.
- Una incidencia no resuelta con más de 7 días desde `created_at` se marca como vencida. Las bloqueadas se resaltan en ámbar.
- Zona horaria de la aplicación: `Europe/Madrid`.

## Pruebas

```bash
php artisan test
```

Cubren las transiciones, la reapertura con motivo y el diagnóstico en simulación y con `--fix`.

## Uso de IA

Está resumido en [ai-process/USO-DE-IA.md](ai-process/USO-DE-IA.md).
