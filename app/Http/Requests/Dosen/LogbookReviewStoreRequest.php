<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;

class LogbookReviewStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'logbook_id' => 'required|exists:logbook,id',
            'status' => 'required|in:diterima,revisi',
            'catatan' => 'required_if:status,revisi|nullable|string',
        ];
    }
}
