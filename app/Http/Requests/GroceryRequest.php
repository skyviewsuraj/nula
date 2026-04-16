<?php

namespace App\Http\Requests;

use App\Models\Grocery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin flow — Grocery banate/update karte waqt use hota hai.
 * User fields + status + owner fields sab yahan validate hote hain.
 */
class GroceryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->grocery) {
            // Edit mode — existing user ka email/username ignore karo unique check mein
            $userId   = $this->grocery->user->id;
            $email    = ['required', 'email', 'string', Rule::unique('users', 'email')->ignore($userId)];
            $username = ['required', 'string', Rule::unique('users', 'username')->ignore($userId)];
            $password = ['nullable'];
        } else {
            // Create mode
            $email    = ['required', 'email', 'string', 'unique:users,email'];
            $username = ['required', 'string', 'unique:users,username'];
            $password = ['required', 'min:6'];
        }

        return [
            // Grocery fields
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
            'status'          => ['required', 'numeric'],
            'image'           => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:5098'],
            'logo'            => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:5098'],

            // Owner/User fields
            'first_name'      => ['required', 'string'],
            'last_name'       => ['required', 'string'],
            'email'           => $email,
            'username'        => request('username') ? $username : ['nullable'],
            'password'        => $password,
            'phone'           => ['required', 'numeric'],
            'address'         => ['required', 'max:200'],
            'userstatus'      => ['required', 'numeric'],
            'deposit_amount'  => ['nullable', 'numeric'],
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
            'status'         => trans('validation.attributes.status'),
            'first_name'     => trans('validation.attributes.first_name'),
            'last_name'      => trans('validation.attributes.last_name'),
            'email'          => trans('validation.attributes.email'),
            'username'       => trans('validation.attributes.username'),
            'phone'          => trans('validation.attributes.phone'),
            'address'        => trans('validation.attributes.address'),
            'image'          => trans('validation.attributes.image'),
            'logo'           => trans('validation.attributes.logo'),
        ];
    }
}