<?php

namespace App\Livewire;

use App\Enums\IncidentPriority;
use App\Services\IncidentService;
use App\Support\Actor;
use Illuminate\Validation\Rule;
use Livewire\Component;

class IncidentForm extends Component
{
    public string $title = '';

    public string $description = '';

    public string $priority = '';

    public string $requesterName = '';

    public string $assignedTo = '';

    public string $notice = '';

    public function mount(): void
    {
        $this->priority = IncidentPriority::Media->value;
    }

    public function save(IncidentService $incidents): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(IncidentPriority::class)],
            'requesterName' => ['required', 'string', 'max:120'],
            'assignedTo' => ['nullable', 'string', 'max:120'],
        ], [
            'title.required' => 'El título es obligatorio.',
            'title.max' => 'El título admite como máximo 160 caracteres.',
            'description.required' => 'La descripción es obligatoria.',
            'priority.required' => 'Elige una prioridad.',
            'requesterName.required' => 'Indica quién solicita la incidencia.',
        ]);

        $incidents->create(
            $validated['title'],
            $validated['description'],
            IncidentPriority::from($validated['priority']),
            $validated['requesterName'],
            $validated['assignedTo'] ?? null,
            Actor::name(),
        );

        $this->reset('title', 'description', 'requesterName', 'assignedTo', 'notice');
        $this->priority = IncidentPriority::Media->value;
        $this->notice = 'Incidencia creada. El estado inicial es abierta.';
        $this->dispatch('incident-created');
    }

    public function render()
    {
        return view('livewire.incident-form', [
            'priorities' => IncidentPriority::cases(),
        ]);
    }
}
