<?php

namespace App\Http\Requests;

use App\Models\Pharmacy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PharmacyStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name'            => ['required', 'string', Rule::unique("pharmacies", "name")->ignore($this->pharmacy), 'max:191'],
            'description'     => ['nullable', 'string'],
            'lat'             => ['required'],
            'long'            => ['required'],
            'opening_time'    => ['nullable'],
            'closing_time'    => ['nullable'],
            'pharmacyaddress'         => ['required', 'max:200'],
            'current_status'  => ['required', 'numeric'],
            'delivery_status' => ['required', 'numeric'],
            'pickup_status'   => ['required', 'numeric'],
            'image'           => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:5098'],
            'pharmacy_logo'   => ['nullable', 'image', 'mimes:jpeg,png,jpg'],
        ];
    }
    public function messages(): array
    {
        return [
            'image.image'         => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
            'pharmacy_logo.image' => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
            'image.mimes'         => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
            'pharmacy_logo.mimes' => 'Please upload a valid image file (e.g., jpg, png, jpeg)',
        ];
    }
    public function attributes()
    {
        return [
            'name'            => trans('validation.attributes.name'),
            'description'     => trans('validation.attributes.description'),
            'lat'             => trans('validation.attributes.lat'),
            'long'            => trans('validation.attributes.long'),
            'opening_time'    => trans('validation.attributes.opening_time'),
            'closing_time'    => trans('validation.attributes.closing_time'),
            'pharmacyaddress' => trans('validation.attributes.address'),
            'current_status'  => trans('validation.attributes.current_status'),
            'delivery_status' => trans('validation.attributes.delivery_status'),
            'pickup_status'   => trans('validation.attributes.pickup_status'),
            'image'           => trans('validation.attributes.image'),
            'pharmacy_logo'   => trans('validation.attributes.pharmacy_logo'),
        ];
    }
}
