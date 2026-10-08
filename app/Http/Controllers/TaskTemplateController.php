<?php

namespace App\Http\Controllers;

use App\Models\TaskTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskTemplateController extends Controller
{
    public function index(Request $request)
    {
        $sort = $request->input('sort', 'name_asc');
        $templatesQuery = TaskTemplate::query()
            ->when($request->search, fn ($query, $search) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));

        match ($sort) {
            'name_desc' => $templatesQuery->orderByDesc('name'),
            'due_asc' => $templatesQuery->orderBy('due_days')->orderBy('due_time'),
            'due_desc' => $templatesQuery->orderByDesc('due_days')->orderByDesc('due_time'),
            default => $templatesQuery->orderBy('name'),
        };

        $templates = $templatesQuery->get();

        return view('task-templates.index', [
            'templates' => $templates,
            'sort' => $sort,
            'newTemplate' => new TaskTemplate(['due_days' => 0, 'is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        TaskTemplate::create($this->validatedData($request));

        return redirect()->route('task-templates.index')->with('success', 'Plantilla creada.');
    }

    public function update(Request $request, TaskTemplate $taskTemplate)
    {
        $taskTemplate->update($this->validatedData($request, $taskTemplate));

        return redirect()->route('task-templates.index')->with('success', 'Plantilla actualizada.');
    }

    public function destroy(TaskTemplate $taskTemplate)
    {
        $taskTemplate->delete();

        return redirect()->route('task-templates.index')->with('success', 'Plantilla eliminada.');
    }

    private function validatedData(Request $request, ?TaskTemplate $template = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('task_templates')->ignore($template)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'due_time' => ['nullable', 'date_format:H:i'],
            'is_important' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_important'] = $request->boolean('is_important');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
