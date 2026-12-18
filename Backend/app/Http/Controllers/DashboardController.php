<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $service)
    {
        $filters = $this->filters($request);

        return view($request->user()->isSuperAdmin() ? 'super-admin.dashboard' : 'admin.dashboard', [
            'data' => $service->data(...$filters),
            'filters' => [
                'period' => $filters[0],
                'from' => $filters[1],
                'to' => $filters[2],
            ],
        ]);
    }

    public function data(Request $request, DashboardService $service)
    {
        return response()->json($service->data(...$this->filters($request)));
    }

    /**
     * @return array{0: string, 1: ?string, 2: ?string}
     */
    private function filters(Request $request): array
    {
        $periodInput = $request->query('period');
        $period = is_string($periodInput) ? trim($periodInput) : '';

        if (! in_array($period, ['today', 'week', 'month', 'year', 'custom'], true)) {
            $period = 'month';
        }

        $from = $this->safeDate($request->query('from'));
        $to = $this->safeDate($request->query('to'));

        if ($period === 'custom') {
            $today = now()->toDateString();
            $from ??= $to ?? $today;
            $to ??= $from;

            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
        } else {
            $from = $to = null;
        }

        return [$period, $from, $to];
    }

    /**
     * Ignore malformed query-string dates instead of letting them reach
     * Carbon::parse() and produce a 500 error.
     */
    private function safeDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($value), $parts) !== 1) {
            return null;
        }

        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return $parts[1].'-'.$parts[2].'-'.$parts[3];
    }
}
