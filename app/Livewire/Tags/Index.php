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
    public string|null $newTagName = null;

    public int|null $editingId = null;

    public string|null $editingName = null;

    public int|null $deletingId = null;

    public string $deletingName = '';

    /**
     * Create a tag from the quick-add field.
     */
    public function createTag(): void
    {
        $validated = $this->doValidation([
            'newTagName' => [
                'required',
                'string',
                'max:255',
                Rule::unique(table: 'tags', column: 'name'),
            ],
        ]);

        app(SaveTagAction::class)->execute(data: new TagData(name: $validated['newTagName']));

        $this->newTagName = null;

        $this->dispatch('notify', message: 'Tag created.', variant: 'success');
    }

    /**
     * Begin renaming a tag.
     */
    public function startEditing(int $tagId): void
    {
        $tag = Tag::query()->findOrFail($tagId);

        $this->editingId = $tag->id;
        $this->editingName = $tag->name;

        $this->resetValidation();
    }

    /**
     * Persist a tag rename.
     */
    public function saveEdit(): void
    {
        if ($this->editingId === null) {
            return;
        }

        $validated = $this->doValidation([
            'editingName' => [
                'required',
                'string',
                'max:255',
                Rule::unique(table: 'tags', column: 'name')->ignore($this->editingId),
            ],
        ]);

        $tag = Tag::query()->findOrFail($this->editingId);

        app(SaveTagAction::class)->execute(data: new TagData(name: $validated['editingName']), tag: $tag);

        $this->cancelEdit();

        $this->dispatch('notify', message: 'Tag renamed.', variant: 'success');
    }

    /**
     * Stop renaming without changing the tag.
     */
    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->editingName = null;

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

        $this->deletingId = null;
        $this->deletingName = '';
        $this->dispatch('notify', message: 'Tag deleted.', variant: 'success');
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function doValidation(array $rules): array
    {
        $this->newTagName = prepareInput(value: $this->newTagName);

        $this->editingName = prepareInput(value: $this->editingName);

        return $this->validate($rules);
    }

    /**
     * Render the tag library with usage counts.
     */
    public function render(): View
    {
        return view(
            view: 'livewire.tags.index',
            data: [
                'tags' => Tag::query()
                    ->withCount('trades')
                    ->orderBy(column: 'name')
                    ->get(),
            ]
        );
    }
}
