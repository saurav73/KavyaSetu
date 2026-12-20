<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates poem input for the update action.
 *
 * authorize() returns true because authentication is enforced by route
 * middleware and ownership checks by PoemPolicy, not by this request.
 */
class PoemUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An unchecked checkbox sends no field at all, so without this the
     * validated input would omit is_published and update() would leave a
     * published poem published — unpublishing via the edit form could
     * never work. Normalise the absent field to false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
        ]);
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
            // prepareForValidation() always merges a boolean for this field
            // (false when the checkbox is unchecked), so it is never absent
            // or null here — plain `boolean` is the whole rule.
            'is_published' => 'boolean',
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
