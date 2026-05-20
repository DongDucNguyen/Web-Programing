<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class ImportAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.employee_id' => ['nullable', 'integer'],
            'rows.*.employee_code' => ['nullable', 'string', 'max:50'],
            'rows.*.work_date' => ['required', 'date'],
            'rows.*.check_in_at' => ['nullable', 'date'],
            'rows.*.check_out_at' => ['nullable', 'date'],
            'rows.*.shift_name' => ['nullable', 'string', 'max:120'],
            'rows.*.note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rows.required' => 'At least one attendance row is required.',
            'rows.*.work_date.required' => 'Each row must include a work_date.',
        ];
    }
}
