<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates poem input for the create action.
 *
 * authorize() returns true because authentication is enforced by route
 * middleware and ownership checks by PoemPolicy, not by this request.
 */
class PoemStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            // max bounds the longText column input: title is capped at
            // 255, but body had no upper limit, so a single poem could
            // store megabytes. 100k characters is far beyond any poem.
            'body' => 'required|string|min:10|max:100000',
            // No is_published here on purpose: the create form has no Publish
            // checkbox and new poems always save as drafts — publishing only
            // happens via the edit form (PoemUpdateRequest). Accepting the
            // field here let a crafted request publish on create, and the
            // store flash message ("saved as a draft") would then be wrong.
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Please provide a title for your poem.',
            'title.max' => 'The title must not exceed 255 characters.',
            'body.required' => 'Please write your poem in the body field.',
            'body.min' => 'Your poem must be at least 10 characters long.',
            'body.max' => 'Your poem must not exceed 100,000 characters.',
        ];
    }
}
