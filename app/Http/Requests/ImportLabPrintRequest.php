<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportLabPrintRequest extends FormRequest
{
    protected $redirectRoute = 'lab-prints.desk';

    protected $errorBag = 'import';

    /** Keep errors beside the form that the owner actually submitted. */
    protected function prepareForValidation(): void
    {
        if ($this->input('source') === 'in-person') {
            $this->errorBag = 'walkIn';
        }
    }

    /**
     * Only a copied ticket can supply an expiry. The desk always controls pricing and payment.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        if ($this->input('source') === 'in-person') {
            $data = $this->only(['name', 'report', 'copies']);
            $data['code'] = $this->input('walk_in_code');
        } else {
            $data = $this->parseMessage($this->input('message'));
        }

        $code = $data['code'] ?? '';
        $data['code'] = is_string($code) ? strtoupper(str_replace(['-', ' '], '', $code)) : '';

        return $data;
    }

    /** @return array<string, mixed> */
    private function parseMessage(mixed $message): array
    {
        $data = ['message' => $message];
        if (! is_string($message) || strlen($message) > 2000) {
            return $data;
        }

        $lines = preg_split('/\R+/u', trim($message));
        $fields = ['ticket' => 'code', 'name' => 'name', 'report' => 'report', 'copies' => 'copies'];

        if (isset($lines[4]) && str_starts_with($lines[4], 'Expires:')) {
            $data['expires_at'] = trim(substr($lines[4], strlen('Expires:')));
            unset($lines[4]);
        }

        if (! $lines || count($lines) !== count($fields)) {
            return $data;
        }

        foreach ($lines as $line) {
            [$label, $value] = array_pad(explode(':', $line, 2), 2, '');
            $key = $fields[strtolower(trim($label))] ?? null;
            if ($key) {
                $data[$key] = trim($value);
            }
        }

        return $data;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [
            'code' => ['required', 'regex:/^[A-F0-9]{12}$/D'],
            'name' => ['required', 'string', 'max:40'],
            'report' => ['required', 'string', 'max:100'],
            'copies' => ['required', 'integer', 'min:1', 'max:'.config('lab_prints.max_copies')],
        ];

        if ($this->input('source') !== 'in-person') {
            $rules['message'] = ['required', 'string', 'max:500'];
            $rules['expires_at'] = [
                'sometimes', 'bail', 'required', 'date_format:Y-m-d\TH:i:s.000\Z', 'after:now',
                'before_or_equal:'.now()->addDays(config('lab_prints.valid_days'))->toIso8601String(),
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $messages = ['code.regex' => 'Check the 12 characters on the ticket.'];

        if ($this->input('source') !== 'in-person') {
            $messages['required'] = 'Paste the ticket code, name, report and copies from the original message.';
            $messages['expires_at.required'] = 'Paste the full expiry from the ticket.';
            $messages['expires_at.date_format'] = 'Paste the full expiry from the ticket.';
            $messages['expires_at.after'] = 'This ticket has expired.';
            $messages['expires_at.before_or_equal'] = 'The expiry is beyond the pickup window.';
        }

        return $messages;
    }
}
