<?php

namespace App\Http\Requests\Payroll;

use App\Models\PayrollRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ListPayrollPeriodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(PayrollRecord::periodStatuses())],
            'q' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->filled('status')) {
            $payload['status'] = Str::upper(trim((string) $this->input('status')));
        }

        if ($this->filled('q')) {
            $payload['q'] = trim((string) $this->input('q'));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }
}
