<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // any logged-in user may upload; the route requires auth
    }

    public function rules(): array
    {
        $allowed = implode(',', Document::ALLOWED_EXTENSIONS);

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'file' => [
                'required',
                'file',
                'max:'.Document::MAX_KB,     // kilobytes: 10 MB
                'mimes:'.$allowed,          // checks the real file content
                'extensions:'.$allowed,     // and the file name, so shell.php is rejected
            ],
        ];
    }

    /**
     * Catch renamed files: a script renamed to report.pdf is detected as text, not as a PDF.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $file = $this->file('file');
                if (! $file || ! $file->isValid() || $validator->errors()->has('file')) {
                    return;
                }

                $extension = strtolower($file->getClientOriginalExtension());
                if ($extension !== 'txt' && str_starts_with((string) $file->getMimeType(), 'text/')) {
                    $validator->errors()->add('file', 'The file content does not match its .'.$extension.' extension.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'The file may not be larger than 10 MB.',
            'file.mimes' => 'Only PDF, Word, Excel, PowerPoint, text, PNG and JPG files are allowed.',
            'file.extensions' => 'Only PDF, Word, Excel, PowerPoint, text, PNG and JPG files are allowed.',
            'file.uploaded' => 'The upload failed. The file may be larger than the server allows.',
        ];
    }
}
