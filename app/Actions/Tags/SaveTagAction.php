<?php

namespace App\Actions\Tags;

use App\Domain\Data\TagData;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;

final readonly class SaveTagAction
{
    public function execute(TagData $data, Tag|null $tag = null): Tag
    {
        return DB::transaction(function () use ($data, $tag): Tag {

            $attributes = [
                'name'  => $data->name,
                'color' => $data->color ?? Tag::DEFAULT_COLOR,
            ];

            if ($tag === null) {
                return Tag::query()->create($attributes);
            }

            $tag->update($attributes);

            return $tag->refresh();
        });
    }
}
