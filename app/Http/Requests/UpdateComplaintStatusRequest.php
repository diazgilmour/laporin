<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateComplaintStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(['Menunggu', 'Diproses', 'Selesai', 'Ditolak'])],
            'notes'  => ['nullable', 'string', 'max:1000'],
        ];
    }
}