<?php

namespace App\Http\Controllers;
use App\Services\SalesReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
class SalesReportController extends Controller
{
    public function index(Request $request, SalesReportService $salesReportService): View
    {
        abort_unless($request->user()?->role === 'manager', 403);

        $hasReportInput = $request->hasAny(['period', 'date', 'start_date', 'end_date', 'month', 'year']);
        $validator = Validator::make($request->query(), [
            'period' => [$hasReportInput ? 'required' : 'nullable', 'string', Rule::in(['Daily', 'Weekly', 'Monthly', 'Custom'])],
            'date' => ['required_if:period,Daily', 'nullable', 'date_format:Y-m-d'],
            'start_date' => ['required_if:period,Weekly,Custom', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['required_if:period,Custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'month' => ['required_if:period,Monthly', 'nullable', 'integer', 'between:1,12'],
            'year' => ['required_if:period,Monthly', 'nullable', 'integer', 'digits:4', 'between:1900,2100'],
        ]);
        $filters = $validator->passes() ? $validator->validated() : [];
        $period = $filters['period'] ?? 'Daily';
        $date = match ($period) {
            'Weekly', 'Custom' => $filters['start_date'] ?? now()->toDateString(),
            'Monthly' => sprintf('%04d-%02d-01', $filters['year'] ?? now()->year, $filters['month'] ?? now()->month),
            default => $filters['date'] ?? now()->toDateString(),
        };
        $endDate = $filters['end_date'] ?? null;
        $report = $hasReportInput && $validator->passes()
            ? $salesReportService->generate($period, $date, $endDate)
            : null;
        $exportFilters = match ($period) {
            'Weekly' => ['period' => $period, 'start_date' => $date],
            'Monthly' => ['period' => $period, 'month' => $filters['month'] ?? now()->month, 'year' => $filters['year'] ?? now()->year],
            'Custom' => ['period' => $period, 'start_date' => $date, 'end_date' => $endDate],
            default => ['period' => 'Daily', 'date' => $date],
        };

        return view('manager.sales-reports', [
            'period' => $period,
            'date' => $date,
            'month' => $filters['month'] ?? now()->month,
            'year' => $filters['year'] ?? now()->year,
            'startDate' => $filters['start_date'] ?? $date,
            'endDate' => $filters['end_date'] ?? null,
            'exportFilters' => $exportFilters,
            'report' => $report,
        ])->withErrors($validator);
    }
}
