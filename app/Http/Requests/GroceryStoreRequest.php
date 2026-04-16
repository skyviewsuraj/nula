<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Owner flow — Grocery owner khud apni grocery banate/update karte waqt use hota hai.
 * User fields nahi hain — owner khud logged in hai.
 * Status nahi hai — hamesha INACTIVE set hota hai controller mein.
 */
class GroceryStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:191', Rule::unique('groceries', 'name')->ignore($this->grocery)],
            'description'     => ['nullable', 'string'],
            'lat'             => ['required'],
            'long'            => ['required'],
            'opening_time'    => ['nullable'],
            'closing_time'    => ['nullable'],
            'groceryaddress'  => ['required', 'max:200'],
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
            'groceryaddress' => trans('validation.attributes.address'),
            'current_status' => trans('validation.attributes.current_status'),
            'image'          => trans('validation.attributes.image'),
            'logo'           => trans('validation.attributes.logo'),
        ];
    }
}