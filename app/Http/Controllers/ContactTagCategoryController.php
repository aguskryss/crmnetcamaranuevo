<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Models\ContactTagCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactTagCategoryController extends Controller
{
    use SupportsDataTables;

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = ContactTagCategory::query()->withCount('tags')->orderBy('sort_order')->orderBy('name');
            $filteredQuery = ContactTagCategory::query()
                ->withCount('tags')
                ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
                ->orderBy('sort_order')
                ->orderBy('name');

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, [
                ['data' => 'name', 'name' => 'name', 'orderable' => true],
                ['data' => 'tags_count', 'name' => 'tags_count', 'orderable' => true],
                ['data' => 'status', 'orderable' => false],
                ['data' => 'actions', 'orderable' => false],
            ]);
        }

        $categories = ContactTagCategory::query()
            ->withCount('tags')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('contact-tag-categories.index', [
            'categories' => $categories,
            'newCategory' => new ContactTagCategory(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        ContactTagCategory::create($this->validatedData($request));

        return redirect()->route('contact-tag-categories.index')->with('success', 'Categoria creada.');
    }

    public function update(Request $request, ContactTagCategory $contactTagCategory)
    {
        $contactTagCategory->update($this->validatedData($request, $contactTagCategory));

        return redirect()->route('contact-tag-categories.index')->with('success', 'Categoria actualizada.');
    }

    public function destroy(ContactTagCategory $contactTagCategory)
    {
        $contactTagCategory->delete();

        return redirect()->route('contact-tag-categories.index')->with('success', 'Categoria eliminada.');
    }

    private function validatedData(Request $request, ?ContactTagCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('contact_tag_categories')->ignore($category)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['sort_order'] = $category?->sort_order ?? ((ContactTagCategory::max('sort_order') ?? 0) + 10);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
