<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Owner flow — Florist owner khud apna florist banate/update karte waqt use hota hai.
 */
class FloristStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:191', Rule::unique('florists', 'name')->ignore($this->florist)],
            'description'     => ['nullable', 'string'],
            'lat'             => ['required'],
            'long'            => ['required'],
            'opening_time'    => ['nullable'],
            'closing_time'    => ['nullable'],
            'floristaddress'  => ['required', 'max:200'],
            'current_status'  => ['required', 'numeric'],
            'delivery_status' => ['required', 'numeric'],
            'pickup_status'   => ['required', 'numeric'],
            'image'           => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:5098'],
            'logo'            => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:5098'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.image' => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
            'image.mimes' => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
            'logo.image'  => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
            'logo.mimes'  => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'           => trans('validation.attributes.name'),
            'description'    => trans('validation.attributes.description'),
            'lat'            => trans('validation.attributes.lat'),
            'long'           => trans('validation.attributes.long'),
            'opening_time'   => trans('validation.attributes.opening_time'),
            'closing_time'   => trans('validation.attributes.closing_time'),
            'floristaddress' => trans('validation.attributes.address'),
            'current_status' => trans('validation.attributes.current_status'),
            'image'          => trans('validation.attributes.image'),
            'logo'           => trans('validation.attributes.logo'),
        ];
    }
}