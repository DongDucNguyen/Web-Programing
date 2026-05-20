<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class ResolveTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'resolution' => ['required', 'string', 'min:5', 'max:5000'],
            'adjustments' => ['nullable', 'array'],
            'adjustments.*.entity_type' => ['required_with:adjustments', 'string', 'max:50'],
            'adjustments.*.entity_id' => ['required_with:adjustments', 'integer'],
            'adjustments.*.changes' => ['required_with:adjustments', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'resolution.required' => 'A resolution description is required when resolving a ticket.',
            'resolution.min' => 'The resolution must be at least 5 characters.',
        ];
    }
}
