<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddWebsiteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['code' => 'package code', 'name' => 'business name'];
    }
}
