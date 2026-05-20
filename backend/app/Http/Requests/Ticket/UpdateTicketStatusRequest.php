<?php

namespace App\Http\Requests\Ticket;

use App\Services\TicketService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(TicketService::ticketStatuses())],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('status')) {
            $this->merge([
                'status' => Str::upper(trim((string) $this->input('status'))),
            ]);
        }
    }
}
