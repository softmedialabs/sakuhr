<div
    class="space-y-6"
    x-data="{
        locating: false,
        geoError: '',
        geoMessage: '',
        captureLocation() {
            this.geoError = '';
            this.geoMessage = '';

            if (!navigator.geolocation) {
                this.geoError = 'Geolocation is not supported by this browser.';
                return;
            }

            this.locating = true;

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    if (!Number.isFinite(position.coords.latitude) || !Number.isFinite(position.coords.longitude)) {
                        this.geoError = 'Received invalid GPS coordinates. Please try again.';
                        this.locating = false;
                        return;
                    }

                    const lat = position.coords.latitude.toFixed(7);
                    const lng = position.coords.longitude.toFixed(7);
                    this.$wire.set('lat', lat, false);
                    this.$wire.set('lng', lng, false);
                    this.geoMessage = 'Location captured (' + lat + ', ' + lng + ').';
                    this.locating = false;
                },
                (error) => {
                    if (error.code === error.PERMISSION_DENIED) {
                        this.geoError = 'Location permission denied. Allow location access in browser settings.';
                    } else if (error.code === error.POSITION_UNAVAILABLE) {
                        this.geoError = 'Location unavailable. Check GPS or network connection.';
                    } else {
                        this.geoError = 'Unable to determine location. Please try again.';
                    }
                    this.locating = false;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
    }"
>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">Clock In / Out</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Record daily attendance for
                <span class="font-medium text-base-content">{{ $employeeName ?? 'your account' }}</span>
                on <span class="tabular-nums">{{ $today }}</span> ({{ $timezone }}).
            </p>
        </div>

        <p class="text-xs font-medium {{ $policy === 'strict' ? 'text-amber-text' : 'text-ink-muted' }}">
            @if ($policy === 'strict')
                Strict policy: GPS and selfie required
            @else
                Flag policy: missing GPS, selfie, or out-of-radius logs are flagged
            @endif
        </p>
    </div>

    @if ($statusMessage !== '')
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ $statusMessage }}
        </div>
    @endif

    @error('attendance')
        <div role="alert" class="alert border border-status-absent/25 bg-status-absent-bg text-sm font-medium text-status-absent">
            {{ $message }}
        </div>
    @enderror

    <section aria-label="Today's attendance status" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-sm font-semibold text-base-content">Today's summary</h2>
            @if ($schedule)
                <p class="mt-1 text-xs text-ink-muted">
                    Active schedule: {{ $schedule->name }}
                    (<span class="tabular-nums">{{ substr((string) $schedule->clock_in_time, 0, 5) }}</span>
                    to
                    <span class="tabular-nums">{{ substr((string) $schedule->clock_out_time, 0, 5) }}</span>,
                    {{ (int) $schedule->late_tolerance_minutes }} min tolerance)
                </p>
            @else
                <p class="mt-1 text-xs text-ink-muted">No active work schedule configured.</p>
            @endif
        </div>

        @if ($todayAttendance === null)
            <div class="px-5 py-6 text-sm text-ink-muted">
                No clock-in recorded for today yet.
            </div>
        @else
            @php
                $statusClass = match ((string) $todayAttendance->status) {
                    'present' => 'bg-status-present-bg text-status-present',
                    'late' => 'bg-status-pending-bg text-status-pending',
                    'absent' => 'bg-status-absent-bg text-status-absent',
                    'leave' => 'bg-status-leave-bg text-status-leave',
                    default => 'bg-surface-subtle text-ink-muted',
                };
            @endphp
            <div class="divide-y divide-base-300 px-5">
                <div class="grid grid-cols-1 gap-4 py-4 sm:grid-cols-3">
                    <div>
                        <p class="text-xs font-medium text-ink-muted">Status</p>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $statusClass }}">
                                {{ ucfirst((string) $todayAttendance->status) }}
                            </span>
                            @if ($todayAttendance->is_flagged_location)
                                <span class="badge border-0 bg-status-pending-bg px-2.5 py-2.5 text-xs font-semibold text-status-pending">
                                    Flagged
                                </span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-ink-muted">Clock in</p>
                        <p class="mt-1 text-sm font-medium tabular-nums text-base-content">
                            {{ $todayAttendance->clock_in_at?->setTimezone($timezone)->format('H:i:s') ?? '-' }}
                        </p>
                        @if ($todayAttendance->clock_in_photo_path)
                            <a
                                href="{{ route('attendance.photo', ['attendance' => $todayAttendance, 'type' => 'in']) }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-1 inline-block text-xs font-medium text-primary hover:text-secondary"
                            >
                                View check-in selfie
                            </a>
                        @endif
                    </div>

                    <div>
                        <p class="text-xs font-medium text-ink-muted">Clock out</p>
                        <p class="mt-1 text-sm font-medium tabular-nums text-base-content">
                            {{ $todayAttendance->clock_out_at?->setTimezone($timezone)->format('H:i:s') ?? '-' }}
                        </p>
                        @if ($todayAttendance->clock_out_photo_path)
                            <a
                                href="{{ route('attendance.photo', ['attendance' => $todayAttendance, 'type' => 'out']) }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-1 inline-block text-xs font-medium text-primary hover:text-secondary"
                            >
                                View check-out selfie
                            </a>
                        @endif
                    </div>
                </div>

                @if ($todayAttendance->notes)
                    <div class="py-3 text-xs text-ink-muted">
                        <span class="font-medium text-base-content">Notes:</span> {{ $todayAttendance->notes }}
                    </div>
                @endif
            </div>
        @endif
    </section>

    <section aria-label="Record attendance" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 class="text-sm font-semibold text-base-content">Record check-in or check-out</h2>
            <p class="mt-1 text-xs text-ink-muted">
                @if ($hasOfficeCoords)
                    Allowed office radius: <span class="tabular-nums font-medium text-base-content">{{ (int) $officeRadius }} m</span>.
                @else
                    Office coordinates are not configured.
                @endif
                Selfie photos are stored privately and visible only to you, your manager, and HR admins.
            </p>
        </div>

        <div class="space-y-5 p-5">
            <div class="space-y-3 border-b border-base-300 pb-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-medium text-base-content">GPS coordinates</p>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            @if ($lat !== null && $lng !== null && $lat !== '' && $lng !== '')
                                Captured: <span class="tabular-nums text-base-content">{{ $lat }}, {{ $lng }}</span>
                            @else
                                Not captured yet.
                            @endif
                        </p>
                    </div>

                    <button
                        type="button"
                        x-on:click="captureLocation()"
                        x-bind:disabled="locating"
                        class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content hover:border-primary hover:bg-base-100 hover:text-primary"
                    >
                        <span x-show="!locating">Capture GPS location</span>
                        <span x-show="locating" x-cloak>Requesting location...</span>
                    </button>
                </div>

                <p x-show="geoMessage" x-cloak role="status" class="text-xs font-medium text-status-present" x-text="geoMessage"></p>
                <p x-show="geoError" x-cloak role="alert" class="text-xs font-medium text-status-absent" x-text="geoError"></p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="attendance-lat" class="block text-xs font-medium text-ink-muted">Latitude</label>
                        <input
                            id="attendance-lat"
                            type="text"
                            inputmode="decimal"
                            wire:model="lat"
                            placeholder="-6.2250140"
                            class="input input-bordered mt-1 min-h-11 w-full bg-surface-subtle tabular-nums @error('lat') input-error @enderror"
                        >
                    </div>

                    <div>
                        <label for="attendance-lng" class="block text-xs font-medium text-ink-muted">Longitude</label>
                        <input
                            id="attendance-lng"
                            type="text"
                            inputmode="decimal"
                            wire:model="lng"
                            placeholder="106.8096450"
                            class="input input-bordered mt-1 min-h-11 w-full bg-surface-subtle tabular-nums @error('lng') input-error @enderror"
                        >
                    </div>
                </div>

                @error('location')
                    <p role="alert" class="text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
                @error('lat')
                    <p role="alert" class="text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
                @error('lng')
                    <p role="alert" class="text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2 border-b border-base-300 pb-5">
                <label for="attendance-photo" class="block text-sm font-medium text-base-content">Selfie photo (JPG or PNG, max 5 MB)</label>
                <input
                    id="attendance-photo"
                    type="file"
                    accept="image/jpeg,image/png"
                    capture="user"
                    wire:model="photo"
                    class="file-input file-input-bordered min-h-11 w-full bg-surface-subtle"
                >

                <div wire:loading wire:target="photo" role="status" class="text-xs font-medium text-primary">
                    Uploading selfie...
                </div>

                @if ($photo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                    <div class="flex items-center justify-between gap-3 pt-1 text-xs text-ink-muted">
                        <span class="truncate">Selected: {{ $photo->getClientOriginalName() }}</span>
                        <button
                            type="button"
                            wire:click="clearPhoto"
                            class="btn btn-sm btn-outline min-h-8 shrink-0 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                        >
                            Remove
                        </button>
                    </div>
                @endif

                @error('photo')
                    <p role="alert" class="text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="attendance-notes" class="block text-sm font-medium text-base-content">Notes (optional)</label>
                <textarea
                    id="attendance-notes"
                    rows="2"
                    wire:model="notes"
                    placeholder="Add context such as client site visit or remote work note"
                    class="textarea textarea-bordered mt-1 w-full bg-surface-subtle @error('notes') textarea-error @enderror"
                ></textarea>
                @error('notes')
                    <p role="alert" class="mt-1 text-xs font-medium text-status-absent">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center">
                @if ($todayAttendance === null)
                    <button
                        type="button"
                        wire:click="clockIn"
                        wire:loading.attr="disabled"
                        wire:target="clockIn,photo"
                        class="btn btn-primary min-h-11"
                    >
                        <span wire:loading.remove wire:target="clockIn">Clock in</span>
                        <span wire:loading wire:target="clockIn">Recording clock-in...</span>
                    </button>
                @elseif ($todayAttendance->clock_in_at !== null && $todayAttendance->clock_out_at === null)
                    <button
                        type="button"
                        wire:click="clockOut"
                        wire:loading.attr="disabled"
                        wire:target="clockOut,photo"
                        class="btn btn-primary min-h-11"
                    >
                        <span wire:loading.remove wire:target="clockOut">Clock out</span>
                        <span wire:loading wire:target="clockOut">Recording clock-out...</span>
                    </button>
                @else
                    <p class="text-sm font-medium text-ink-muted">
                        Today's attendance is complete.
                    </p>
                @endif
            </div>
        </div>
    </section>
</div>
