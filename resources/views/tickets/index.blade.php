@extends('layouts.app')

@section('title', 'Tiket bantuan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <span class="eyebrow">{{ auth()->user()->isStaff() ? 'RUANG KERJA PETUGAS' : 'PUSAT BANTUAN' }}</span>
        <h1 class="h2 fw-bold mt-2 mb-1">{{ auth()->user()->isStaff() ? 'Semua tiket' : 'Tiket saya' }}</h1>
        <p class="text-secondary mb-0">{{ auth()->user()->isStaff() ? 'Tinjau dan tangani permintaan bantuan.' : 'Lihat perkembangan permintaan bantuan Anda.' }}</p>
    </div>
    @unless (auth()->user()->isStaff())
        <a href="{{ route('tickets.create') }}" class="btn btn-primary">＋ Buat tiket</a>
    @endunless
</div>

<div class="content-card">
    @if ($tickets->isEmpty())
        <div class="empty-state py-5">
            <span class="feature-icon icon-blue">＋</span>
            <h2 class="h5 mt-3">Belum ada tiket</h2>
            <p class="text-secondary mb-3">Ceritakan kendala Anda dan tim kami akan membantu.</p>
            @unless (auth()->user()->isStaff())
                <a href="{{ route('tickets.create') }}" class="btn btn-primary">Buat tiket pertama</a>
            @endunless
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Tiket</th><th>Subjek</th>@if (auth()->user()->isStaff())<th>Pengguna</th>@endif<th>Status</th><th>Prioritas</th><th>Diperbarui</th></tr></thead>
                <tbody>
                @foreach ($tickets as $ticket)
                    <tr>
                        <td class="text-nowrap fw-semibold text-primary">{{ $ticket->reference }}</td>
                        <td><a class="text-decoration-none fw-semibold text-dark" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->subject }}</a><div class="small text-secondary">{{ ucfirst($ticket->category) }}</div></td>
                        @if (auth()->user()->isStaff())<td>{{ $ticket->user->name }}</td>@endif
                        <td><span class="status-pill status-{{ $ticket->status }}">{{ str($ticket->status)->replace('_', ' ')->title() }}</span></td>
                        <td>{{ str($ticket->priority)->title() }}</td>
                        <td class="text-secondary text-nowrap">{{ $ticket->updated_at->diffForHumans() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $tickets->links() }}</div>
    @endif
</div>
@endsection
