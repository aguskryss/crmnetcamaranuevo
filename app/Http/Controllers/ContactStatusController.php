<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Models\ContactStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactStatusController extends Controller
{
    use SupportsDataTables;

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = ContactStatus::query()->withCount('contacts')->orderBy('sort_order')->orderBy('name');
            $filteredQuery = $this->filteredQuery($request);

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, [
                ['data' => 'name', 'name' => 'name', 'orderable' => true],
                ['data' => 'category', 'name' => 'category', 'orderable' => true],
                ['data' => 'sale_probability', 'name' => 'sale_probability', 'orderable' => true],
                ['data' => 'contacts_count', 'name' => 'contacts_count', 'orderable' => true],
                ['data' => 'status', 'name' => 'is_active', 'orderable' => true],
                ['data' => 'actions', 'orderable' => false],
            ]);
        }

        $statuses = $this->filteredQuery($request)->get();

        return view('contact-statuses.index', [
            'statuses' => $statuses,
            'categories' => ContactStatus::CATEGORIES,
            'newStatus' => new ContactStatus([
                'category' => 'Nuevo',
                'sale_probability' => 0,
                'color' => '#0f766e',
                'is_active' => true,
            ]),
        ]);
    }

    public function export(Request $request)
    {
        $fileName = 'estados-'.now()->format('Y-m-d-His').'.csv';
        $statuses = $this->filteredQuery($request)->get();

        return response()->streamDownload(function () use ($statuses) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Estado', 'Categoria', 'Probabilidad de venta', 'Contactos', 'Activo'], ';');

            foreach ($statuses as $status) {
                fputcsv($handle, [
                    $status->name,
                    $status->category,
                    $status->sale_probability.'%',
                    $status->contacts_count,
                    $status->is_active ? 'Si' : 'No',
                ], ';');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        return ContactStatus::query()
            ->withCount('contacts')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->filled('categories'), function ($query) use ($request) {
                $query->whereIn('category', array_intersect(
                    (array) $request->input('categories', []),
                    array_keys(ContactStatus::CATEGORIES)
                ));
            })
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function store(Request $request)
    {
        ContactStatus::create($this->validatedData($request));

        return redirect()->route('contact-statuses.index')->with('success', 'Estado creado.');
    }

    public function update(Request $request, ContactStatus $contactStatus)
    {
        $contactStatus->update($this->validatedData($request, $contactStatus));

        return redirect()->route('contact-statuses.index')->with('success', 'Estado actualizado.');
    }

    public function destroy(ContactStatus $contactStatus)
    {
        $contactStatus->delete();

        return redirect()->route('contact-statuses.index')->with('success', 'Estado eliminado.');
    }

    private function validatedData(Request $request, ?ContactStatus $status = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('contact_statuses')->ignore($status)],
            'category' => ['required', Rule::in(array_keys(ContactStatus::CATEGORIES))],
            'sale_probability' => ['required', 'integer', 'min:0', 'max:100'],
            'color' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['sort_order'] = $status?->sort_order ?? ((ContactStatus::max('sort_order') ?? 0) + 10);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
