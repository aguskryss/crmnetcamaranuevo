<?php

namespace App\Http\Controllers;

use App\Models\ContactCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = ContactCategory::query()
            ->withCount('contacts')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('contact-categories.index', [
            'categories' => $categories,
            'newCategory' => new ContactCategory(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        ContactCategory::create($this->validatedData($request));

        return redirect()->route('contact-categories.index')->with('success', 'Categoria creada.');
    }

    public function update(Request $request, ContactCategory $contactCategory)
    {
        $contactCategory->update($this->validatedData($request, $contactCategory));

        return redirect()->route('contact-categories.index')->with('success', 'Categoria actualizada.');
    }

    public function destroy(ContactCategory $contactCategory)
    {
        $contactCategory->delete();

        return redirect()->route('contact-categories.index')->with('success', 'Categoria eliminada.');
    }

    private function validatedData(Request $request, ?ContactCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('contact_categories')->ignore($category)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $category?->sort_order ?? ((ContactCategory::max('sort_order') ?? 0) + 10);

        return $data;
    }
}
