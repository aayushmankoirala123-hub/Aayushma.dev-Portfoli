<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckLabPrintRequest extends FormRequest
{
    protected $redirectRoute = 'lab-prints.desk';

    /** Accept codes typed with or without spaces and hyphens. */
    protected function prepareForValidation(): void
    {
        if (! $this->has('name') && $this->has('ticket_name')) {
            $this->merge(['name' => $this->input('ticket_name')]);
        }

        if (is_string($this->code)) {
            $this->merge(['code' => strtoupper(str_replace(['-', ' '], '', $this->code))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[A-F0-9]{12}$/'],
            'name' => ['required', 'string', 'max:40'],
            'price' => [$this->routeIs('lab-prints.redeem') ? 'required' : 'nullable', 'integer', 'between:1,100000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.regex' => 'Enter the 12 characters on the ticket.',
            'name.required' => 'Enter the name shown on the ticket.',
            'price.integer' => 'Enter the total price in whole rupees.',
        ];
    }
}
