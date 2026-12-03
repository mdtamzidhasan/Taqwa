<?php

namespace App\Http\Requests\Admin\News;

use App\Http\Requests\Admin\News\Concerns\HasNewsPostRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNewsPostRequest extends FormRequest
{
    use HasNewsPostRules;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('newsPost'));
    }

    public function rules(): array
    {
        return $this->newsPostRules();
    }
}
