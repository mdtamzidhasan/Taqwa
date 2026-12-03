<?php

namespace App\Http\Requests\Admin\News;

use App\Http\Requests\Admin\News\Concerns\HasNewsPostRules;
use App\Models\NewsPost;
use Illuminate\Foundation\Http\FormRequest;

class StoreNewsPostRequest extends FormRequest
{
    use HasNewsPostRules;

    public function authorize(): bool
    {
        return $this->user()->can('create', NewsPost::class);
    }

    public function rules(): array
    {
        return $this->newsPostRules();
    }
}
