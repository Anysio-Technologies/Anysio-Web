<?php

namespace App\Http\Requests;

use App\Rules\CustomDomain;
use Illuminate\Foundation\Http\FormRequest;

class StoreSiteDomainRequest extends FormRequest
{
    protected $errorBag = 'domain';

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('site'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['host' => CustomDomain::normalize($this->input('host'))]);
    }

    public function rules(): array
    {
        return ['host' => ['required', 'string', new CustomDomain($this->route('site')?->id)]];
    }

    public function attributes(): array
    {
        return ['host' => 'domain'];
    }
}
