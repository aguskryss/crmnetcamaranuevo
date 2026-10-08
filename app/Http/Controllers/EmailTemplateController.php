<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EmailTemplateController extends Controller
{
    use SupportsDataTables;

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = EmailTemplate::query()->with('category')->orderBy('name');
            $filteredQuery = EmailTemplate::query()
                ->with('category')
                ->when($request->category_id, fn ($query, $categoryId) => $query->where('email_template_category_id', $categoryId))
                ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%")->orWhere('subject', 'like', "%{$search}%"))
                ->orderBy('name');

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, [
                ['data' => 'name', 'name' => 'name', 'orderable' => true],
                ['data' => 'category.name', 'name' => 'category.name', 'orderable' => false, 'formatter' => fn ($template) => $template->category?->name ?: '-'],
                ['data' => 'subject', 'name' => 'subject', 'orderable' => true],
                ['data' => 'is_quote_email', 'name' => 'is_quote_email', 'orderable' => false, 'formatter' => fn ($template) => $template->is_quote_email ? 'Presupuesto' : 'General'],
                ['data' => 'status', 'orderable' => false, 'formatter' => fn ($template) => '<span class="badge rounded-pill '.($template->is_active ? 'text-bg-success' : 'text-bg-secondary').'">'.($template->is_active ? 'Activo' : 'Inactivo').'</span>'],
                ['data' => 'actions', 'orderable' => false, 'formatter' => function ($template) {
                    return '<div class="table-actions"><button class="table-action-btn edit" data-bs-toggle="modal" data-bs-target="#templateEditModal'.$template->id.'"><i class="bi bi-pencil"></i></button>'.
                        '<form method="POST" action="'.route('email-templates.destroy', $template).'" class="js-delete-form d-inline" data-confirm-text="Se eliminara la plantilla '.$template->name.'.">'.
                        csrf_field().method_field('DELETE').'<button class="table-action-btn delete"><i class="bi bi-trash"></i></button></form></div>';
                }],
            ]);
        }

        $templates = EmailTemplate::query()
            ->with('category')
            ->when($request->category_id, fn ($query, $categoryId) => $query->where('email_template_category_id', $categoryId))
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%")->orWhere('subject', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return view('email-templates.index', [
            'templates' => $templates,
            'categories' => EmailTemplateCategory::where('is_active', true)->orderBy('name')->get(),
            'newTemplate' => new EmailTemplate(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        EmailTemplate::create($this->validatedData($request));

        return redirect()->route('email-templates.index')->with('success', 'Plantilla creada.');
    }

    public function update(Request $request, EmailTemplate $emailTemplate)
    {
        $emailTemplate->update($this->validatedData($request));

        return redirect()->route('email-templates.index')->with('success', 'Plantilla actualizada.');
    }

    public function destroy(EmailTemplate $emailTemplate)
    {
        $emailTemplate->delete();

        return redirect()->route('email-templates.index')->with('success', 'Plantilla eliminada.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'email_template_category_id' => ['nullable', 'exists:email_template_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'visual_body' => ['nullable', 'string'],
            'html_body' => ['nullable', 'string'],
            'body_mode' => ['nullable', 'string', 'in:visual,html'],
            'is_quote_email' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Same visual/HTML toggle as the mailing individual desde contactos: body_mode decides
        // which of the two bodies actually gets saved as the template's single html_body.
        $mode = $data['body_mode'] ?? 'visual';
        $data['html_body'] = $mode === 'html' ? ($data['html_body'] ?? '') : ($data['visual_body'] ?? '');

        if (! filled($data['html_body'])) {
            throw ValidationException::withMessages([
                'html_body' => 'Carga el contenido de la plantilla.',
            ]);
        }

        unset($data['visual_body'], $data['body_mode']);

        $data['is_quote_email'] = $request->boolean('is_quote_email');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
