<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Field-by-field checks happen in ContentSchema, against the design's own fields. */
class UpdateSiteContentRequest extends FormRequest
{
    /** Only the owner, and only during the free month or a paid period. */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('site'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'content' => ['nullable', 'array'],
            'present' => ['nullable', 'array'],
            'theme.primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'business name', 'theme.primary' => 'main colour', 'theme.accent' => 'highlight colour'];
    }
}
