<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const SLA_HOURS = [
        'urgent' => 4,
        'high' => 24,
        'medium' => 48,
        'low' => 72,
    ];

    private const ACTIVE_STATUSES = ['open', 'in_progress', 'pending'];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $baseQuery = Ticket::query();

        // Requesters only see their own metrics; Admins & Technicians see system-wide metrics
        if ($user->hasRole('requester')) {
            $baseQuery->where('user_id', $user->id);
        }

        // 1. KPI Summary Cards
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where('status', 'open')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'resolved' => (clone $baseQuery)->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        // 2. Open Tickets Statistics by Priority (AdminLTE "Online visitors" card replacement)
        $openByPriority = [
            'low' => (clone $baseQuery)->whereIn('status', self::ACTIVE_STATUSES)->where('priority', 'low')->count(),
            'medium' => (clone $baseQuery)->whereIn('status', self::ACTIVE_STATUSES)->where('priority', 'medium')->count(),
            'high' => (clone $baseQuery)->whereIn('status', self::ACTIVE_STATUSES)->where('priority', 'high')->count(),
            'urgent' => (clone $baseQuery)->whereIn('status', self::ACTIVE_STATUSES)->where('priority', 'urgent')->count(),
        ];

        // 3. Ticket Trends - Last 7 Days (AdminLTE "Sales chart" line chart)
        $days = collect(range(6, 0))->map(fn ($i) => Carbon::today()->subDays($i));
        $trends = [
            'labels' => $days->map(fn ($d) => $d->format('M d'))->values(),
            'created' => $days->map(fn ($d) => (clone $baseQuery)->whereDate('created_at', $d)->count())->values(),
            'resolved' => $days->map(fn ($d) => (clone $baseQuery)->whereDate('resolved_at', $d)->count())->values(),
        ];

        // 4. Resolved vs. Pending by Category (AdminLTE "Sales overview" bar chart)
        $categories = Category::where('is_active', true)->get();
        $categoryOverview = [
            'labels' => $categories->pluck('name'),
            'resolved' => $categories->map(
                fn ($cat) => (clone $baseQuery)->where('category_id', $cat->id)->whereIn('status', ['resolved', 'closed'])->count()
            ),
            'pending' => $categories->map(
                fn ($cat) => (clone $baseQuery)->where('category_id', $cat->id)->whereIn('status', self::ACTIVE_STATUSES)->count()
            ),
        ];

        // 5. Recent Tickets Table (AdminLTE "Products table" replacement)
        $recentTickets = (clone $baseQuery)
            ->with(['requester:id,name', 'technician:id,name', 'category:id,name,color'])
            ->latest()
            ->take(8)
            ->get();

        // 6. Active SLA Health & Watch List
        $sla = $this->calculateSlaMetrics(clone $baseQuery);

        return response()->json([
            'stats' => $stats,
            'open_by_priority' => $openByPriority,
            'trends' => $trends,
            'category_overview' => $categoryOverview,
            'recent_tickets' => $recentTickets,
            'sla' => $sla,
        ]);
    }

    private function calculateSlaMetrics(Builder $baseQuery): array
    {
        $tickets = $baseQuery
            ->with('technician:id,name')
            ->select(['id', 'ticket_number', 'title', 'priority', 'status', 'assigned_to', 'created_at'])
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->get();

        $now = now();
        $onTrack = 0;
        $atRisk = 0;
        $breached = 0;
        $watchList = [];

        foreach ($tickets as $ticket) {
            if (!$ticket->created_at) {
                continue;
            }

            $limitHours = self::SLA_HOURS[$ticket->priority] ?? 48;
            $limitMinutes = $limitHours * 60;
            // Passing false keeps elapsed minutes positive when created_at is in the past (Carbon 2 & 3 safe)
            $elapsedMinutes = max(0, (int) $ticket->created_at->diffInMinutes($now, false));
            $remainingMinutes = $limitMinutes - $elapsedMinutes;

            if ($remainingMinutes <= 0) {
                $breached++;
                $slaStatus = 'breached';
            } elseif ($remainingMinutes <= ($limitMinutes * 0.25)) {
                $atRisk++;
                $slaStatus = 'at_risk';
            } else {
                $onTrack++;
                continue;
            }

            $watchList[] = [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'title' => $ticket->title,
                'priority' => $ticket->priority,
                'status' => $ticket->status,
                'technician_name' => $ticket->technician?->name,
                'sla_status' => $slaStatus,
                'limit_hours' => $limitHours,
                'remaining_minutes' => $remainingMinutes, // negative = overdue
            ];
        }

        // Most overdue tickets first
        usort($watchList, fn (array $a, array $b) => $a['remaining_minutes'] <=> $b['remaining_minutes']);

        $activeTotal = $onTrack + $atRisk + $breached;
        $complianceRate = $activeTotal > 0
            ? round((($activeTotal - $breached) / $activeTotal) * 100, 1)
            : 100.0;

        return [
            'active_total' => $activeTotal,
            'on_track' => $onTrack,
            'at_risk' => $atRisk,
            'breached' => $breached,
            'compliance_rate' => $complianceRate,
            'thresholds' => self::SLA_HOURS,
            'watch_list' => array_slice($watchList, 0, 5),
        ];
    }
}
