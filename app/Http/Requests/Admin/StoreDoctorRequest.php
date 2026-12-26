<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at'),
                Rule::unique('doctors', 'user_id'),
                function ($attribute, $value, $fail) {
                    $user = User::role('doctor')->find($value);

                    if (! $user) {
                        $fail('The selected account must have the doctor role.');
                    }
                },
            ],

            'polyclinic_id' => [
                'required',
                'integer',
                Rule::exists('polyclinics', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'nik' => [
                'bail',
                'nullable',
                'string',
                'digits:16',
                Rule::unique('doctors', 'nik'),
            ],

            'sip_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'phone' => [
                'bail',
                'nullable',
                'string',
                'regex:/^\+?[0-9]{8,15}$/',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.unique' => 'This NIK is already assigned to another doctor.',
            'phone.regex' => 'Phone must contain 8 to 15 digits and may start with a + sign.',
        ];
    }
}
