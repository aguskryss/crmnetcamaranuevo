<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Models\ContactTag;
use App\Models\ContactTagCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactTagController extends Controller
{
    use SupportsDataTables;

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = ContactTag::query()->with('category')->withCount('contacts')->orderBy('name');
            $filteredQuery = $this->filteredQuery($request);

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, [
                ['data' => 'name', 'name' => 'name', 'orderable' => true],
                ['data' => 'category.name', 'name' => 'category.name', 'orderable' => true],
                ['data' => 'last_used_at', 'name' => 'last_used_at', 'orderable' => true],
                ['data' => 'contacts_count', 'name' => 'contacts_count', 'orderable' => true],
                ['data' => 'status', 'orderable' => false],
                ['data' => 'actions', 'orderable' => false],
            ]);
        }

        $tags = $this->filteredQuery($request)->get();

        $categories = ContactTagCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('contact-tags.index', [
            'tags' => $tags,
            'categories' => $categories,
            'orders' => $this->orders(),
            'newTag' => new ContactTag(['color' => '#0f766e', 'is_active' => true]),
        ]);
    }

    public function export(Request $request)
    {
        $fileName = 'etiquetas-'.now()->format('Y-m-d-His').'.csv';
        $tags = $this->filteredQuery($request)->get();

        return response()->streamDownload(function () use ($tags) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Etiqueta', 'Categoria', 'Ultima fecha de uso', 'Contactos', 'Activa'], ';');

            foreach ($tags as $tag) {
                fputcsv($handle, [
                    $tag->name,
                    $tag->category?->name ?: 'Sin categoria',
                    $tag->last_used_at?->format('d/m/Y') ?: '',
                    $tag->contacts_count,
                    $tag->is_active ? 'Si' : 'No',
                ], ';');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function store(Request $request)
    {
        ContactTag::create($this->validatedData($request));

        return redirect()->route('contact-tags.index')->with('success', 'Etiqueta creada.');
    }

    public function update(Request $request, ContactTag $contactTag)
    {
        $contactTag->update($this->validatedData($request, $contactTag));

        return redirect()->route('contact-tags.index')->with('success', 'Etiqueta actualizada.');
    }

    public function destroy(ContactTag $contactTag)
    {
        $contactTag->delete();

        return redirect()->route('contact-tags.index')->with('success', 'Etiqueta eliminada.');
    }

    private function validatedData(Request $request, ?ContactTag $tag = null): array
    {
        $data = $request->validate([
            'contact_tag_category_id' => ['nullable', 'exists:contact_tag_categories,id'],
            'name' => ['required', 'string', 'max:255', Rule::unique('contact_tags')->ignore($tag)],
            'color' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function filteredQuery(Request $request)
    {
        $query = ContactTag::query()
            ->with('category')
            ->withCount('contacts')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->filled('categories'), function ($query) use ($request) {
                $query->whereIn('contact_tag_category_id', (array) $request->input('categories', []));
            });

        return match ($request->input('order', 'name_asc')) {
            'name_desc' => $query->orderByDesc('name'),
            'last_used_asc' => $query->orderBy('last_used_at')->orderBy('name'),
            'last_used_desc' => $query->orderByDesc('last_used_at')->orderBy('name'),
            'last_used_null_first' => $query->orderByRaw('last_used_at IS NOT NULL')->orderBy('last_used_at')->orderBy('name'),
            default => $query->orderBy('name'),
        };
    }

    private function orders(): array
    {
        return [
            'name_asc' => 'Orden: Nombre de etiqueta asc.',
            'name_desc' => 'Orden: Nombre de etiqueta desc.',
            'last_used_asc' => 'Orden: Ultima fecha de uso asc.',
            'last_used_desc' => 'Orden: Ultima fecha de uso desc.',
            'last_used_null_first' => 'Orden: Sin ultima fecha de uso primero',
        ];
    }
}
