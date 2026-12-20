<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => DeviceCategory::withCount('deviceModels')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:60|unique:device_categories,name',
        ]);

        DeviceCategory::create($validated);

        return redirect()->route('admin.categories.index')->with('pesan', 'Category created.');
    }

    public function edit(DeviceCategory $category)
    {
        return view('admin.categories.edit', ['category' => $category]);
    }

    public function update(Request $request, DeviceCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:60|unique:device_categories,name,'.$category->id,
        ]);

        $category->update($validated);

        return redirect()->route('admin.categories.index')->with('pesan', 'Category updated.');
    }

    public function destroy(DeviceCategory $category)
    {
        if ($category->deviceModels()->exists()) {
            return back()->with('status', "{$category->name} still has device models, so it cannot be deleted.");
        }

        $category->delete();

        return back()->with('pesan', "{$category->name} was deleted.");
    }
}
