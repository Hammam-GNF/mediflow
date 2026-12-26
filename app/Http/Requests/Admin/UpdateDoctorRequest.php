<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $doctor = $this->route('doctor');

        return [
            'polyclinic_id' => [
                'required',
                'integer',
                Rule::exists('polyclinics', 'id')
                    ->whereNull('deleted_at')
                    ->where(function ($query) use ($doctor) {
                        $query->where('is_active', true)
                            ->orWhere('id', $doctor->polyclinic_id);
                    }),
            ],

            'nik' => [
                'bail',
                'nullable',
                'string',
                'digits:16',
                Rule::unique('doctors', 'nik')
                    ->ignore($doctor->id),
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
