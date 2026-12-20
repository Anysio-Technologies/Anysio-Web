<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPaymentRequest extends FormRequest
{
    protected $errorBag = 'payment';

    public function rules(): array
    {
        return [
            // Same limits as Hub's receipt API.
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['receipt' => 'receipt', 'reference' => 'transfer reference'];
    }
}
