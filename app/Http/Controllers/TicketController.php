<?php

namespace App\Http\Controllers;

use App\Models\HelpdeskConversation;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(): View
    {
        $tickets = Ticket::with(['user', 'assignedTo'])
            ->when(! Auth::user()->isStaff(), fn ($query) => $query->where('user_id', Auth::id()))
            ->latest('updated_at')
            ->paginate(12);

        return view('tickets.index', compact('tickets'));
    }

    public function create(): View
    {
        return view('tickets.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['required', 'in:technical,account,billing,access,general'],
            'priority' => ['required', 'in:low,normal,high'],
        ]);

        $ticket = Ticket::create([
            ...$validated,
            'user_id' => Auth::id(),
            'status' => 'open',
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Tiket berhasil dibuat.');
    }

    public function show(Ticket $ticket): View
    {
        $this->authorizeTicket($ticket);
        $ticket->load(['user', 'assignedTo', 'messages.user']);

        return view('tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $ticket->messages()->create([
            'user_id' => Auth::id(),
            'body' => $validated['body'],
            'is_internal' => Auth::user()->isStaff() && $request->boolean('is_internal'),
        ]);

        return back()->with('success', 'Balasan berhasil dikirim.');
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,waiting_customer,resolved,closed'],
        ]);

        $ticket->update(['status' => $validated['status']]);

        return back()->with('success', 'Status tiket diperbarui.');
    }

    public function assignToMe(Ticket $ticket): RedirectResponse
    {
        $ticket->update(['assigned_to_id' => Auth::id()]);

        return back()->with('success', 'Tiket ditugaskan kepada Anda.');
    }

    public function createFromConversation(Request $request, HelpdeskConversation $conversation): RedirectResponse
    {
        abort_unless($conversation->user_id === Auth::id(), 404);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:technical,account,billing,access,general'],
            'priority' => ['required', 'in:low,normal,high'],
        ]);

        $transcript = $conversation->messages()
            ->latest('id')
            ->limit(40)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($message): string => ($message->role === 'assistant' ? 'AI' : 'Pengguna').': '.$message->content)
            ->implode("\n\n");

        if ($transcript === '') {
            return back()->withErrors(['conversation' => 'Kirim pesan terlebih dahulu sebelum membuat tiket.']);
        }

        $ticket = Ticket::create([
            ...$validated,
            'user_id' => Auth::id(),
            'description' => mb_substr($transcript, -12000),
            'status' => 'open',
        ]);

        $ticket->messages()->create([
            'user_id' => Auth::id(),
            'body' => 'Tiket dibuat dari percakapan AI.',
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Percakapan berhasil diteruskan sebagai tiket.');
    }

    private function authorizeTicket(Ticket $ticket): void
    {
        abort_unless(Auth::user()->isStaff() || $ticket->user_id === Auth::id(), 404);
    }
}
