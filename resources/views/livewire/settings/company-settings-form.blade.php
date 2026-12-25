<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Company settings</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Configure organization identity, workspace timezone, and office location policy for attendance checks.
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="rounded-lg border border-teal-primary/30 bg-teal-soft px-4 py-3 text-sm font-medium text-teal-hover">
            {{ $statusMessage }}
        </div>
    @endif

    <form wire:submit="save" class="rounded-lg border border-border-subtle bg-surface">
        <div class="space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="company-name" class="block text-sm font-medium text-ink">Company name</label>
                    <input
                        id="company-name"
                        type="text"
                        wire:model="name"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-teal-primary"
                        placeholder="Your company name"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="company-address" class="block text-sm font-medium text-ink">Office address</label>
                    <textarea
                        id="company-address"
                        rows="3"
                        wire:model="address"
                        class="mt-1.5 block w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-teal-primary"
                        placeholder="Street address, city, postal code"
                    ></textarea>
                    @error('address')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="company-timezone" class="block text-sm font-medium text-ink">Timezone</label>
                    <select
                        id="company-timezone"
                        wire:model="timezone"
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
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
                    <label for="location-policy" class="block text-sm font-medium text-ink">Attendance location policy</label>
                    <select
                        id="location-policy"
                        wire:model="attendance_location_policy"
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                    >
                        <option value="flag">Flag outside radius</option>
                        <option value="strict">Block outside radius</option>
                    </select>
                    @error('attendance_location_policy')
                        <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="border-t border-border-subtle pt-5">
                <h2 class="text-base font-semibold text-ink">Office geofence</h2>
                <p class="mt-1 text-xs text-ink-muted">Leave coordinates blank to disable distance validation.</p>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="office-lat" class="block text-sm font-medium text-ink">Latitude</label>
                        <input
                            id="office-lat"
                            type="text"
                            inputmode="decimal"
                            wire:model="office_lat"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-teal-primary"
                            placeholder="-6.2088"
                        >
                        @error('office_lat')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="office-lng" class="block text-sm font-medium text-ink">Longitude</label>
                        <input
                            id="office-lng"
                            type="text"
                            inputmode="decimal"
                            wire:model="office_lng"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-teal-primary"
                            placeholder="106.8456"
                        >
                        @error('office_lng')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="office-radius" class="block text-sm font-medium text-ink">Radius (meters)</label>
                        <input
                            id="office-radius"
                            type="number"
                            min="0"
                            step="1"
                            wire:model="office_radius_meters"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-teal-primary"
                            placeholder="100"
                        >
                        @error('office_radius_meters')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save" class="text-xs font-medium text-teal-primary">Saving settings...</span>
            <span wire:loading.remove wire:target="save" class="text-xs text-ink-muted">Single-company configuration applied workspace-wide.</span>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-teal-hover active:bg-teal-hover disabled:opacity-60"
            >
                Save settings
            </button>
        </div>
    </form>
</div>
