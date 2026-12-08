<?php

namespace App\Http\Requests;

use App\Http\Controllers\KraepelinTestController;
use App\Support\TestCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GradeKraepelinRequest extends FormRequest
{
    /**
     * Tests are public; anyone may submit answers.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Each answer is the string of digits typed in one column, at most one per pair.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pairsPerColumn = TestCatalog::find(KraepelinTestController::SLUG)['digits_per_column'] - 1;

        return [
            'token' => ['required', 'string'],
            'answers' => ['sometimes', 'array'],
            'answers.*' => ['nullable', 'string', 'regex:/^\d*$/', "max:{$pairsPerColumn}"],
        ];
    }
}
