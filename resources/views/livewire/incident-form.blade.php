<section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <h2 class="text-base font-semibold text-slate-900">Nueva incidencia</h2>
    <p class="mt-1 text-sm text-slate-600">Se abre siempre en estado abierta y deja un log de alta.</p>

    @if ($notice)
        <p class="mt-3 rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ $notice }}</p>
    @endif

    <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
        <label class="block text-sm sm:col-span-2">
            <span class="font-medium text-slate-700">Título</span>
            <input wire:model="title" type="text" maxlength="160" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
            @error('title') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
        </label>

        <label class="block text-sm sm:col-span-2">
            <span class="font-medium text-slate-700">Descripción</span>
            <textarea wire:model="description" rows="3" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"></textarea>
            @error('description') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
        </label>

        <label class="block text-sm">
            <span class="font-medium text-slate-700">Prioridad</span>
            <select wire:model="priority" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2">
                @foreach ($priorities as $item)
                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                @endforeach
            </select>
            @error('priority') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
        </label>

        <label class="block text-sm">
            <span class="font-medium text-slate-700">Solicitante</span>
            <input wire:model="requesterName" type="text" maxlength="120" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
            @error('requesterName') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
        </label>

        <label class="block text-sm sm:col-span-2">
            <span class="font-medium text-slate-700">Responsable <span class="font-normal text-slate-500">(opcional)</span></span>
            <input wire:model="assignedTo" type="text" maxlength="120" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
            @error('assignedTo') <span class="mt-1 block text-sm text-red-700">{{ $message }}</span> @enderror
        </label>

        <div class="sm:col-span-2">
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                Crear incidencia
            </button>
        </div>
    </form>
</section>
