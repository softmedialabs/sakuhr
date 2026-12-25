<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Company settings</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Configure organization identity, workspace timezone, and office location policy for attendance checks.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="company-name" class="block text-sm font-medium text-base-content">Company name</label>
                    <input
                        id="company-name"
                        type="text"
                        wire:model="name"
                        required
                        class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('name') input-error @enderror"
                        placeholder="Your company name"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="company-address" class="block text-sm font-medium text-base-content">Office address</label>
                    <textarea
                        id="company-address"
                        rows="3"
                        wire:model="address"
                        class="textarea textarea-bordered mt-1.5 w-full bg-surface-subtle @error('address') textarea-error @enderror"
                        placeholder="Street address, city, postal code"
                    ></textarea>
                    @error('address')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="company-timezone" class="block text-sm font-medium text-base-content">Timezone</label>
                    <select
                        id="company-timezone"
                        wire:model="timezone"
                        class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('timezone') select-error @enderror"
                    >
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}">{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="location-policy" class="block text-sm font-medium text-base-content">Attendance location policy</label>
                    <select
                        id="location-policy"
                        wire:model="attendance_location_policy"
                        class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('attendance_location_policy') select-error @enderror"
                    >
                        <option value="flag">Flag outside radius</option>
                        <option value="strict">Block outside radius</option>
                    </select>
                    @error('attendance_location_policy')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="border-t border-base-300 pt-5">
                <h2 class="text-base font-semibold text-base-content">Office geofence</h2>
                <p class="mt-1 text-xs text-ink-muted">Leave coordinates blank to disable distance validation.</p>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="office-lat" class="block text-sm font-medium text-base-content">Latitude</label>
                        <input
                            id="office-lat"
                            type="text"
                            inputmode="decimal"
                            wire:model="office_lat"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('office_lat') input-error @enderror"
                            placeholder="-6.2088"
                        >
                        @error('office_lat')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="office-lng" class="block text-sm font-medium text-base-content">Longitude</label>
                        <input
                            id="office-lng"
                            type="text"
                            inputmode="decimal"
                            wire:model="office_lng"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('office_lng') input-error @enderror"
                            placeholder="106.8456"
                        >
                        @error('office_lng')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="office-radius" class="block text-sm font-medium text-base-content">Radius (meters)</label>
                        <input
                            id="office-radius"
                            type="number"
                            min="0"
                            step="1"
                            wire:model="office_radius_meters"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('office_radius_meters') input-error @enderror"
                            placeholder="100"
                        >
                        @error('office_radius_meters')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save" class="text-xs font-medium text-primary">Saving settings...</span>
            <span wire:loading.remove wire:target="save" class="text-xs text-ink-muted">Single-company configuration applied workspace-wide.</span>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="btn btn-primary min-h-11"
            >
                Save settings
            </button>
        </div>
    </form>
</div>
