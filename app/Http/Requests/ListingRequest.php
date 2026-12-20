<?php

namespace App\Http\Requests;

use App\Models\DeviceListing;
use App\Models\DeviceReferenceProfile;
use App\Services\HardwareValidationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        // Creating: the seller middleware already checked the role. Editing: only the owner may.
        return $listing === null || $this->user()->can('update', $listing);
    }

    public function rules(): array
    {
        return [
            'device_model_id' => 'required|integer|exists:device_reference_profiles,device_model_id',
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:5000',
            'condition' => ['required', Rule::in(array_keys(DeviceListing::CONDITIONS))],
            'price' => 'required|integer|between:1000,10000000000',
            'ram' => 'required|integer|min:0',
            'storage' => 'required|integer|min:0',
            'architecture' => ['required', Rule::in(DeviceReferenceProfile::ARCHITECTURES)],
            'battery_health' => 'required|integer|between:0,100',
            // Photos are required for a new listing and optional when editing.
            'images' => [$this->isMethod('post') ? 'required' : 'nullable', 'array', 'max:5'],
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:1500',
        ];
    }

    public function attributes(): array
    {
        return ['device_model_id' => 'device model', 'images' => 'photos', 'images.*' => 'photo'];
    }

    // Runs after the rules above: the Validation Engine compares the specs with the reference profile.
    public function after(HardwareValidationService $engine): array
    {
        return [
            function (Validator $validator) use ($engine) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $profile = DeviceReferenceProfile::where('device_model_id', $this->device_model_id)->first();

                foreach ($engine->check($this->all(), $profile) as $field => $message) {
                    $validator->errors()->add($field, $message);
                }
            },
        ];
    }
}
