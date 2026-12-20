{{-- Shared by create and edit. On create, $listing is an empty model. --}}
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="device_model_id" class="form-label">Device model</label>
        <select id="device_model_id" name="device_model_id" class="form-select @error('device_model_id') is-invalid @enderror">
            <option value="">Choose a model</option>
            @foreach ($deviceModels as $deviceModel)
                <option value="{{ $deviceModel->id }}" @selected(old('device_model_id', $listing->device_model_id) == $deviceModel->id)>{{ $deviceModel->brand }} {{ $deviceModel->name }} ({{ $deviceModel->category->name }})</option>
            @endforeach
        </select>
        @error('device_model_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="title" class="form-label">Title</label>
        <input type="text" id="title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $listing->title) }}">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="ram" class="form-label">RAM (GB)</label>
        <input type="number" id="ram" name="ram" min="0" class="form-control @error('ram') is-invalid @enderror" value="{{ old('ram', $listing->ram) }}">
        @error('ram')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="storage" class="form-label">Storage (GB)</label>
        <input type="number" id="storage" name="storage" min="0" class="form-control @error('storage') is-invalid @enderror" value="{{ old('storage', $listing->storage) }}">
        @error('storage')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="architecture" class="form-label">Architecture</label>
        <select id="architecture" name="architecture" class="form-select @error('architecture') is-invalid @enderror">
            @foreach ($architectures as $architecture)
                <option value="{{ $architecture }}" @selected(old('architecture', $listing->architecture) == $architecture)>{{ $architecture }}</option>
            @endforeach
        </select>
        @error('architecture')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="battery_health" class="form-label">Battery health (%)</label>
        <input type="number" id="battery_health" name="battery_health" min="0" max="100" class="form-control @error('battery_health') is-invalid @enderror" value="{{ old('battery_health', $listing->battery_health) }}">
        @error('battery_health')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 form-text mt-1">For a part without memory or a battery, use 0 GB, architecture "None" and 100%.</div>
    <div class="col-md-6">
        <label for="condition" class="form-label">Condition</label>
        <select id="condition" name="condition" class="form-select @error('condition') is-invalid @enderror">
            @foreach ($conditions as $value => $label)
                <option value="{{ $value }}" @selected(old('condition', $listing->condition) == $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('condition')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="price" class="form-label">Price (Rp)</label>
        <input type="number" id="price" name="price" min="1000" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $listing->price) }}">
        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $listing->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="images" class="form-label">Photos {{ $listing->exists ? '(optional, replaces the current photos)' : '' }}</label>
        <input type="file" id="images" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control {{ $errors->has('images') || $errors->has('images.*') ? 'is-invalid' : '' }}">
        <div class="invalid-feedback">{{ $errors->first('images') ?: $errors->first('images.*') }}</div>
        <div class="form-text">Up to 5 JPG, PNG or WebP photos, at most 1.5 MB each.{{ $errors->any() ? ' Choose your photos again, the browser clears them after an error.' : '' }}</div>
    </div>
</div>
