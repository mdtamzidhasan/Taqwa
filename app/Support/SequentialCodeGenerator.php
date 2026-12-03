<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SequentialCodeGenerator
{
    /**
     * Generate a unique, year-scoped sequential code such as PREFIX-2026-000001.
     *
     * @param  class-string<Model>  $model
     * @param  callable(Builder): Builder  $scopeToYear  Constrains the query to rows created in the target year.
     */
    public static function generate(string $model, string $prefix, string $column, callable $scopeToYear): string
    {
        $year = now()->year;
        $sequence = $scopeToYear($model::query())->count() + 1;

        do {
            $code = sprintf('%s-%d-%06d', $prefix, $year, $sequence);
            $taken = $model::withoutGlobalScopes()->where($column, $code)->exists();
            $sequence++;
        } while ($taken);

        return $code;
    }
}
