<?php

namespace App\Http\Requests;

use App\FigureReasoning\QuestionGenerator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GradeFigureReasoningRequest extends FormRequest
{
    /**
     * Tests are public; anyone may submit answers.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'answers' => ['sometimes', 'array'],
            'answers.*' => ['string', Rule::in(QuestionGenerator::OPTION_KEYS)],
        ];
    }
}
