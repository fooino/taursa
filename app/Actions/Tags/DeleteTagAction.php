<?php

namespace App\Actions\Tags;

use App\Models\Tag;
use Illuminate\Support\Facades\DB;

final readonly class DeleteTagAction
{
    public function execute(Tag|int $tag): void
    {
        $tag = $tag instanceof Tag ? $tag : Tag::query()->findOrFail($tag);

        DB::transaction(function () use ($tag): void {
            $tag->delete();
        });
    }
}
