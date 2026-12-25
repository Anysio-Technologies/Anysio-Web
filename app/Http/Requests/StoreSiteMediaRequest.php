<?php

namespace App\Http\Requests;

use App\Services\Sites\MediaUploader;
use Illuminate\Foundation\Http\FormRequest;

class StoreSiteMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('site'));
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'purpose' => ['nullable', 'in:picture,logo'],
        ];
    }

    public function messages(): array
    {
        return ['file.mimes' => 'Use a JPG, PNG or WebP picture.', 'file.max' => 'Use a picture under 10 MB.'];
    }

    /** Longest side the uploaded picture is shrunk to. */
    public function maxEdge(): int
    {
        return $this->input('purpose') === 'logo' ? MediaUploader::LOGO_EDGE : MediaUploader::MAX_EDGE;
    }
}
