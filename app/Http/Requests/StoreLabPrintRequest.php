<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabPrintRequest extends FormRequest
{
    protected $redirectRoute = 'lab-prints.create';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40'],
            'report' => ['required', 'string', 'max:100'],
            'copies' => ['required', 'integer', 'min:1', 'max:'.config('lab_prints.max_copies')],
            'request_id' => ['required', 'uuid'],
        ];
    }
}
