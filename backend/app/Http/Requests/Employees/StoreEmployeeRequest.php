<?php

namespace App\Http\Requests\Employees;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'employee_code' => ['required', 'string', 'max:50', 'unique:users,employee_code'],
            'full_name' => ['required', 'string', 'max:150'],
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

