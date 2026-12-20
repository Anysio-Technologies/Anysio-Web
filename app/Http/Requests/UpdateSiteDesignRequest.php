<?php

namespace App\Http\Requests;

use App\Services\Sites\TemplateCatalog;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteDesignRequest extends FormRequest
{
    /** Only the owner, and only during the free month or a paid period. */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('site'));
    }

    public function rules(): array
    {
        return ['template' => ['required', 'string', function ($attribute, $value, $fail) {
            if (! app(TemplateCatalog::class)->exists($value)) {
                $fail('Pick one of the designs.');
            }
        }]];
    }
}
