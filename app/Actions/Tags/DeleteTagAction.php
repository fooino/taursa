<?php

namespace App\Actions\Tags;

use App\Models\Tag;

final readonly class DeleteTagAction
{
    public function execute(Tag|int $tag): void
    {
        $tag = $tag instanceof Tag ? $tag : Tag::query()->findOrFail($tag);

        $tag->delete();
    }
}
