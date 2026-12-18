<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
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
            'low' => (clone $baseQuery)->whereIn('status', ['open', 'in_progress', 'pending'])->where('priority', 'low')->count(),
            'medium' => (clone $baseQuery)->whereIn('status', ['open', 'in_progress', 'pending'])->where('priority', 'medium')->count(),
            'high' => (clone $baseQuery)->whereIn('status', ['open', 'in_progress', 'pending'])->where('priority', 'high')->count(),
            'urgent' => (clone $baseQuery)->whereIn('status', ['open', 'in_progress', 'pending'])->where('priority', 'urgent')->count(),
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
                fn ($cat) => (clone $baseQuery)->where('category_id', $cat->id)->whereIn('status', ['open', 'in_progress', 'pending'])->count()
            ),
        ];

        // 5. Recent Tickets Table (AdminLTE "Products table" replacement)
        $recentTickets = (clone $baseQuery)
            ->with(['requester:id,name', 'technician:id,name', 'category:id,name,color'])
            ->latest()
            ->take(8)
            ->get();

        return response()->json([
            'stats' => $stats,
            'open_by_priority' => $openByPriority,
            'trends' => $trends,
            'category_overview' => $categoryOverview,
            'recent_tickets' => $recentTickets,
        ]);
    }
}