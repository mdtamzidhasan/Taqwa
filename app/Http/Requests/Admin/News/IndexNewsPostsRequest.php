<?php

namespace App\Http\Requests\Admin\News;

use App\Enums\ContentStatus;
use App\Models\NewsPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class IndexNewsPostsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', NewsPost::class);
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', new Enum(ContentStatus::class)],
            'author' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
