<?php

namespace App\Models;

use App\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramCategory extends Model
{
    use HasFactory, HasLocalizedFields;

    protected $fillable = [
        'name_bn',
        'name_en',
        'slug',
        'sort_order',
    ];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
