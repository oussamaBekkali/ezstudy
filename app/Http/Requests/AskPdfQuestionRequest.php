<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AskPdfQuestionRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:3', 'max:2000'],
            'answer_language' => ['required', 'string', Rule::in(['source', 'en', 'fr', 'ar'])],
            'pages' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'question.required' => 'Please enter a question to ask about the PDF.',
            'question.min' => 'Your question must be at least 3 characters.',
            'question.max' => 'Your question cannot exceed 2000 characters.',
            'answer_language.in' => 'Selected answer language is invalid.',
        ];
    }
}
