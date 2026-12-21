<?php

namespace App\Http\Requests;

use App\Services\VideoService;
use App\Support\ServerUploadLimit;
use App\Support\UploadCountGuard;
use Illuminate\Foundation\Http\FormRequest;

class StoreImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        ServerUploadLimit::rejectOversizedFiles($this, ['video', 'image', 'additional_images']);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'alt_text' => ['nullable', 'string', 'max:125'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'is_published' => ['sometimes', 'boolean'],
            'is_private' => ['sometimes', 'boolean'],
            'publish_action' => ['sometimes', 'in:draft,publish'],
            'is_nsfw' => ['sometimes', 'boolean'],
            'content_warning' => ['nullable', 'string', 'max:100'],
            'artist_name' => ['nullable', 'string', 'max:100'],
            'parody' => ['nullable', 'string', 'max:100'],
            'image' => ['required_without:video', 'prohibits:video', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:10240'],
            // A video post is one video and nothing else.
            'video' => ['nullable', 'file', 'mimes:'.implode(',', VideoService::MIMES), 'max:'.VideoService::MAX_KILOBYTES, 'prohibits:additional_images'],
            'additional_images' => ['nullable', 'array', 'max:99'],
            'additional_images.*' => ['image', 'mimes:jpeg,jpg,png,gif,webp', 'max:10240'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['required', 'string', 'max:50', 'regex:/^[\pL\pN\s\-]+$/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required_without' => 'Please select an image or a video to upload.',
            'image.prohibits' => 'A post is either images or one video, not both.',
            'video.mimes' => 'Allowed video formats: MP4, MOV, WebM, MKV, M4V.',
            'video.max' => 'Videos may not be larger than 100 MB.',
            'video.prohibits' => 'A video post can\'t have extra images.',
            'image.image' => 'The file must be a valid image.',
            'image.mimes' => 'Allowed formats: JPEG, PNG, GIF, WebP.',
            'image.max' => 'Images may not be larger than 10 MB.',
            'additional_images.max' => 'You may upload up to 100 images total (1 cover + 99 more).',
            'additional_images.*.image' => 'Each file must be a valid image.',
            'additional_images.*.mimes' => 'Allowed formats: JPEG, PNG, GIF, WebP.',
            'additional_images.*.max' => 'Images may not be larger than 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                UploadCountGuard::check($this, $validator);
            },
        ];
    }
}
