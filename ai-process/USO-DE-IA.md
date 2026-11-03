# Uso de IA

## Herramientas

Cursor, con el agente de código del IDE, para pasar del enunciado a este repositorio.

## Prompts

- Pedir un plan del panel operativo de incidencias a partir del PDF de la prueba, incluyendo cómo crear MySQL en local.
- Elegir Laravel con Blade, Livewire y Tailwind.
- Implementar el plan: modelo, transiciones, pantalla, seeder con inconsistencias y comando de diagnóstico.

## Generado con ayuda

Esqueleto de Laravel, migraciones, enums, servicio de incidencias, componentes Livewire, vistas Blade, seeder, comando `incidents:diagnose`, pruebas y este README.

## Decisiones tomadas aparte

- Estados en español en base de datos (`abierta`, `en_revision`, `bloqueada`, `resuelta`) y centralizados en enums.
- La reapertura es una acción distinta del selector de estado y exige motivo.
- El diagnóstico solo rellena el log de resolución ausente. El desajuste estado/log y el duplicado se informan y no se tocan.
- Sin autenticación. El nombre del actor vive en sesión.
- "Vencida" significa no resuelta y creada hace más de 7 días.

## Correcciones

- En esta máquina no había Homebrew, PHP ni MySQL del sistema. Para ejecutar y comprobar el proyecto se usó un PHP estático y un MySQL 8 arrancado en local, con la misma base `panel_incidencias` y el usuario `panel` que documenta el README. El proyecto no depende de esa instalación.
- La primera pasada del test de la portada fallaba porque no migraba la base en memoria. El test ahora usa `RefreshDatabase`.
- El log duplicado del seeder iguala `created_at` a propósito: si no, MySQL no los agruparía como el mismo cambio.
