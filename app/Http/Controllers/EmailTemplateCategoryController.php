<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplateCategory;
use Illuminate\Http\Request;

class EmailTemplateCategoryController extends Controller
{
    public function index()
    {
        return view('email-template-categories.index', [
            'categories' => EmailTemplateCategory::withCount('templates')->orderBy('name')->get(),
            'newCategory' => new EmailTemplateCategory(['color' => '#999999', 'is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        EmailTemplateCategory::create($this->validatedData($request));

        return redirect()->route('email-template-categories.index')->with('success', 'Categoria creada.');
    }

    public function update(Request $request, EmailTemplateCategory $emailTemplateCategory)
    {
        $emailTemplateCategory->update($this->validatedData($request));

        return redirect()->route('email-template-categories.index')->with('success', 'Categoria actualizada.');
    }

    public function destroy(EmailTemplateCategory $emailTemplateCategory)
    {
        $emailTemplateCategory->delete();

        return redirect()->route('email-template-categories.index')->with('success', 'Categoria eliminada.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:7'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
