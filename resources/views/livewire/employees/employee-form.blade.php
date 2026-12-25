<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $isEditing ? 'Edit employee' : 'Add employee' }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $isEditing ? 'Update employee profile, placement, and compensation details.' : 'Create a new employee record. Sensitive fields remain restricted to HR administrators and the employee.' }}
            </p>
        </div>

        <a
            href="{{ $isEditing && $employee ? route('employees.show', $employee) : route('employees.index') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-subtle bg-surface px-4 py-2 text-sm font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
        >
            {{ $isEditing ? 'Back to profile' : 'Back to directory' }}
        </a>
    </div>

    <form wire:submit="save" class="rounded-lg border border-border-subtle bg-surface">
        <div class="space-y-6 p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-ink">Identity and contact</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="employee-code" class="block text-sm font-medium text-ink">Employee code</label>
                        <input
                            id="employee-code"
                            type="text"
                            wire:model="employee_code"
                            required
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                            placeholder="EMP-001"
                        >
                        @error('employee_code')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="full-name" class="block text-sm font-medium text-ink">Full name</label>
                        <input
                            id="full-name"
                            type="text"
                            wire:model="full_name"
                            required
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                            placeholder="Your full name"
                        >
                        @error('full_name')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-email" class="block text-sm font-medium text-ink">Email (optional)</label>
                        <input
                            id="employee-email"
                            type="email"
                            wire:model="email"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                            placeholder="email@example.com"
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-phone" class="block text-sm font-medium text-ink">Phone (optional)</label>
                        <input
                            id="employee-phone"
                            type="text"
                            wire:model="phone"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                            placeholder="081234567890"
                        >
                        @error('phone')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-nik" class="block text-sm font-medium text-ink">NIK (national ID, optional)</label>
                        <input
                            id="employee-nik"
                            type="text"
                            wire:model="nik"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                            placeholder="16-digit ID number"
                        >
                        @error('nik')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-border-subtle pt-6">
                <h2 class="text-base font-semibold text-ink">Placement and status</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="employee-department" class="block text-sm font-medium text-ink">Department</label>
                        <select
                            id="employee-department"
                            wire:model="department_id"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                        >
                            <option value="">Unassigned</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}">{{ $department->name }}</option>
                            @endforeach
                        </select>
                        @error('department_id')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-position" class="block text-sm font-medium text-ink">Job position</label>
                        <select
                            id="employee-position"
                            wire:model="job_position_id"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                        >
                            <option value="">Unassigned</option>
                            @foreach ($positions as $position)
                                <option value="{{ $position->id }}">{{ $position->name }}</option>
                            @endforeach
                        </select>
                        @error('job_position_id')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-manager" class="block text-sm font-medium text-ink">Direct manager</label>
                        <select
                            id="employee-manager"
                            wire:model="manager_id"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                        >
                            <option value="">None</option>
                            @foreach ($managers as $manager)
                                <option value="{{ $manager->id }}">{{ $manager->full_name }} ({{ $manager->employee_code }})</option>
                            @endforeach
                        </select>
                        @error('manager_id')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="join-date" class="block text-sm font-medium text-ink">Join date</label>
                        <input
                            id="join-date"
                            type="date"
                            wire:model="join_date"
                            required
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                        >
                        @error('join_date')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employment-status" class="block text-sm font-medium text-ink">Employment status</label>
                        <select
                            id="employment-status"
                            wire:model="employment_status"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                        >
                            <option value="active">Active</option>
                            <option value="probation">Probation</option>
                            <option value="resigned">Resigned</option>
                        </select>
                        @error('employment_status')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="resigned-at" class="block text-sm font-medium text-ink">Resignation date (optional)</label>
                        <input
                            id="resigned-at"
                            type="date"
                            wire:model="resigned_at"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                        >
                        @error('resigned_at')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-border-subtle pt-6">
                <h2 class="text-base font-semibold text-ink">Compensation and bank account</h2>
                <p class="mt-1 text-xs text-ink-muted">Visible only to HR administrators and the employee themselves.</p>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="basic-salary" class="block text-sm font-medium text-ink">Basic salary</label>
                        <input
                            id="basic-salary"
                            type="number"
                            min="0"
                            step="0.01"
                            wire:model="basic_salary"
                            required
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                        >
                        @error('basic_salary')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bank-name" class="block text-sm font-medium text-ink">Bank name (optional)</label>
                        <input
                            id="bank-name"
                            type="text"
                            wire:model="bank_name"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                        >
                        @error('bank_name')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bank-account-number" class="block text-sm font-medium text-ink">Account number (optional)</label>
                        <input
                            id="bank-account-number"
                            type="text"
                            wire:model="bank_account_number"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-teal-primary"
                        >
                        @error('bank_account_number')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bank-account-holder" class="block text-sm font-medium text-ink">Account holder name (optional)</label>
                        <input
                            id="bank-account-holder"
                            type="text"
                            wire:model="bank_account_holder"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-border-subtle bg-surface px-3 py-2 text-sm text-ink focus:border-teal-primary"
                        >
                        @error('bank_account_holder')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{ app(\App\Support\Extensions\ExtensionSlots::class)->render('employee.form.fields.after', ['employee' => $employee]) }}
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle bg-canvas px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save" class="mr-auto text-xs font-medium text-teal-primary">Saving employee...</span>

            <a
                href="{{ $isEditing && $employee ? route('employees.show', $employee) : route('employees.index') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-subtle bg-surface px-4 py-2 text-sm font-medium text-ink no-underline hover:border-teal-primary hover:text-teal-primary"
            >
                Cancel
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex min-h-11 items-center justify-center rounded-md bg-teal-primary px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-teal-hover disabled:opacity-60"
            >
                {{ $isEditing ? 'Update employee' : 'Create employee' }}
            </button>
        </div>
    </form>

    {{ app(\App\Support\Extensions\ExtensionSlots::class)->render('employee.form.extra_tabs', ['employee' => $employee]) }}
</div>
