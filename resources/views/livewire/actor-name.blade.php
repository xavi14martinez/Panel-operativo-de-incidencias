<label class="block text-sm">
    <span class="font-medium text-slate-700">Tu nombre</span>
    <input
        type="text"
        wire:model.live="actorName"
        maxlength="120"
        class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm sm:w-56"
        placeholder="Operador"
    >
    <span class="mt-1 block text-xs text-slate-500">Se guarda en esta sesión y firma los cambios.</span>
</label>
