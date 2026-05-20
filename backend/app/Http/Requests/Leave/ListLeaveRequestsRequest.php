<?php

namespace App\Http\Requests\Leave;

use App\Models\LeaveRequest as LeaveRequestModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ListLeaveRequestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::in(LeaveRequestModel::statuses())],
            'leave_type' => ['nullable', Rule::in(LeaveRequestModel::types())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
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

        if ($this->filled('leave_type')) {
            $payload['leave_type'] = Str::upper(trim((string) $this->input('leave_type')));
        }

        if ($this->filled('q')) {
            $payload['q'] = trim((string) $this->input('q'));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }
}
