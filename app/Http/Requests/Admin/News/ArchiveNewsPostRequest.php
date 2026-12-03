<?php

namespace App\Http\Requests\Admin\News;

use Illuminate\Foundation\Http\FormRequest;

class ArchiveNewsPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('archive', $this->route('newsPost'));
    }

    public function rules(): array
    {
        return [];
    }
}
