<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('products.view');

        return view('catalog.categories', ['categories' => Category::orderBy('name')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('products.create');

        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'parent_id' => ['nullable', 'integer']]);
        $businessId = auth()->user()->business_id;

        if (! empty($data['parent_id'])) {
            Category::withoutGlobalScope('business')->where('business_id', $businessId)->findOrFail($data['parent_id']);
        }

        Category::create($data + ['slug' => Str::slug($data['name']), 'business_id' => $businessId]);

        return back()->with('status', 'category-saved');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('products.update');

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $category->update($data + ['slug' => Str::slug($data['name'])]);

        return back()->with('status', 'category-saved');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('products.delete');
        $category->delete();

        return back()->with('status', 'category-deleted');
    }
}
