<?php

namespace App\Http\Requests;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'author_name' => ['nullable', 'string', 'max:50'],
            'body' => ['required', 'string', 'max:'.Comment::BODY_MAX_LENGTH],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Please write a comment.',
            'body.max' => 'Comments may not be longer than '.Comment::BODY_MAX_LENGTH.' characters.',
        ];
    }
}