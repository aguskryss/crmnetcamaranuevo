<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait SupportsDataTables
{
    protected function dataTableResponse(Request $request, Builder $baseQuery, Builder $filteredQuery, array $columns): JsonResponse
    {
        $draw = (int) $request->input('draw', 0);
        $recordsTotal = (clone $baseQuery)->count();
        $recordsFiltered = (clone $filteredQuery)->count();

        $this->applyDataTableOrdering($request, $filteredQuery, $columns);

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 25);

        if ($length !== -1) {
            $filteredQuery = $filteredQuery->skip($start)->take($length);
        }

        $rows = $filteredQuery->get();
        $data = $rows->map(fn ($row) => $this->formatDataTableRow($row, $columns))->all();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    protected function applyDataTableOrdering(Request $request, Builder $query, array $columns): void
    {
        $order = $request->input('order', []);

        foreach ($order as $orderItem) {
            $columnIndex = isset($orderItem['column']) ? (int) $orderItem['column'] : null;
            $direction = isset($orderItem['dir']) && strtolower($orderItem['dir']) === 'desc' ? 'desc' : 'asc';
            $column = $columns[$columnIndex] ?? null;

            if (! $column || ($column['orderable'] ?? true) === false) {
                continue;
            }

            $field = $column['name'] ?? $column['data'];
            if (! $field) {
                continue;
            }

            $query->orderBy($field, $direction);
        }
    }

    protected function formatDataTableRow($model, array $columns): array
    {
        $row = [];

        foreach ($columns as $column) {
            $row[$column['data']] = isset($column['formatter']) && is_callable($column['formatter'])
                ? call_user_func($column['formatter'], $model)
                : data_get($model, $column['data']);
        }

        return $row;
    }
}
