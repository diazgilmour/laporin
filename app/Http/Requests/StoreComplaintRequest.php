<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool { return true; }

public function rules(): array
{
    return [
        'client_ref'  => ['nullable', 'uuid', 'max:36'],
        'facility_id' => ['required', 'integer', 'exists:facilities,id'],
        'category'    => ['required', 'string', 'max:50'],
        'title'       => ['required', 'string', 'max:150'],
        'description' => ['required', 'string', 'max:2000'],
        'photo'       => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
    ];
}
}
