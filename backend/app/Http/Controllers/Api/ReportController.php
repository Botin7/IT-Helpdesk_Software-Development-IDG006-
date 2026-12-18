<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private function buildFilteredQuery(Request $request): Builder
    {
        $user = $request->user();
        $query = Ticket::with([
            'requester:id,name,email,department',
            'technician:id,name',
            'category:id,name,color',
        ]);

        if ($user->hasRole('requester')) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }

        return $query->latest();
    }

    /**
     * Build an mPDF instance configured for mixed English + Khmer OpenType shaping.
     */
        private function makeKhmerPdf(string $format = 'A4-L'): Mpdf
    {
        $tempDir = storage_path('app/mpdf');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $defaultConfig = (new ConfigVariables())->getDefaults();
        $defaultFontConfig = (new FontVariables())->getDefaults();

        $khmerFontConfig = [
            'R' => 'KhmerOS.ttf',
            'useOTL' => 0xFF,
        ];

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'margin_top' => 12,
            'margin_bottom' => 12,
            'margin_left' => 12,
            'margin_right' => 12,
            'tempDir' => $tempDir,
            'fontDir' => $defaultConfig['fontDir'],
            'fontdata' => array_merge($defaultFontConfig['fontdata'], [
                'khmeros' => $khmerFontConfig,
                'notosanskhmer' => $khmerFontConfig,
            ]),
            'default_font' => 'khmeros',
            'useDictionaryLBR' => true,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
    }


    public function exportTicketsCsv(Request $request): StreamedResponse
    {
        $tickets = $this->buildFilteredQuery($request)->get();
        $filename = 'tickets-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($tickets) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Ticket #', 'Subject', 'Category', 'Requester', 'Department',
                'Assigned Technician', 'Priority', 'Status', 'Created At', 'Resolved At',
            ]);

            foreach ($tickets as $ticket) {
                fputcsv($handle, [
                    $ticket->ticket_number,
                    $ticket->title,
                    $ticket->category?->name ?? 'N/A',
                    $ticket->requester?->name ?? 'N/A',
                    $ticket->requester?->department ?? '—',
                    $ticket->technician?->name ?? 'Unassigned',
                    ucfirst($ticket->priority),
                    ucwords(str_replace('_', ' ', $ticket->status)),
                    $ticket->created_at?->format('Y-m-d H:i') ?? '',
                    $ticket->resolved_at?->format('Y-m-d H:i') ?? '—',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportTicketsPdf(Request $request)
    {
        $tickets = $this->buildFilteredQuery($request)->get();

        $summary = [
            'total' => $tickets->count(),
            'open' => $tickets->where('status', 'open')->count(),
            'in_progress' => $tickets->whereIn('status', ['in_progress', 'pending'])->count(),
            'resolved' => $tickets->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        $html = view('reports.tickets', [
            'tickets' => $tickets,
            'summary' => $summary,
            'generatedBy' => $request->user()->name,
            'generatedAt' => now()->format('M d, Y H:i'),
            'filters' => $request->only(['status', 'priority', 'search']),
            'locale' => $request->get('locale', 'en'),
        ])->render();

        $mpdf = $this->makeKhmerPdf('A4-L');
        $mpdf->WriteHTML($html);

        $filename = 'tickets-report-' . now()->format('Y-m-d-His') . '.pdf';

        return response($mpdf->Output($filename, Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportTechnicianPerformancePdf(Request $request)
    {
        $technicians = User::whereHas('role', fn ($q) => $q->where('name', 'technician'))
            ->with(['assignedTickets' => fn ($q) => $q->select('id', 'assigned_to', 'status', 'created_at', 'resolved_at')])
            ->orderBy('name')
            ->get()
            ->map(function (User $tech) {
                $assigned = $tech->assignedTickets;
                $total = $assigned->count();
                $resolvedTickets = $assigned->whereIn('status', ['resolved', 'closed']);
                $resolvedCount = $resolvedTickets->count();
                $activeCount = $assigned->whereIn('status', ['open', 'in_progress', 'pending'])->count();

                $avgHours = $resolvedTickets
                    ->filter(fn ($t) => $t->resolved_at !== null)
                    ->avg(fn ($t) => $t->created_at->diffInMinutes($t->resolved_at) / 60);

                return [
                    'name' => $tech->name,
                    'email' => $tech->email,
                    'department' => $tech->department ?? 'IT Support Desk',
                    'is_active' => $tech->is_active,
                    'total' => $total,
                    'active' => $activeCount,
                    'resolved' => $resolvedCount,
                    'rate' => $total > 0 ? round(($resolvedCount / $total) * 100) : 0,
                    'avg_hours' => $avgHours !== null ? round($avgHours, 1) . ' hrs' : '—',
                ];
            });

        $html = view('reports.technicians', [
            'technicians' => $technicians,
            'generatedBy' => $request->user()->name,
            'generatedAt' => now()->format('M d, Y H:i'),
            'locale' => $request->get('locale', 'en'),
        ])->render();

        $mpdf = $this->makeKhmerPdf('A4');
        $mpdf->WriteHTML($html);

        $filename = 'technician-performance-' . now()->format('Y-m-d-His') . '.pdf';

        return response($mpdf->Output($filename, Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
