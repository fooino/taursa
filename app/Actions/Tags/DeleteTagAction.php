<?php

namespace App\Actions\Tags;

use App\Models\Tag;
use Illuminate\Support\Facades\DB;

final readonly class DeleteTagAction
{
    public function execute(Tag|int $tag): void
    {
        DB::transaction(function () use ($tag): void {

            $tag = $tag instanceof Tag ? $tag : Tag::query()->findOrFail($tag);

            $tag->delete();
        });
    }
}
