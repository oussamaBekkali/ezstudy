<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreResourceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('type') || $this->input('type') === 'file') {
            if ($this->hasFile('file')) {
                $extension = strtolower((string) $this->file('file')->getClientOriginalExtension());
                if (in_array($extension, ['pdf', 'txt'], true)) {
                    $this->merge(['type' => $extension]);
                }
            } elseif ($this->filled('content')) {
                $this->merge(['type' => 'text']);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'in:text,pdf,txt'],
            'content' => [
                Rule::requiredIf(fn () => $this->input('type') === 'text'),
                'nullable',
                'string',
                'max:60000',
            ],
            'file' => [
                Rule::requiredIf(fn () => in_array($this->input('type'), ['pdf', 'txt'], true)),
                'nullable',
                'file',
                'max:10240',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $type = $this->input('type');
                    $extension = strtolower((string) $value->getClientOriginalExtension());
                    $mime = (string) $value->getMimeType();

                    if ($type === 'pdf') {
                        if ($extension !== 'pdf' || ! in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
                            $fail('The uploaded file must be a valid PDF document.');

                            return;
                        }

                        // Inspect actual file content for PDF magic header
                        $realPath = $value->getRealPath();
                        if ($realPath && file_exists($realPath) && filesize($realPath) > 0) {
                            $handle = fopen($realPath, 'rb');
                            $header = $handle ? fread($handle, 5) : '';
                            if ($handle) {
                                fclose($handle);
                            }

                            if ($header !== '%PDF-') {
                                $fail('The uploaded file does not contain valid PDF content.');

                                return;
                            }
                        }
                    } elseif ($type === 'txt') {
                        if ($extension !== 'txt' || ! str_starts_with($mime, 'text/')) {
                            $fail('The uploaded file must be a valid plain text (.txt) file.');

                            return;
                        }

                        // Inspect actual file content: reject binary files with null bytes or invalid encoding
                        $realPath = $value->getRealPath();
                        if ($realPath && file_exists($realPath) && filesize($realPath) > 0) {
                            $content = file_get_contents($realPath);
                            if ($content !== false && (str_contains($content, "\0") || ! mb_check_encoding($content, 'UTF-8'))) {
                                $fail('The uploaded file must contain valid plain text without binary data.');

                                return;
                            }
                        }
                    } elseif ($type === 'text') {
                        $fail('Files cannot be uploaded for text note resources.');
                    }
                },
            ],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'The title field is required.',
            'title.max' => 'The title may not be greater than 120 characters.',
            'type.required' => 'The resource type is required.',
            'type.in' => 'The selected resource type is invalid.',
            'content.required' => 'Please enter the content for your text note.',
            'content.max' => 'The content may not be greater than 60,000 characters.',
            'file.required' => 'Please select a file to upload.',
            'file.max' => 'The file size must not exceed 10 MB.',
        ];
    }
}
