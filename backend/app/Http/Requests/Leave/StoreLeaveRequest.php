<?php

namespace App\Http\Requests\Leave;

use App\Models\LeaveRequest as LeaveRequestModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'integer', 'exists:users,id'],
            'leave_type' => ['required', Rule::in(LeaveRequestModel::types())],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->filled('leave_type')) {
            $payload['leave_type'] = Str::upper(trim((string) $this->input('leave_type')));
        }

        if ($this->filled('reason')) {
            $payload['reason'] = trim((string) $this->input('reason'));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }
}
