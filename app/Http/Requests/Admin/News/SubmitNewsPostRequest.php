<?php

namespace App\Http\Requests\Admin\News;

use Illuminate\Foundation\Http\FormRequest;

class SubmitNewsPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submit', $this->route('newsPost'));
    }

    public function rules(): array
    {
        return [];
    }
}
