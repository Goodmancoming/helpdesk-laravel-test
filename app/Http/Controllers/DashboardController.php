<?php

namespace App\Http\Controllers;

use App\Models\ProcessedDocument;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    private const TICKET_STATUSES = [
        'open' => ['label' => 'Open', 'color' => '#f59e0b'],
        'in_progress' => ['label' => 'In progress', 'color' => '#3176d1'],
        'waiting_customer' => ['label' => 'Waiting customer', 'color' => '#62738f'],
        'resolved' => ['label' => 'Resolved', 'color' => '#159369'],
        'closed' => ['label' => 'Closed', 'color' => '#9aa3b2'],
    ];

    public function index(): View
    {
        $ticketStatusCounts = Ticket::query()
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ticketAssignmentCounts = Ticket::query()
            ->selectRaw('COUNT(*) as total, COUNT(assigned_to_id) as claimed')
            ->first();

        $statusSegments = [];

        foreach (self::TICKET_STATUSES as $status => $definition) {
            $statusSegments[] = [
                'label' => $definition['label'],
                'color' => $definition['color'],
                'count' => (int) $ticketStatusCounts->get($status, 0),
            ];
        }

        return view('dashboard.index', [
            'openCount' => Ticket::whereIn('status', ['open', 'in_progress', 'waiting_customer'])->count(),
            'unassignedCount' => Ticket::whereNull('assigned_to_id')->whereNotIn('status', ['resolved', 'closed'])->count(),
            'resolvedThisMonth' => Ticket::where('status', 'resolved')
                ->whereMonth('updated_at', now()->month)
                ->whereYear('updated_at', now()->year)
                ->count(),
            'pendingDocumentReviews' => ProcessedDocument::where('review_status', 'pending')->count(),
            'statusPieChart' => $this->pieChart($statusSegments),
            'claimPieChart' => $this->pieChart([
                [
                    'label' => 'Sudah diklaim',
                    'color' => '#3176d1',
                    'count' => (int) $ticketAssignmentCounts->claimed,
                ],
                [
                    'label' => 'Belum diklaim',
                    'color' => '#9aa3b2',
                    'count' => (int) $ticketAssignmentCounts->total - (int) $ticketAssignmentCounts->claimed,
                ],
            ]),
            'tickets' => Ticket::with(['user', 'assignedTo'])->latest()->limit(8)->get(),
        ]);
    }

    /**
     * @param  list<array{label: string, color: string, count: int}>  $segments
     * @return array{total: int, gradient: string, segments: list<array{label: string, color: string, count: int}>}
     */
    private function pieChart(array $segments): array
    {
        $total = array_sum(array_column($segments, 'count'));
        $gradientSegments = [];
        $coveredCount = 0;
        $startAngle = 0.0;

        foreach ($segments as $segment) {
            if ($segment['count'] === 0) {
                continue;
            }

            $coveredCount += $segment['count'];
            $endAngle = $coveredCount / $total * 360;
            $gradientSegments[] = sprintf(
                '%s %sdeg %sdeg',
                $segment['color'],
                number_format($startAngle, 2, '.', ''),
                number_format($endAngle, 2, '.', ''),
            );
            $startAngle = $endAngle;
        }

        return [
            'total' => $total,
            'gradient' => $total > 0
                ? 'conic-gradient('.implode(', ', $gradientSegments).')'
                : '#edf0f4',
            'segments' => $segments,
        ];
    }
}
