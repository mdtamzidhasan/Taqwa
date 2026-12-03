<?php

namespace App\Http\Requests\Admin\News;

use Illuminate\Foundation\Http\FormRequest;

class PublishNewsPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('publish', $this->route('newsPost'));
    }

    public function rules(): array
    {
        return [];
    }
}
