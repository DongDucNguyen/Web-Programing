<?php

namespace App\Http\Requests\Employees;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var User|null $employee */
        $employee = $this->route('employee');

        return [
            'email' => ['sometimes', 'required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($employee?->id)],
            'employee_code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('users', 'employee_code')->ignore($employee?->id)],
            'full_name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:25'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(User::genders())],
            'department' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'employment_type' => ['nullable', Rule::in(User::employmentTypes())],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'role' => ['nullable', Rule::in(User::availableRoles())],
            'status' => ['nullable', Rule::in(User::statuses())],
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->filled('email')) {
            $payload['email'] = Str::lower((string) $this->input('email'));
        }

        if ($this->filled('employee_code')) {
            $payload['employee_code'] = Str::upper(trim((string) $this->input('employee_code')));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }
}

