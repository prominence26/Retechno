<?php
namespace App\Http\Requests;

use App\Models\DeviceListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->role === 'seller'; }

    public function rules(): array
    {
        return [
            'manufacturer' => 'required|string|max:100', 'model_identifier' => 'required|string|max:120',
            'sample_hardware' => 'sometimes|boolean',
            'serial' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9_. -]+$/D'],
            'battery_health' => 'required|integer|between:0,100', 'ram' => 'required|integer|between:0,16384',
            'storage' => 'required|integer|between:0,1048576', 'architecture' => 'required|string|max:60',
            'title' => 'required|string|max:150', 'description' => 'required|string|max:5000',
            'condition' => ['required', Rule::in(DeviceListing::CONDITIONS)],
            'price' => 'required|integer|between:1000,10000000000',
            'images' => 'required|array|min:1|max:5', 'images.*' => 'required|image|mimes:jpeg,png,webp|max:6144|dimensions:max_width=4700,max_height=4700',
        ];
    }
}
