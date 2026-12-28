<?php

namespace App\Http\Requests\Programs;

use App\Enums\ContentStatus;
use App\Support\YouTubeVideo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        $program = $this->route('program');
        if (! $this->user()?->can($program ? 'program.update' : 'program.create')) {
            return false;
        }

        // Editing live content or publishing it requires publishing permission.
        return ! ($this->input('status') === 'published' || $program?->status === ContentStatus::Published)
            || $this->user()->can('program.publish');
    }

    public function rules(): array
    {
        return [
            'program_category_id' => ['required', 'integer', 'exists:program_categories,id'],
            'title_en' => ['required', 'string', 'max:200'],
            'title_bn' => ['required', 'string', 'max:200'],
            'body_en' => ['required', 'string', 'max:100000'],
            'body_bn' => ['required', 'string', 'max:100000'],
            'youtube_url' => ['nullable', 'string', 'max:500'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $url = $this->input('youtube_url');
            if (filled($url) && (! is_string($url) || ! YouTubeVideo::id($url))) {
                $validator->errors()->add('youtube_url', __('programs.invalid_video'));
            }
        });
    }
}
