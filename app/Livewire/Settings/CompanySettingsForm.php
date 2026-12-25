<?php

namespace App\Livewire\Settings;

use App\Models\CompanySetting;
use DateTimeZone;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Company settings')]
class CompanySettingsForm extends Component
{
    public string $name = '';

    public string $address = '';

    public string $timezone = 'Asia/Jakarta';

    public string $office_lat = '';

    public string $office_lng = '';

    public string $office_radius_meters = '';

    public string $attendance_location_policy = 'flag';

    public string $statusMessage = '';

    /**
     * Authorize access and populate form fields from the singleton settings record.
     */
    public function mount(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $settings = CompanySetting::query()->first();

        if (! $settings instanceof CompanySetting) {
            $this->timezone = (string) config('app.timezone', 'Asia/Jakarta');

            return;
        }

        $this->name = (string) $settings->name;
        $this->address = (string) ($settings->address ?? '');
        $this->timezone = (string) $settings->timezone;
        $this->office_lat = $settings->office_lat !== null ? (string) $settings->office_lat : '';
        $this->office_lng = $settings->office_lng !== null ? (string) $settings->office_lng : '';
        $this->office_radius_meters = $settings->office_radius_meters !== null
            ? (string) $settings->office_radius_meters
            : '';
        $this->attendance_location_policy = (string) $settings->attendance_location_policy;
    }

    /**
     * Validate and persist company settings.
     */
    public function save(): void
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        $this->statusMessage = '';
        $this->address = trim($this->address);
        $this->office_lat = trim($this->office_lat);
        $this->office_lng = trim($this->office_lng);
        $this->office_radius_meters = trim($this->office_radius_meters);

        $data = validator([
            'name' => trim($this->name),
            'address' => $this->address !== '' ? $this->address : null,
            'timezone' => trim($this->timezone),
            'office_lat' => $this->office_lat !== '' ? $this->office_lat : null,
            'office_lng' => $this->office_lng !== '' ? $this->office_lng : null,
            'office_radius_meters' => $this->office_radius_meters !== '' ? $this->office_radius_meters : null,
            'attendance_location_policy' => $this->attendance_location_policy,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['required', 'string', 'timezone'],
            'office_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'office_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'office_radius_meters' => ['nullable', 'integer', 'min:0'],
            'attendance_location_policy' => ['required', 'string', 'in:flag,strict'],
        ])->validate();

        $settings = CompanySetting::query()->first() ?? new CompanySetting;
        $settings->fill($data);
        $settings->save();

        $this->name = (string) $settings->name;
        $this->timezone = (string) $settings->timezone;
        $this->statusMessage = 'Company settings saved.';
    }

    public function render(): View
    {
        Gate::authorize('manageSettings', CompanySetting::class);

        return view('livewire.settings.company-settings-form', [
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }
}
