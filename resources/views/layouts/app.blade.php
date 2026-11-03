<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'Panel operativo de incidencias' }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <a href="{{ route('incidents.index') }}" class="text-xl font-semibold tracking-tight text-slate-900">
                        Panel operativo de incidencias
                    </a>
                    <p class="mt-1 max-w-2xl text-sm text-slate-600">
                        Consulta incidencias, cambia su estado con transiciones controladas y conserva el historial de cada cambio.
                    </p>
                </div>
                <livewire:actor-name />
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6">
            {{ $slot }}
        </main>
        @livewireScripts
    </body>
</html>
