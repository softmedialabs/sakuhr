<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">{{ $isEditing ? 'Edit employee' : 'Add employee' }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $isEditing ? 'Update employee profile, placement, and compensation details.' : 'Create a new employee record. Sensitive fields remain restricted to HR administrators and the employee.' }}
            </p>
        </div>

        <a
            href="{{ $isEditing && $employee ? route('employees.show', $employee) : route('employees.index') }}"
            wire:navigate
            class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
        >
            {{ $isEditing ? 'Back to profile' : 'Back to directory' }}
        </a>
    </div>

    <form wire:submit="save" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="space-y-6 p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-base-content">Identity and contact</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="employee-code" class="block text-sm font-medium text-base-content">Employee code</label>
                        <input
                            id="employee-code"
                            type="text"
                            wire:model="employee_code"
                            required
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('employee_code') input-error @enderror"
                            placeholder="EMP-001"
                        >
                        @error('employee_code')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="full-name" class="block text-sm font-medium text-base-content">Full name</label>
                        <input
                            id="full-name"
                            type="text"
                            wire:model="full_name"
                            required
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('full_name') input-error @enderror"
                            placeholder="Your full name"
                        >
                        @error('full_name')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-email" class="block text-sm font-medium text-base-content">Email (optional)</label>
                        <input
                            id="employee-email"
                            type="email"
                            wire:model="email"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('email') input-error @enderror"
                            placeholder="email@example.com"
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-phone" class="block text-sm font-medium text-base-content">Phone (optional)</label>
                        <input
                            id="employee-phone"
                            type="text"
                            wire:model="phone"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('phone') input-error @enderror"
                            placeholder="081234567890"
                        >
                        @error('phone')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employee-nik" class="block text-sm font-medium text-base-content">NIK (national ID, optional)</label>
                        <input
                            id="employee-nik"
                            type="text"
                            wire:model="nik"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('nik') input-error @enderror"
                            placeholder="16-digit ID number"
                        >
                        @error('nik')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-base-300 pt-6">
                <h2 class="text-base font-semibold text-base-content">Placement and status</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="employee-department" class="block text-sm font-medium text-base-content">Department</label>
                        <select
                            id="employee-department"
                            wire:model="department_id"
                            class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('department_id') select-error @enderror"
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
                        <label for="employee-position" class="block text-sm font-medium text-base-content">Job position</label>
                        <select
                            id="employee-position"
                            wire:model="job_position_id"
                            class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('job_position_id') select-error @enderror"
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
                        <label for="employee-manager" class="block text-sm font-medium text-base-content">Direct manager</label>
                        <select
                            id="employee-manager"
                            wire:model="manager_id"
                            class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('manager_id') select-error @enderror"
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
                        <label for="join-date" class="block text-sm font-medium text-base-content">Join date</label>
                        <input
                            id="join-date"
                            type="date"
                            wire:model="join_date"
                            required
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('join_date') input-error @enderror"
                        >
                        @error('join_date')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="employment-status" class="block text-sm font-medium text-base-content">Employment status</label>
                        <select
                            id="employment-status"
                            wire:model="employment_status"
                            class="select select-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('employment_status') select-error @enderror"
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
                        <label for="resigned-at" class="block text-sm font-medium text-base-content">Resignation date (optional)</label>
                        <input
                            id="resigned-at"
                            type="date"
                            wire:model="resigned_at"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('resigned_at') input-error @enderror"
                        >
                        @error('resigned_at')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-base-300 pt-6">
                <h2 class="text-base font-semibold text-base-content">Compensation and bank account</h2>
                <p class="mt-1 text-xs text-ink-muted">Visible only to HR administrators and the employee themselves.</p>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="basic-salary" class="block text-sm font-medium text-base-content">Basic salary</label>
                        <input
                            id="basic-salary"
                            type="number"
                            min="0"
                            step="0.01"
                            wire:model="basic_salary"
                            required
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('basic_salary') input-error @enderror"
                        >
                        @error('basic_salary')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bank-name" class="block text-sm font-medium text-base-content">Bank name (optional)</label>
                        <input
                            id="bank-name"
                            type="text"
                            wire:model="bank_name"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('bank_name') input-error @enderror"
                        >
                        @error('bank_name')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bank-account-number" class="block text-sm font-medium text-base-content">Account number (optional)</label>
                        <input
                            id="bank-account-number"
                            type="text"
                            wire:model="bank_account_number"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle tabular-nums @error('bank_account_number') input-error @enderror"
                        >
                        @error('bank_account_number')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bank-account-holder" class="block text-sm font-medium text-base-content">Account holder name (optional)</label>
                        <input
                            id="bank-account-holder"
                            type="text"
                            wire:model="bank_account_holder"
                            class="input input-bordered mt-1.5 min-h-11 w-full bg-surface-subtle @error('bank_account_holder') input-error @enderror"
                        >
                        @error('bank_account_holder')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{ app(\App\Support\Extensions\ExtensionSlots::class)->render('employee.form.fields.after', ['employee' => $employee]) }}
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-base-300 bg-surface-subtle px-5 py-4 sm:px-6">
            <span wire:loading wire:target="save" class="mr-auto text-xs font-medium text-primary">Saving employee...</span>

            <a
                href="{{ $isEditing && $employee ? route('employees.show', $employee) : route('employees.index') }}"
                wire:navigate
                class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
            >
                Cancel
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="btn btn-primary min-h-11"
            >
                {{ $isEditing ? 'Update employee' : 'Create employee' }}
            </button>
        </div>
    </form>

    {{ app(\App\Support\Extensions\ExtensionSlots::class)->render('employee.form.extra_tabs', ['employee' => $employee]) }}
</div>
