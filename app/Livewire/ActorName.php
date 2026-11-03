<?php

namespace App\Livewire;

use App\Support\Actor;
use Livewire\Component;

class ActorName extends Component
{
    public string $actorName = '';

    public function mount(): void
    {
        $this->actorName = Actor::name();
    }

    public function updatedActorName(string $value): void
    {
        $this->actorName = Actor::remember($value);
    }

    public function render()
    {
        return view('livewire.actor-name');
    }
}
