<?php

namespace App\Http\Controllers;

use App\Models\ProcessedDocument;
use App\Services\DocumentProcessingAgent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(): View
    {
        return view('documents.index', [
            'documents' => Auth::user()->processedDocuments()->whereNull('ticket_id')->latest()->paginate(10),
        ]);
    }

    public function reviewIndex(): View
    {
        return view('documents.review', [
            'documents' => ProcessedDocument::with(['user', 'reviewedBy'])->latest()->paginate(12),
        ]);
    }

    public function download(ProcessedDocument $document): StreamedResponse
    {
        $this->authorizeDocument($document);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function preview(ProcessedDocument $document): StreamedResponse
    {
        $this->authorizeDocument($document);
        abort_unless(
            $document->ticket_id !== null
                && in_array($document->mime_type, ['image/jpeg', 'image/png'], true),
            404,
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        return $disk->response($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function review(Request $request, ProcessedDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'review_status' => ['required', 'in:verified,needs_follow_up'],
            'staff_review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $document->update([
            ...$validated,
            'reviewed_by_id' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Peninjauan dokumen tersimpan.');
    }

    public function store(Request $request, DocumentProcessingAgent $agent): RedirectResponse
    {
        $validated = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,txt', 'extensions:pdf,png,jpg,jpeg,txt', 'max:10240'],
        ]);

        $file = $validated['document'];
        $path = $file->store('documents/'.Auth::id(), 'local');
        $document = ProcessedDocument::create([
            'user_id' => Auth::id(),
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'status' => 'processing',
        ]);

        try {
            $document->update([
                'analysis' => $agent->analyze($path, $document->mime_type, $document->original_name),
                'status' => 'processed',
            ]);
        } catch (RuntimeException $exception) {
            Log::warning('Helpdesk document analysis failed.', [
                'document_id' => $document->id,
                'reason' => $exception->getMessage(),
            ]);

            $document->update([
                'status' => 'failed',
                'error' => 'Analisis gagal. Periksa konfigurasi Gemini atau coba lagi nanti.',
            ]);

            return back()->with('error', 'Dokumen tersimpan, tetapi analisis AI gagal. Silakan periksa konfigurasi Gemini.');
        }

        return back()->with('success', 'Dokumen selesai dianalisis. Pastikan hasilnya diverifikasi petugas.');
    }

    private function authorizeDocument(ProcessedDocument $document): void
    {
        abort_unless(Auth::user()->isStaff() || $document->user_id === Auth::id(), 404);
    }
}
