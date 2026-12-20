{{-- Shared by create and edit. On create, $profile is null. --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="device_category_id" class="form-label">Category</label>
        <select id="device_category_id" name="device_category_id" class="form-select @error('device_category_id') is-invalid @enderror">
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('device_category_id', $profile?->deviceModel->device_category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('device_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="brand" class="form-label">Brand</label>
        <input type="text" id="brand" name="brand" class="form-control @error('brand') is-invalid @enderror" value="{{ old('brand', $profile?->deviceModel->brand) }}">
        @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="name" class="form-label">Model name</label>
        <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $profile?->deviceModel->name) }}">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="ram_options" class="form-label">RAM options (GB)</label>
        <input type="text" id="ram_options" name="ram_options" placeholder="8, 16" class="form-control @error('ram_options') is-invalid @enderror" value="{{ old('ram_options', implode(', ', $profile?->ram_options ?? [])) }}">
        @error('ram_options')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="storage_options" class="form-label">Storage options (GB)</label>
        <input type="text" id="storage_options" name="storage_options" placeholder="256, 512" class="form-control @error('storage_options') is-invalid @enderror" value="{{ old('storage_options', implode(', ', $profile?->storage_options ?? [])) }}">
        @error('storage_options')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="architecture" class="form-label">Architecture</label>
        <select id="architecture" name="architecture" class="form-select @error('architecture') is-invalid @enderror">
            @foreach ($architectures as $architecture)
                <option value="{{ $architecture }}" @selected(old('architecture', $profile?->architecture) == $architecture)>{{ $architecture }}</option>
            @endforeach
        </select>
        @error('architecture')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="mass_kg" class="form-label">Mass (kg)</label>
        <input type="number" step="0.001" id="mass_kg" name="mass_kg" class="form-control @error('mass_kg') is-invalid @enderror" value="{{ old('mass_kg', $profile?->mass_kg) }}">
        @error('mass_kg')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="carbon_kg" class="form-label">Footprint of making one (kg CO₂e)</label>
        <input type="number" step="0.01" id="carbon_kg" name="carbon_kg" class="form-control @error('carbon_kg') is-invalid @enderror" value="{{ old('carbon_kg', $profile?->carbon_kg) }}">
        @error('carbon_kg')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
