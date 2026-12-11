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
            'filters' => $request->only(['period', 'from', 'to']),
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
        $period = $request->string('period')->toString() ?: 'month';

        if (! in_array($period, ['today', 'week', 'month', 'year', 'custom'], true)) {
            $period = 'month';
        }

        return [
            $period,
            $request->date('from')?->toDateString(),
            $request->date('to')?->toDateString(),
        ];
    }
}
