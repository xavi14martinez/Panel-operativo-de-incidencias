<?php

namespace App\Livewire;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class IncidentPanel extends Component
{
    use WithPagination;

    public string $status = '';

    public string $priority = '';

    public string $search = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedPriority(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('incident-created')]
    public function onIncidentCreated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $status = IncidentStatus::tryFrom($this->status);
        $priority = IncidentPriority::tryFrom($this->priority);
        $search = trim($this->search);

        $incidents = Incident::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('requester_name', 'like', $term)
                        ->orWhere('assigned_to', 'like', $term);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8);

        $rows = Incident::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $key = $row->status instanceof IncidentStatus ? $row->status->value : (string) $row->status;
            $counts[$key] = (int) $row->total;
        }

        return view('livewire.incident-panel', [
            'incidents' => $incidents,
            'statuses' => IncidentStatus::cases(),
            'priorities' => IncidentPriority::cases(),
            'counts' => collect(IncidentStatus::cases())->mapWithKeys(
                fn (IncidentStatus $item) => [$item->value => $counts[$item->value] ?? 0],
            ),
        ]);
    }
}
