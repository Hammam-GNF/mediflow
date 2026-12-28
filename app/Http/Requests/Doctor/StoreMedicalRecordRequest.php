<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => [
                'required',
                'string',
            ],

            'height' => [
                'nullable',
                'numeric',
                'gt:0',
            ],

            'weight' => [
                'nullable',
                'numeric',
                'gt:0',
            ],

            'blood_pressure' => [
                'nullable',
                'string',
                'max:50',
            ],

            'heart_rate' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'body_temperature' => [
                'nullable',
                'numeric',
                'gt:0',
            ],

            'respiratory_rate' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'diagnosis' => [
                'required',
                'string',
            ],

            'examination_notes' => [
                'nullable',
                'string',
            ],

            'primary_icd10_id' => [
                'required',
                Rule::exists('icd10_codes', 'id')
                    ->where('is_active', true),
            ],

            'secondary_icd10_ids' => [
                'nullable',
                'array',
            ],

            'secondary_icd10_ids.*' => [
                'distinct',
                Rule::exists('icd10_codes', 'id')
                    ->where('is_active', true),
            ],

            'medications' => [
                'nullable',
                'array',
            ],

            'medications.*.medication_id' => [
                'required',
                'distinct',
                'exists:medications,id,is_active,1',
            ],

            'medications.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'medications.*.dosage' => [
                'required',
                'string',
            ],

            'medications.*.frequency' => [
                'required',
                'string',
            ],

            'medications.*.duration' => [
                'required',
                'string',
            ],

            'medications.*.notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}
