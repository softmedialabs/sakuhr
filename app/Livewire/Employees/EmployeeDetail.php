<?php

namespace App\Livewire\Employees;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeSalaryComponent;
use App\Models\PayrollPeriod;
use App\Models\SalaryComponent;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class EmployeeDetail extends Component
{
    use WithFileUploads;

    public int $employeeId;

    public string $documentType = 'id_card';

    /** @var TemporaryUploadedFile|null */
    public mixed $documentFile = null;

    public string $documentMessage = '';

    public string $salaryComponentId = '';

    public string $salaryComponentAmount = '';

    public string $salaryComponentMessage = '';

    /**
     * Store only the employee ID to prevent serializing PII in Livewire state.
     */
    public function mount(Employee $employee): void
    {
        Gate::authorize('view', $employee);

        $this->employeeId = $employee->id;
    }

    /**
     * Validate and store a private document under employee-documents/{employee_id}/.
     */
    public function uploadDocument(): void
    {
        Gate::authorize('create', EmployeeDocument::class);

        $this->documentMessage = '';

        $this->validate([
            'documentType' => ['required', 'string', 'in:id_card,tax_id,contract,certificate,other'],
            'documentFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $this->documentFile;

        if (! $file instanceof TemporaryUploadedFile) {
            $this->addError('documentFile', 'Please select a valid document file.');

            return;
        }

        $employee = Employee::query()->select(['id'])->findOrFail($this->employeeId);
        $extension = strtolower($file->extension() ?: '');

        if ($extension === '' || ! in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            $this->addError('documentFile', 'The document must be a valid PDF, JPG, JPEG, or PNG file.');

            return;
        }

        $storedName = Str::uuid()->toString().'.'.$extension;
        $disk = (string) config('filesystems.default', 'local');
        $path = $file->storeAs('employee-documents/'.$employee->id, $storedName, $disk);

        if (! is_string($path) || $path === '') {
            $this->addError('documentFile', 'Unable to store the document. Please try again.');

            return;
        }

        $cleanName = preg_replace('/[\x00-\x1F\x7F]/', '', $file->getClientOriginalName()) ?? '';
        $originalName = basename(str_replace('\\', '/', $cleanName));

        if ($originalName === '') {
            $originalName = 'document.'.$extension;
        }

        EmployeeDocument::query()->create([
            'employee_id' => $employee->id,
            'type' => $this->documentType,
            'file_path' => $path,
            'original_filename' => $originalName,
            'uploaded_by' => Auth::id(),
        ]);

        $this->documentFile = null;
        $this->documentType = 'id_card';
        $this->documentMessage = 'Document uploaded to private storage.';
    }

    /**
     * Delete an employee document record and remove its private storage file.
     */
    public function deleteDocument(int $documentId): void
    {
        $document = EmployeeDocument::query()
            ->where('employee_id', $this->employeeId)
            ->findOrFail($documentId);

        Gate::authorize('delete', $document);

        $disk = (string) config('filesystems.default', 'local');
        $filePath = $document->file_path;
        $document->delete();

        $storage = Storage::disk($disk);

        if ($storage->exists($filePath)) {
            $storage->delete($filePath);
        }

        $this->documentMessage = 'Document deleted.';
    }

    /**
     * Assign or update a flat salary component override for this employee (admin only).
     */
    public function assignSalaryComponent(): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->salaryComponentMessage = '';

        $data = validator([
            'salaryComponentId' => trim($this->salaryComponentId),
            'salaryComponentAmount' => trim($this->salaryComponentAmount),
        ], [
            'salaryComponentId' => ['required', 'integer', 'exists:salary_components,id'],
            'salaryComponentAmount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ])->validate();

        $component = SalaryComponent::query()->findOrFail((int) $data['salaryComponentId']);
        $rawAmount = $data['salaryComponentAmount'] !== '' && $data['salaryComponentAmount'] !== null
            ? $data['salaryComponentAmount']
            : $component->default_amount;

        EmployeeSalaryComponent::query()->updateOrCreate(
            [
                'employee_id' => $this->employeeId,
                'salary_component_id' => $component->id,
            ],
            [
                'amount' => Money::fromCents(Money::toCents($rawAmount)),
            ]
        );

        $this->salaryComponentId = '';
        $this->salaryComponentAmount = '';
        $this->salaryComponentMessage = 'Salary component assigned.';
    }

    /**
     * Remove a salary component assignment from this employee (admin only).
     */
    public function removeSalaryComponent(int $assignmentId): void
    {
        Gate::authorize('managePayroll', PayrollPeriod::class);

        $this->salaryComponentMessage = '';

        $assignment = EmployeeSalaryComponent::query()
            ->where('employee_id', $this->employeeId)
            ->findOrFail($assignmentId);

        $assignment->delete();

        $this->salaryComponentMessage = 'Salary component removed.';
    }

    public function render(): View
    {
        $employee = Employee::query()
            ->select([
                'id',
                'employee_code',
                'full_name',
                'email',
                'phone',
                'department_id',
                'job_position_id',
                'manager_id',
                'join_date',
                'employment_status',
                'resigned_at',
            ])
            ->with(['department:id,name', 'jobPosition:id,name', 'manager:id,full_name,employee_code'])
            ->findOrFail($this->employeeId);

        Gate::authorize('view', $employee);

        $canViewSensitive = Gate::allows('viewSensitive', $employee);
        $canManageDocuments = Gate::allows('create', EmployeeDocument::class);
        $canManagePayroll = Gate::allows('managePayroll', PayrollPeriod::class);
        $canUpdate = Gate::allows('update', $employee);

        $sensitive = null;
        $documents = collect();
        $assignedSalaryComponents = collect();
        $availableSalaryComponents = collect();

        if ($canViewSensitive) {
            $sensitive = Employee::query()
                ->select(['id', 'nik', 'basic_salary', 'bank_name', 'bank_account_number', 'bank_account_holder'])
                ->findOrFail($this->employeeId);

            $documents = EmployeeDocument::query()
                ->where('employee_id', $this->employeeId)
                ->latest()
                ->get();
        }

        if ($canManagePayroll) {
            $assignedSalaryComponents = EmployeeSalaryComponent::query()
                ->where('employee_id', $this->employeeId)
                ->with('salaryComponent:id,name,code,type,is_active')
                ->orderBy('id')
                ->get();

            $availableSalaryComponents = SalaryComponent::query()
                ->select(['id', 'name', 'code', 'type', 'default_amount', 'is_active'])
                ->where('is_active', true)
                ->orderBy('type')
                ->orderBy('name')
                ->get();
        }

        $timezone = CompanySetting::query()->value('timezone') ?: (string) config('app.timezone', 'UTC');

        return view('livewire.employees.employee-detail', [
            'employee' => $employee,
            'sensitive' => $sensitive,
            'documents' => $documents,
            'assignedSalaryComponents' => $assignedSalaryComponents,
            'availableSalaryComponents' => $availableSalaryComponents,
            'canViewSensitive' => $canViewSensitive,
            'canManageDocuments' => $canManageDocuments,
            'canManagePayroll' => $canManagePayroll,
            'canUpdate' => $canUpdate,
            'documentTypeLabels' => $this->documentTypeLabels(),
            'timezone' => (string) $timezone,
        ])->title($employee->full_name);
    }

    /**
     * Return human-readable labels for supported document types.
     *
     * @return array<string, string>
     */
    protected function documentTypeLabels(): array
    {
        return [
            'id_card' => 'ID Card',
            'tax_id' => 'Tax ID',
            'contract' => 'Contract',
            'certificate' => 'Certificate',
            'other' => 'Other',
        ];
    }
}
