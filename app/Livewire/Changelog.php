<?php

namespace App\Livewire;

use App\Support\ReleaseNotes;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Changelog extends Component
{
    #[Computed]
    public function releases(): array
    {
        return ReleaseNotes::read(config('app.changelog_path', public_path('changelog.json')));
    }

    public function render()
    {
        return view('livewire.changelog');
    }
}
