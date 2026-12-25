<?php

namespace App\Http\Requests;

use App\Rules\Subdomain;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteAddressRequest extends FormRequest
{
    protected $errorBag = 'address';

    protected function prepareForValidation(): void
    {
        $this->merge(['subdomain' => strtolower(trim((string) $this->input('subdomain')))]);
    }

    /** The owner during the free month or a paid period, or a system admin (SitePolicy). */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('site'));
    }

    public function rules(): array
    {
        return ['subdomain' => ['required', 'string', new Subdomain($this->route('site')?->id)]];
    }

    public function attributes(): array
    {
        return ['subdomain' => 'website address'];
    }
}
