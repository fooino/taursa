<?php

namespace App\Livewire\Tags;

use App\Actions\Tags\DeleteTagAction;
use App\Actions\Tags\SaveTagAction;
use App\Domain\Data\TagData;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tags')]
final class Index extends Component
{
    public bool $showForm = false;

    public int|null $editingId = null;

    public string|null $name = null;

    public string|null $color = null;

    public int|null $deletingId = null;

    public string $deletingName = '';

    /**
     * Open a blank tag form.
     */
    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    /**
     * Load a tag into the form.
     */
    public function edit(int $tagId): void
    {
        $tag = Tag::query()->findOrFail($tagId);

        $this->editingId = $tag->id;
        $this->name = $tag->name;
        $this->color = array_key_exists($tag->color, Tag::COLORS) ? $tag->color : Tag::DEFAULT_COLOR;
        $this->showForm = true;
        $this->resetValidation();
    }

    /**
     * Persist the tag currently being created or edited.
     */
    public function save(): void
    {
        $validated = $this->doValidation();
        $wasCreating = $this->editingId === null;

        $tag = $this->editingId === null ? null : Tag::query()->findOrFail($this->editingId);

        app(SaveTagAction::class)->execute(
            data: new TagData(name: $validated['name'], color: $validated['color']),
            tag: $tag,
        );

        $this->showForm = false;
        $this->resetForm();

        $this->dispatch('notify', message: $wasCreating ? 'Tag added.' : 'Tag updated.', variant: 'success');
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
     * Open the delete confirmation for a tag.
     */
    public function requestDelete(int $tagId): void
    {
        $tag = Tag::query()->findOrFail($tagId);

        $this->deletingId = $tag->id;
        $this->deletingName = $tag->name;
    }

    /**
     * Close the delete confirmation.
     */
    public function cancelDelete(): void
    {
        $this->deletingId = null;
        $this->deletingName = '';
    }

    /**
     * Delete a tag and remove it from every trade.
     */
    public function deleteTag(): void
    {
        if ($this->deletingId === null) {
            return;
        }

        app(DeleteTagAction::class)->execute(tag: $this->deletingId);

        $this->cancelDelete();

        $this->dispatch('notify', message: 'Tag deleted.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->name = prepareInput(value: $this->name);
        $this->color = prepareInput(value: $this->color);

        return $this->validate(rules: [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(table: 'tags', column: 'name')->ignore(id: $this->editingId),
            ],
            'color' => [
                'required',
                'string',
                Rule::in(values: array_keys(Tag::COLORS)),
            ],
        ]);
    }

    /**
     * Render the tag library with usage counts.
     */
    public function render(): View
    {
        return view(
            view: 'livewire.tags.index',
            data: [
                'colors' => Tag::COLORS,
                'tags'   => Tag::query()
                    ->withCount('trades')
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
        $this->color = Tag::DEFAULT_COLOR;
    }
}
