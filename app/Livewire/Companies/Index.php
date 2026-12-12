<?php

namespace App\Livewire\Companies;

use App\Actions\Companies\SaveCompanyAction;
use App\Domain\Data\CompanyData;
use App\Models\Company;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Companies')]
final class Index extends Component
{
    public bool $showForm = false;

    public int|null $editingId = null;

    public string|null $name = null;

    public string|null $uniqueName = null;

    /**
     * Open a blank company form.
     */
    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    /**
     * Load a company into the form.
     */
    public function edit(int $companyId): void
    {
        $company = Company::query()->findOrFail($companyId);

        $this->editingId = $company->id;
        $this->name = $company->name;
        $this->uniqueName = $company->unique_name;
        $this->showForm = true;
        $this->resetValidation();
    }

    /**
     * Persist the company currently being created or edited.
     */
    public function save(): void
    {
        $validated = $this->doValidation();
        $wasCreating = $this->editingId === null;

        $company = $this->editingId === null ? null : Company::query()->findOrFail($this->editingId);

        app(SaveCompanyAction::class)->execute(
            data: new CompanyData(
                name: $validated['name'],
                uniqueName: $validated['uniqueName'],
            ),
            company: $company,
        );

        $this->showForm = false;
        $this->resetForm();

        $this->dispatch(event: 'notify', message: $wasCreating ? 'Company added.' : 'Company updated.', variant: 'success');
    }

    /**
     * Close the form without saving.
     */
    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->name = prepareInput(value: $this->name);
        $this->uniqueName = prepareInput(value: $this->uniqueName);

        return $this->validate(rules: [
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'uniqueName' => [
                'required',
                'string',
                'max:255',
                Rule::unique(table: 'companies', column: 'unique_name')->ignore(id: $this->editingId, idColumn: 'id'),
            ],
        ]);
    }

    /**
     * Render the company library.
     */
    public function render(): View
    {
        return view(
            view: 'livewire.companies.index',
            data: [
                'companies' => Company::query()
                    ->withCount(['accounts', 'trades', 'symbols'])
                    ->orderBy(column: 'name')
                    ->get(),
            ]
        );
    }

    /**
     * Reset the form to its initial state.
     */
    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = null;
        $this->uniqueName = null;
    }
}
