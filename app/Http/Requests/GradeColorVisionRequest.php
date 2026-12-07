<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GradeColorVisionRequest extends FormRequest
{
    /**
     * Tests are public; anyone may submit answers.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An empty answer means the visitor saw no number on that plate.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'answers' => ['sometimes', 'array'],
            'answers.*' => ['nullable', 'string', 'regex:/^\d{1,2}$/'],
        ];
    }
}
