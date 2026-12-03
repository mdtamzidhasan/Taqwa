<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UniqueSlugGenerator
{
    /**
     * Slugify $source and, if taken, suffix it with -2, -3, ... until unique
     * within the given model's table (optionally excluding one row's id, for
     * updates that keep an already-unique slug unchanged).
     *
     * @param  class-string<Model>  $model
     */
    public static function generate(string $model, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (
            $model::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
