<?php

namespace App\Http\Requests;

use App\Services\Sites\TemplateCatalog;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteDesignRequest extends FormRequest
{
    /** The owner during the free month or a paid period, or a system admin (SitePolicy). */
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
