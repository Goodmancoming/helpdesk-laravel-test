<?php

namespace App\Http\Controllers;

use App\Models\ProcessedDocument;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.index', [
            'openCount' => Ticket::whereIn('status', ['open', 'in_progress', 'waiting_customer'])->count(),
            'unassignedCount' => Ticket::whereNull('assigned_to_id')->whereNotIn('status', ['resolved', 'closed'])->count(),
            'resolvedThisMonth' => Ticket::where('status', 'resolved')
                ->whereMonth('updated_at', now()->month)
                ->whereYear('updated_at', now()->year)
                ->count(),
            'pendingDocumentReviews' => ProcessedDocument::where('review_status', 'pending')->count(),
            'tickets' => Ticket::with(['user', 'assignedTo'])->latest()->limit(8)->get(),
        ]);
    }
}
