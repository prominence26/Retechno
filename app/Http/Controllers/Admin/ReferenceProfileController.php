<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\DeviceReferenceProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReferenceProfileController extends Controller
{
    public function index()
    {
        return view('admin.reference-profiles.index', [
            'profiles' => DeviceReferenceProfile::with('deviceModel.category')->latest('id')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.reference-profiles.create', $this->formOptions());
    }

    public function store(Request $request)
    {
        $validated = $this->validateProfile($request);

        $deviceModel = DeviceModel::create($this->modelColumns($validated));
        $deviceModel->referenceProfile()->create($this->profileColumns($validated));

        return redirect()->route('admin.reference-profiles.index')->with('pesan', 'Reference profile created.');
    }

    public function edit(DeviceReferenceProfile $profile)
    {
        return view('admin.reference-profiles.edit', ['profile' => $profile] + $this->formOptions());
    }

    public function update(Request $request, DeviceReferenceProfile $profile)
    {
        $validated = $this->validateProfile($request, $profile->device_model_id);

        $profile->deviceModel->update($this->modelColumns($validated));
        $profile->update($this->profileColumns($validated));

        return redirect()->route('admin.reference-profiles.index')->with('pesan', 'Reference profile updated.');
    }

    public function destroy(DeviceReferenceProfile $profile)
    {
        // withTrashed: a deleted listing keeps its row, so it still needs its device model.
        if ($profile->deviceModel->listings()->withTrashed()->exists()) {
            return back()->with('status', 'This profile is used by listings, so it cannot be deleted.');
        }

        $profile->deviceModel->delete(); // the profile is deleted with it (cascadeOnDelete)

        return back()->with('pesan', 'Reference profile deleted.');
    }

    private function formOptions(): array
    {
        return [
            'categories' => DeviceCategory::orderBy('name')->get(),
            'architectures' => DeviceReferenceProfile::ARCHITECTURES,
        ];
    }

    private function validateProfile(Request $request, ?int $deviceModelId = null): array
    {
        $numberList = ['required', 'string', 'max:200', 'regex:/^\d{1,6}(\s*,\s*\d{1,6})*$/'];

        return $request->validate([
            'device_category_id' => 'required|integer|exists:device_categories,id',
            'brand' => 'required|string|max:60',
            'name' => ['required', 'string', 'max:100',
                Rule::unique('device_models')->where('brand', $request->brand)->ignore($deviceModelId)],
            'ram_options' => $numberList,
            'storage_options' => $numberList,
            'architecture' => ['required', Rule::in(DeviceReferenceProfile::ARCHITECTURES)],
            'mass_kg' => 'required|numeric|gt:0|max:1000',
            'carbon_kg' => 'required|numeric|gt:0|max:10000',
        ], [
            'ram_options.regex' => 'Write whole numbers separated by commas, for example 8, 16.',
            'storage_options.regex' => 'Write whole numbers separated by commas, for example 256, 512.',
            'name.unique' => 'This brand already has a model with that name.',
        ]);
    }

    private function modelColumns(array $validated): array
    {
        return [
            'device_category_id' => $validated['device_category_id'],
            'brand' => $validated['brand'],
            'name' => $validated['name'],
        ];
    }

    private function profileColumns(array $validated): array
    {
        return [
            // "8, 16" in the form becomes [8, 16] in the database
            'ram_options' => array_map('intval', explode(',', $validated['ram_options'])),
            'storage_options' => array_map('intval', explode(',', $validated['storage_options'])),
            'architecture' => $validated['architecture'],
            'mass_kg' => $validated['mass_kg'],
            'carbon_kg' => $validated['carbon_kg'],
        ];
    }
}
