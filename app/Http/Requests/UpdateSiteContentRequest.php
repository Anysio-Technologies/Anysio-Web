<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** The editor's draft: the website name plus its document. Builder\PageSchema checks the document in depth. */
class UpdateSiteContentRequest extends FormRequest
{
    /** The owner during the free month or a paid period, or a system admin (SitePolicy). */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('site'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'page' => ['required', 'array'],
            'page.sections' => ['present', 'array'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'business name'];
    }

    public function page(): array
    {
        return (array) $this->input('page', []);
    }
}
