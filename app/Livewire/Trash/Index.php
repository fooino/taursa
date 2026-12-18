<?php

namespace App\Livewire\Trash;

use App\Models\Account;
use App\Models\Symbol;
use App\Models\Tag;
use App\Models\Trade;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Trash')]
final class Index extends Component
{
    use WithPagination;

    /**
     * @var array<string, class-string<Model>>
     */
    private const array MODELS = [
        'accounts' => Account::class,
        'trades'   => Trade::class,
        'symbols'  => Symbol::class,
        'tags'     => Tag::class,
    ];

    #[Url(as: 'type', except: 'accounts')]
    public string $type = 'accounts';

    public function mount(): void
    {
        if (!array_key_exists($this->type, self::MODELS)) {
            $this->type = 'accounts';
        }
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function restore(int $id): void
    {
        $modelClass = self::MODELS[$this->type] ?? null;

        if ($modelClass === null) {
            return;
        }

        $record = $modelClass::onlyTrashed()->find($id);

        if ($record === null) {
            return;
        }

        $record->restore();

        $this->dispatch('notify', message: 'Item restored.', variant: 'success');
    }

    public function render(): View
    {
        $modelClass = self::MODELS[$this->type] ?? Account::class;

        return view(
            view: 'livewire.trash.index',
            data: [
                'types' => self::types(),
                'items' => $modelClass::onlyTrashed()
                    ->latest(column: 'deleted_at')
                    ->paginate(perPage: 20),
            ]
        )
            ->title('Trash');
    }

    /**
     * @return array<string, string>
     */
    private static function types(): array
    {
        $types = [];

        foreach (self::MODELS as $key => $modelClass) {
            $types[$key] = Str::plural(value: class_basename(class: $modelClass));
        }

        return $types;
    }
}
