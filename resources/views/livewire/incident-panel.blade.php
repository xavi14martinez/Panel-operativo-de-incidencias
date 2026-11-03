<div class="space-y-6">
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($statuses as $item)
            <button
                type="button"
                wire:click="$set('status', '{{ $status === $item->value ? '' : $item->value }}')"
                class="rounded-xl border px-3 py-3 text-left shadow-sm {{ $status === $item->value ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-900' }}"
            >
                <span class="block text-2xl font-semibold tabular-nums">{{ $counts[$item->value] }}</span>
                <span class="mt-1 block text-xs font-medium uppercase tracking-wide {{ $status === $item->value ? 'text-slate-200' : 'text-slate-500' }}">
                    {{ $item->label() }}
                </span>
            </button>
        @endforeach
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-3">
            <label class="block text-sm">
                <span class="font-medium text-slate-700">Estado</span>
                <select wire:model.live="status" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                    <option value="">Todos</option>
                    @foreach ($statuses as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">
                <span class="font-medium text-slate-700">Prioridad</span>
                <select wire:model.live="priority" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                    <option value="">Todas</option>
                    @foreach ($priorities as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">
                <span class="font-medium text-slate-700">Texto libre</span>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Título, descripción, personas" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
            </label>
        </div>
    </section>

    <livewire:incident-form />

    <section class="space-y-3">
        @forelse ($incidents as $incident)
            @php
                $card = 'block rounded-xl border p-4 shadow-sm transition hover:border-slate-400';
                if ($incident->status === \App\Enums\IncidentStatus::Bloqueada) {
                    $card .= ' border-amber-300 bg-amber-50';
                } elseif ($incident->isOverdue()) {
                    $card .= ' border-rose-300 bg-rose-50';
                } else {
                    $card .= ' border-slate-200 bg-white';
                }
            @endphp
            <a href="{{ route('incidents.show', $incident) }}" wire:navigate class="{{ $card }}">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-slate-900">{{ $incident->title }}</h2>
                        <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $incident->description }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-status-badge :status="$incident->status" />
                        <x-priority-badge :priority="$incident->priority" />
                        @if ($incident->isOverdue())
                            <span class="inline-flex items-center rounded-full bg-rose-200 px-2.5 py-0.5 text-xs font-medium text-rose-950">Vencida</span>
                        @endif
                    </div>
                </div>
                <dl class="mt-3 grid gap-2 text-sm text-slate-600 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Fecha</dt>
                        <dd>{{ $incident->created_at->translatedFormat('d M Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Solicitante</dt>
                        <dd>{{ $incident->requester_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Responsable</dt>
                        <dd>{{ $incident->assigned_to ?: 'Sin asignar' }}</dd>
                    </div>
                </dl>
            </a>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-600">
                No hay incidencias con esos filtros.
            </p>
        @endforelse

        <div>
            {{ $incidents->links() }}
        </div>
    </section>
</div>
