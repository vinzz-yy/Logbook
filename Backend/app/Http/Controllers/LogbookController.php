<?php

namespace App\Http\Controllers;

use App\Models\LogbookEntry;
use App\Models\VisitPurpose;
use App\Services\ActivityLogger;
use App\Support\ExportSanitizer;
use App\Support\LogbookSort;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogbookController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);

        $query = LogbookEntry::with(['client', 'purpose'])
            ->when($filters['archived'] === '1', fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->filter($filters);

        $entries = LogbookSort::apply($query, $filters['sort'], $filters['direction'])
            ->paginate(15)
            ->withQueryString();

        $active = LogbookEntry::query()->whereNull('archived_at');

        return view('logbook.index', [
            'entries' => $entries,
            'filters' => $filters,
            'purposes' => VisitPurpose::active()->orderBy('sort_order')->orderBy('purpose_name')->get(),
            'stats' => [
                'today' => (clone $active)->whereDate('visit_date', today())->count(),
                'total' => (clone $active)->count(),
                'week' => (clone $active)->whereBetween('visit_date', [
                    now()->startOfWeek()->toDateString(),
                    now()->endOfWeek()->toDateString(),
                ])->count(),
                'month' => (clone $active)->whereBetween('visit_date', [
                    now()->startOfMonth()->toDateString(),
                    now()->endOfMonth()->toDateString(),
                ])->count(),
            ],
        ]);
    }

    public function show(LogbookEntry $logbook)
    {
        abort_if($logbook->archived_at && ! auth()->user()->isSuperAdmin(), 404);

        $logbook->load(['client', 'purpose']);

        return response()->json([
            'entry' => [
                'id' => $logbook->id,
                'reference_number' => $logbook->reference_number,
                'visit_date' => $logbook->visit_date_label,
                'arrival_time' => $logbook->arrival_time_label,
                'archived_at' => $logbook->archived_at?->format('M j, Y g:i A'),
            ],
            'client' => [
                'full_name' => $logbook->client->full_name,
                'sex' => $logbook->client->sex_label,
                'age' => $logbook->client->age,
                'contact_number' => $logbook->client->contact_number,
                'worker_type' => $logbook->client->worker_type_label,
            ],
            'visit' => [
                'purpose' => $logbook->purpose_label,
                'location' => $logbook->visit_location_label,
                'province' => $logbook->province_label,
                'municipality' => $logbook->municipality_label,
                'barangay' => $logbook->barangay_label,
                'office' => $logbook->office_label,
                'concerns' => $logbook->additional_concerns ?: 'Not recorded',
            ],
        ]);
    }

    public function print(LogbookEntry $logbook)
    {
        abort_if($logbook->archived_at && ! auth()->user()->isSuperAdmin(), 404);

        $logbook->load(['client', 'consent', 'purpose']);

        return view('logbook.print', ['entry' => $logbook]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);

        $query = LogbookEntry::with(['client', 'purpose'])
            ->when($filters['archived'] === '1', fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->filter($filters);

        $entries = LogbookSort::apply($query, $filters['sort'], $filters['direction'])->get();

        ActivityLogger::record('logbook_exported', 'Exported '.$entries->count().' logbook records with visit details to CSV.');

        return response()->streamDownload(function () use ($entries) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Reference No.', 'Client', 'Sex', 'Age', 'Contact', 'Worker Classification', 'Purpose of Visit',
                'Location / Destination', 'Province', 'Municipality', 'Barangay', 'Specific Office',
                'Other Visit Information', 'Date Recorded', 'Time Recorded',
            ]);
            foreach ($entries as $entry) {
                fputcsv($handle, array_map(
                    fn ($value) => ExportSanitizer::text($value),
                    [
                        $entry->reference_number,
                        $entry->client->full_name,
                        $entry->client->sex_label,
                        $entry->client->age,
                        $entry->client->contact_number,
                        $entry->client->worker_type_label,
                        $entry->purpose_label,
                        $entry->visit_location_label,
                        $entry->province_label,
                        $entry->municipality_label,
                        $entry->barangay_label,
                        $entry->office_label,
                        $entry->additional_concerns ?: 'Not recorded',
                        $entry->visit_date_label,
                        $entry->arrival_time_label,
                    ]
                ));
            }
            fclose($handle);
        }, 'dmw-logbook-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function archive(LogbookEntry $logbook)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $before = ['archived_at' => $logbook->archived_at?->toIso8601String()];
        $logbook->update(['archived_at' => now()]);

        ActivityLogger::record(
            'logbook_archived',
            'Archived logbook record '.$logbook->reference_number.'.',
            $logbook,
            null,
            $before,
            ['archived_at' => $logbook->archived_at?->toIso8601String()]
        );

        return back()->with('success', 'Record archived.');
    }

    public function restore(LogbookEntry $logbook)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $before = ['archived_at' => $logbook->archived_at?->toIso8601String()];
        $logbook->update(['archived_at' => null]);

        ActivityLogger::record(
            'logbook_restored',
            'Restored logbook record '.$logbook->reference_number.'.',
            $logbook,
            null,
            $before,
            ['archived_at' => null]
        );

        return back()->with('success', 'Record restored.');
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'integer'],
            'municipality' => ['nullable', 'string', 'max:120'],
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'archived' => ['nullable', 'in:0,1'],
            'sort' => ['nullable', 'in:'.implode(',', LogbookSort::COLUMNS)],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')) ?: null,
            'purpose' => (int) ($validated['purpose'] ?? 0) ?: null,
            'municipality' => trim((string) ($validated['municipality'] ?? '')) ?: null,
            'date' => $validated['date'] ?? null,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'archived' => auth()->user()?->isSuperAdmin() === true && ($validated['archived'] ?? '0') === '1' ? '1' : '0',
            'sort' => $validated['sort'] ?? null,
            'direction' => $validated['direction'] ?? null,
        ];
    }
}
