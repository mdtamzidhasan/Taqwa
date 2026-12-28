<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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
        $name = (new $model)->getTable().':'.$column.':'.$prefix.':'.$year;

        return DB::transaction(function () use ($name, $model, $prefix, $column, $scopeToYear, $year) {
            DB::table('code_sequences')->upsert([[
                'name' => $name,
                'value' => 0,
            ]], ['name'], ['name']);
            $sequence = DB::table('code_sequences')->where('name', $name)->lockForUpdate()->first()->value;
            if ((int) $sequence === 0) {
                $sequence = $scopeToYear($model::withoutGlobalScopes())->count();
            }
            do {
                $code = sprintf('%s-%d-%06d', $prefix, $year, ++$sequence);
            } while ($model::withoutGlobalScopes()->where($column, $code)->exists());
            DB::table('code_sequences')->where('name', $name)->update(['value' => $sequence]);

            return $code;
        }, 5);
    }
}
