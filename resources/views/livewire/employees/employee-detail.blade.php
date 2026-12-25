<div class="space-y-6">
    @php
        $statusClasses = match ((string) $employee->employment_status) {
            'active' => 'bg-status-present-bg text-status-present',
            'probation' => 'bg-status-pending-bg text-status-pending',
            'resigned' => 'bg-status-absent-bg text-status-absent',
            default => 'bg-surface-subtle text-ink-muted',
        };
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-base-content">{{ $employee->full_name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-muted">
                <span class="tabular-nums">{{ $employee->employee_code }}</span>
                <span aria-hidden="true"> / </span>
                <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $statusClasses }}">{{ ucfirst((string) $employee->employment_status) }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('viewAny', \App\Models\Employee::class)
                <a
                    href="{{ route('employees.index') }}"
                    wire:navigate
                    class="btn btn-outline min-h-11 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
                >
                    Back to directory
                </a>
            @endcan

            @if ($canUpdate)
                <a
                    href="{{ route('employees.edit', $employee) }}"
                    wire:navigate
                    class="btn btn-primary min-h-11 no-underline"
                >
                    Edit employee
                </a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div role="status" class="alert border border-status-present/25 bg-status-present-bg text-sm font-medium text-status-present">
            {{ session('status') }}
        </div>
    @endif

    <section aria-labelledby="employment-summary-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
        <div class="border-b border-base-300 px-5 py-4">
            <h2 id="employment-summary-heading" class="text-base font-semibold text-base-content">Employment profile</h2>
        </div>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
            <div>
                <dt class="text-xs font-medium text-ink-muted">Department</dt>
                <dd class="mt-1 text-sm font-medium text-base-content">{{ $employee->department?->name ?? '-' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium text-ink-muted">Job position</dt>
                <dd class="mt-1 text-sm font-medium text-base-content">{{ $employee->jobPosition?->name ?? '-' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium text-ink-muted">Direct manager</dt>
                <dd class="mt-1 text-sm font-medium text-base-content">{{ $employee->manager?->full_name ?? '-' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium text-ink-muted">Email</dt>
                <dd class="mt-1 text-sm text-base-content">{{ $employee->email ?? '-' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium text-ink-muted">Phone</dt>
                <dd class="mt-1 text-sm tabular-nums text-base-content">{{ $employee->phone ?? '-' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-medium text-ink-muted">Join date</dt>
                <dd class="mt-1 text-sm tabular-nums text-base-content">{{ $employee->join_date->format('Y-m-d') }}</dd>
            </div>

            @if ($employee->resigned_at)
                <div>
                    <dt class="text-xs font-medium text-ink-muted">Resignation date</dt>
                    <dd class="mt-1 text-sm tabular-nums text-base-content">{{ $employee->resigned_at->format('Y-m-d') }}</dd>
                </div>
            @endif
        </dl>
    </section>

    @if ($canViewSensitive && $sensitive !== null)
        <section aria-labelledby="sensitive-info-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
            <div class="border-b border-base-300 px-5 py-4">
                <h2 id="sensitive-info-heading" class="text-base font-semibold text-base-content">Identity and compensation</h2>
                <p class="mt-1 text-xs text-ink-muted">Restricted to HR administrators and this employee.</p>
            </div>

            <dl class="grid grid-cols-1 gap-x-6 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
                <div>
                    <dt class="text-xs font-medium text-ink-muted">NIK (national ID)</dt>
                    <dd class="mt-1 text-sm tabular-nums text-base-content">{{ $sensitive->nik ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-ink-muted">Basic salary</dt>
                    <dd class="mt-1 text-sm font-medium tabular-nums text-base-content">{{ number_format((float) $sensitive->basic_salary, 2) }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-ink-muted">Bank name</dt>
                    <dd class="mt-1 text-sm text-base-content">{{ $sensitive->bank_name ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-ink-muted">Account number</dt>
                    <dd class="mt-1 text-sm tabular-nums text-base-content">{{ $sensitive->bank_account_number ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-ink-muted">Account holder</dt>
                    <dd class="mt-1 text-sm text-base-content">{{ $sensitive->bank_account_holder ?? '-' }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="documents-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
            <div class="border-b border-base-300 px-5 py-4">
                <h2 id="documents-heading" class="text-base font-semibold text-base-content">Private documents</h2>
                <p class="mt-1 text-xs text-ink-muted">Stored on private disk and streamed only to authorized users.</p>
            </div>

            @if ($documentMessage !== '')
                <div role="status" class="alert rounded-none border-x-0 border-t-0 border-b border-status-present/25 bg-status-present-bg px-5 py-3 text-sm font-medium text-status-present">
                    {{ $documentMessage }}
                </div>
            @endif

            @if ($canManageDocuments)
                <form wire:submit="uploadDocument" class="grid grid-cols-1 gap-4 border-b border-base-300 bg-surface-subtle p-5 sm:grid-cols-3 sm:items-end">
                    <div>
                        <label for="document-type" class="block text-xs font-medium text-ink-muted">Document type</label>
                        <select
                            id="document-type"
                            wire:model="documentType"
                            class="select select-bordered mt-1 min-h-11 w-full bg-base-100 @error('documentType') select-error @enderror"
                        >
                            @foreach ($documentTypeLabels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('documentType')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="document-file" class="block text-xs font-medium text-ink-muted">File (PDF, JPG, PNG, max 5 MB)</label>
                        <input
                            id="document-file"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            wire:model="documentFile"
                            class="file-input file-input-bordered mt-1 min-h-11 w-full bg-base-100"
                        >
                        @error('documentFile')
                            <p class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-3">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="btn btn-primary min-h-11 w-full sm:w-auto"
                        >
                            Upload document
                        </button>
                        <span wire:loading wire:target="documentFile,uploadDocument" class="text-xs font-medium text-primary">Uploading...</span>
                    </div>
                </form>
            @endif

            @if ($documents->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-medium text-base-content">No documents uploaded yet.</p>
                    <p class="mt-1 text-xs text-ink-muted">
                        {{ $canManageDocuments ? 'Upload contracts, IDs, or certificates using the form above.' : 'Documents added by HR appear here for private download.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table min-w-[36rem]">
                        <thead>
                            <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                                <th scope="col" class="px-5 py-3">File</th>
                                <th scope="col" class="px-5 py-3">Type</th>
                                <th scope="col" class="px-5 py-3">Uploaded</th>
                                <th scope="col" class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($documents as $document)
                                <tr class="hover:bg-base-200/50">
                                    <td class="px-5 py-3 font-medium text-base-content">{{ $document->original_filename }}</td>
                                    <td class="px-5 py-3 text-ink-muted">{{ $documentTypeLabels[$document->type] ?? ucfirst((string) $document->type) }}</td>
                                    <td class="px-5 py-3 tabular-nums text-ink-muted">{{ $document->created_at?->copy()->setTimezone($timezone)->format('Y-m-d') ?? '-' }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('employees.documents.download', [$employee, $document]) }}"
                                                class="btn btn-sm btn-outline min-h-9 border-base-300 bg-base-100 text-base-content no-underline hover:border-primary hover:bg-base-100 hover:text-primary"
                                            >
                                                Download
                                            </a>
                                            @if ($canManageDocuments)
                                                <button
                                                    type="button"
                                                    wire:click="deleteDocument({{ $document->id }})"
                                                    wire:confirm="Delete this document permanently?"
                                                    class="btn btn-sm btn-outline min-h-9 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                                                >
                                                    Delete
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    @if ($canManagePayroll)
        <section aria-labelledby="salary-components-heading" class="card overflow-hidden border border-base-300 bg-base-100" style="box-shadow: var(--shadow-card);">
            <div class="border-b border-base-300 px-5 py-4">
                <h2 id="salary-components-heading" class="text-base font-semibold text-base-content">Salary components</h2>
                <p class="mt-1 text-xs text-ink-muted">Admin-only flat monthly earning and deduction overrides included in draft payroll runs.</p>
            </div>

            @if ($salaryComponentMessage !== '')
                <div role="status" class="alert rounded-none border-x-0 border-t-0 border-b border-status-present/25 bg-status-present-bg px-5 py-3 text-sm font-medium text-status-present">
                    {{ $salaryComponentMessage }}
                </div>
            @endif

            <form wire:submit="assignSalaryComponent" class="grid grid-cols-1 gap-4 border-b border-base-300 bg-surface-subtle p-5 sm:grid-cols-3 sm:items-end">
                <div>
                    <label for="salary-component-select" class="block text-xs font-medium text-ink-muted">Component</label>
                    <select
                        id="salary-component-select"
                        wire:model="salaryComponentId"
                        required
                        class="select select-bordered mt-1 min-h-11 w-full bg-base-100 @error('salaryComponentId') select-error @enderror"
                    >
                        <option value="">Select component</option>
                        @foreach ($availableSalaryComponents as $component)
                            <option value="{{ $component->id }}">
                                {{ $component->name }} ({{ ucfirst((string) $component->type) }}, default {{ \App\Support\Money::format($component->default_amount) }})
                            </option>
                        @endforeach
                    </select>
                    @error('salaryComponentId')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="salary-component-amount" class="block text-xs font-medium text-ink-muted">Amount override (blank uses default)</label>
                    <input
                        id="salary-component-amount"
                        type="number"
                        min="0"
                        step="0.01"
                        wire:model="salaryComponentAmount"
                        placeholder="Use default amount"
                        class="input input-bordered mt-1 min-h-11 w-full bg-base-100 tabular-nums @error('salaryComponentAmount') input-error @enderror"
                    >
                    @error('salaryComponentAmount')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-status-absent">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-11 w-full sm:w-auto"
                    >
                        Assign component
                    </button>
                    <span wire:loading wire:target="assignSalaryComponent,removeSalaryComponent" class="text-xs font-medium text-primary">Saving...</span>
                </div>
            </form>

            @if ($assignedSalaryComponents->isEmpty())
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-medium text-base-content">No salary components assigned yet.</p>
                    <p class="mt-1 text-xs text-ink-muted">Only basic salary will apply until components are assigned above.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table min-w-[36rem]">
                        <thead>
                            <tr class="bg-surface-subtle text-xs font-semibold text-ink-muted">
                                <th scope="col" class="px-5 py-3">Component</th>
                                <th scope="col" class="px-5 py-3">Type</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3 text-right">Amount</th>
                                <th scope="col" class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assignedSalaryComponents as $assignment)
                                <tr wire:key="employee-component-{{ $assignment->id }}" class="hover:bg-base-200/50">
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-base-content">{{ $assignment->salaryComponent?->name ?? '-' }}</p>
                                        <p class="text-xs tabular-nums text-ink-muted">{{ $assignment->salaryComponent?->code ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-3">
                                        <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $assignment->salaryComponent?->type === 'earning' ? 'bg-status-present-bg text-status-present' : 'bg-status-pending-bg text-status-pending' }}">
                                            {{ $assignment->salaryComponent ? ucfirst((string) $assignment->salaryComponent->type) : '-' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3">
                                        <span class="badge border-0 px-2.5 py-2.5 text-xs font-semibold {{ $assignment->salaryComponent?->is_active ? 'bg-status-present-bg text-status-present' : 'bg-surface-subtle text-ink-muted' }}">
                                            {{ $assignment->salaryComponent?->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right tabular-nums text-base-content">{{ \App\Support\Money::format($assignment->amount) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <button
                                            type="button"
                                            wire:click="removeSalaryComponent({{ $assignment->id }})"
                                            wire:confirm="Remove this salary component from the employee?"
                                            wire:loading.attr="disabled"
                                            class="btn btn-sm btn-outline min-h-9 border-status-absent/30 text-status-absent hover:border-status-absent hover:bg-status-absent-bg"
                                        >
                                            Remove
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>
