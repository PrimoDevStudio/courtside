<?php

namespace App\Livewire\Admin;

use App\Support\Settings as EstateSettings;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Settings extends Component
{
    public array $form = [];

    public ?string $notice = null;

    public function mount(): void
    {
        $this->form = collect(EstateSettings::all())->only(array_keys(EstateSettings::DEFAULTS))->map(fn ($v) => (string) $v)->all();
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.estate_name' => 'required|string|max:80',
            'form.contact_email' => 'nullable|email|max:120',
            'form.contact_phone' => 'nullable|string|max:40',
            'form.office_hours' => 'nullable|string|max:80',
            'form.house_rules' => 'nullable|string|max:400',
            'form.reminder_hours' => 'required|integer|min:0|max:72',
        ], [], [
            'form.estate_name' => 'estate or club name',
            'form.contact_email' => 'contact email',
            'form.reminder_hours' => 'reminder time',
        ])['form'];

        EstateSettings::put($data);
        $this->notice = 'Saved.';
    }

    public function render()
    {
        return view('livewire.admin.settings')->title('Settings');
    }
}
