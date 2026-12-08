<?php

namespace App\Http\Requests;

use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnnouncementRequest extends FormRequest
{
    /**
     * The AnnouncementPolicy does the real permission check in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'category' => ['nullable', Rule::in(array_keys(Announcement::CATEGORIES))],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'expires_at.after' => 'The expiry date must be in the future.',
        ];
    }

    /**
     * An empty category means "general".
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if ($key === null) {
            $data['category'] = ($data['category'] ?? null) ?: 'general';
        }

        return $data;
    }
}
