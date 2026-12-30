<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $ticketCountsByStatus = $user->tickets()
            ->selectRaw('status, count(*) as ticket_count')
            ->groupBy('status')
            ->pluck('ticket_count', 'status');

        $statusLabels = [
            'open' => 'Open',
            'in_progress' => 'In progress',
            'waiting_customer' => 'Waiting customer',
            'resolved' => 'Resolved',
            'closed' => 'Closed',
        ];

        $statusStatistics = collect($statusLabels)
            ->map(fn (string $label, string $status): array => [
                'status' => $status,
                'label' => $label,
                'count' => (int) $ticketCountsByStatus->get($status, 0),
            ]);

        $respondedTicketCount = $user->tickets()
            ->whereHas('messages', function (Builder $query): void {
                $query->where('is_internal', false)
                    ->whereHas('user', fn (Builder $userQuery) => $userQuery->where('role', 'staff'));
            })
            ->count();

        return view('profile.show', [
            'user' => $user,
            'totalTicketCount' => $ticketCountsByStatus->sum(),
            'respondedTicketCount' => $respondedTicketCount,
            'statusStatistics' => $statusStatistics,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone_number' => ['required', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return redirect()->route('profile.show')->with('success', 'Informasi profil berhasil diperbarui.');
    }
}
