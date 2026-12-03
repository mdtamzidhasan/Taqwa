<?php

namespace App\Http\Requests\Admin\News;

use Illuminate\Foundation\Http\FormRequest;

class ApproveNewsPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('approve', $this->route('newsPost'));
    }

    public function rules(): array
    {
        return [];
    }
}
