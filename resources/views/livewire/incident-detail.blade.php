<div class="space-y-6">
    <p>
        <a href="{{ route('incidents.index') }}" wire:navigate class="text-sm font-medium text-slate-600 hover:text-slate-900">← Volver al listado</a>
    </p>

    @if ($notice)
        <p class="rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ $notice }}</p>
    @endif

    <article @class([
        'rounded-xl border p-5 shadow-sm',
        'border-amber-300 bg-amber-50' => $incident->status === \App\Enums\IncidentStatus::Bloqueada,
        'border-rose-300 bg-rose-50' => $incident->isOverdue() && $incident->status !== \App\Enums\IncidentStatus::Bloqueada,
        'border-slate-200 bg-white' => $incident->status !== \App\Enums\IncidentStatus::Bloqueada && ! $incident->isOverdue(),
    ])>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $incident->title }}</h1>
            <div class="flex flex-wrap gap-2">
                <x-status-badge :status="$incident->status" />
                <x-priority-badge :priority="$incident->priority" />
                @if ($incident->isOverdue())
                    <span class="inline-flex items-center rounded-full bg-rose-200 px-2.5 py-0.5 text-xs font-medium text-rose-950">Vencida</span>
                @endif
            </div>
        </div>
        <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $incident->description }}</p>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">Solicitante</dt>
                <dd>{{ $incident->requester_name }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">Responsable</dt>
                <dd>{{ $incident->assigned_to ?: 'Sin asignar' }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">Abierta</dt>
                <dd>{{ $incident->created_at->translatedFormat('d M Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-500">Actualizada</dt>
                <dd>{{ $incident->updated_at->translatedFormat('d M Y H:i') }}</dd>
            </div>
        </dl>
    </article>

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold">Cambiar estado</h2>
        @if ($transitions === [])
            <p class="mt-2 text-sm text-slate-600">Una incidencia resuelta no vuelve atrás desde este selector. Usa la reapertura si hace falta dejar constancia.</p>
        @else
            <p class="mt-2 text-sm text-slate-600">Solo aparecen las transiciones permitidas desde {{ $incident->status->label() }}.</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                <label class="block flex-1 text-sm">
                    <span class="font-medium text-slate-700">Siguiente estado</span>
                    <select wire:model.live="nextStatus" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                        <option value="">Elige un estado</option>
                        @foreach ($transitions as $transition)
                            <option value="{{ $transition->value }}">{{ $transition->label() }}</option>
                        @endforeach
                    </select>
                    @error('nextStatus') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
                </label>
                <button
                    type="button"
                    wire:click="changeStatus"
                    @if (in_array($nextStatus, ['bloqueada', 'resuelta'], true))
                        wire:confirm="Vas a bloquear o resolver la incidencia. El cambio quedará en el historial. ¿Confirmas?"
                    @endif
                    class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700"
                >
                    Cambiar estado
                </button>
            </div>
        @endif

        @if ($incident->status === \App\Enums\IncidentStatus::Resuelta)
            <form wire:submit="reopen" class="mt-5 space-y-3 border-t border-slate-200 pt-5">
                <h3 class="text-sm font-semibold">Reabrir</h3>
                <label class="block text-sm">
                    <span class="font-medium text-slate-700">Motivo</span>
                    <textarea wire:model="reason" rows="2" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"></textarea>
                    @error('reason') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
                </label>
                <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">
                    Reabrir incidencia
                </button>
            </form>
        @endif
    </section>

    <section class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Historial</h2>
            <ol class="mt-4 space-y-4">
                @foreach ($logs as $log)
                    <li class="border-l-2 border-slate-200 pl-3">
                        <p class="text-sm font-medium text-slate-900">{{ $log->action->label() }}</p>
                        <p class="text-sm text-slate-600">
                            {{ $log->displayValue($log->old_value) }} → {{ $log->displayValue($log->new_value) }}
                        </p>
                        @if (! empty($log->metadata['reason']))
                            <p class="text-sm text-slate-700">Motivo: {{ $log->metadata['reason'] }}</p>
                        @endif
                        @if (($log->metadata['source'] ?? null) === 'backfill')
                            <p class="text-sm text-amber-800">Log reconstruido por el diagnóstico.</p>
                        @endif
                        <p class="text-xs text-slate-500">{{ $log->user_name }} · {{ $log->created_at->translatedFormat('d M Y H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Comentarios</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($comments as $comment)
                    <li class="rounded-lg bg-slate-50 px-3 py-2">
                        <p class="text-sm text-slate-800">{{ $comment->body }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $comment->author_name }} · {{ $comment->created_at->translatedFormat('d M Y H:i') }}</p>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Todavía no hay comentarios.</li>
                @endforelse
            </ul>
            <form wire:submit="addComment" class="mt-4 space-y-3">
                <label class="block text-sm">
                    <span class="font-medium text-slate-700">Nuevo comentario</span>
                    <textarea wire:model="commentBody" rows="3" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"></textarea>
                    @error('commentBody') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
                </label>
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                    Añadir comentario
                </button>
            </form>
        </div>
    </section>
</div>
