<?php

namespace App\Http\Controllers;

use App\Models\HelpdeskConversation;
use App\Models\ProcessedDocument;
use App\Services\ChatbotAgent;
use App\Services\DocumentProcessingAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class ChatController extends Controller
{
    public function index(): View
    {
        $conversation = Auth::user()->helpdeskConversations()->latest('updated_at')->latest('id')->first()
            ?? Auth::user()->helpdeskConversations()->create(['title' => 'Percakapan baru']);

        return $this->renderConversation($conversation);
    }

    public function show(HelpdeskConversation $conversation): View
    {
        abort_unless($conversation->user_id === Auth::id(), 404);

        return $this->renderConversation($conversation);
    }

    public function store(): RedirectResponse
    {
        Auth::user()->helpdeskConversations()->create(['title' => 'Percakapan baru']);

        return redirect()->route('chat.index');
    }

    public function send(Request $request, HelpdeskConversation $conversation, ChatbotAgent $agent, DocumentProcessingAgent $documentAgent): JsonResponse
    {
        abort_unless($conversation->user_id === Auth::id(), 404);
        set_time_limit(120);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,txt', 'extensions:pdf,png,jpg,jpeg,txt', 'max:10240'],
        ]);

        $document = null;
        $message = trim((string) ($validated['message'] ?? ''));

        if (! $message && ! $request->hasFile('document')) {
            return response()->json([
                'message' => 'Tulis pesan atau lampirkan dokumen.',
            ], 422);
        }

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $path = $file->store('documents/'.Auth::id(), 'local');
            $document = ProcessedDocument::create([
                'user_id' => Auth::id(),
                'helpdesk_conversation_id' => $conversation->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'status' => 'processing',
            ]);

            try {
                $document->update([
                    'analysis' => $documentAgent->analyze($path, $document->mime_type, $document->original_name),
                    'status' => 'processed',
                ]);
            } catch (RuntimeException $exception) {
                Log::warning('Helpdesk chat document analysis failed.', [
                    'conversation_id' => $conversation->id,
                    'document_id' => $document->id,
                    'reason' => $exception->getMessage(),
                ]);

                $document->update([
                    'status' => 'failed',
                    'error' => 'Analisis gagal. Periksa konfigurasi Gemini atau coba lagi nanti.',
                ]);

                return response()->json([
                    'message' => 'Dokumen berhasil diterima, tetapi analisis AI gagal. Coba kirim lagi.',
                    'document' => [
                        'name' => $document->original_name,
                        'status' => 'failed',
                    ],
                ], 503);
            }

            $message = $message !== ''
                ? $message."\n\n[Dokumen dilampirkan: ".$document->original_name.']'
                : '[Dokumen dilampirkan: '.$document->original_name.']';
        }

        $conversation->messages()->create([
            'role' => 'user',
            'content' => $message,
        ]);
        $conversation->touch();

        if ($conversation->title === 'Percakapan baru') {
            $conversation->update(['title' => mb_substr($message, 0, 80)]);
        }

        try {
            $reply = $agent->reply($conversation);
        } catch (RuntimeException $exception) {
            Log::warning('Helpdesk chatbot request failed.', [
                'conversation_id' => $conversation->id,
                'reason' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Asisten AI sedang tidak tersedia. Coba lagi nanti atau buat tiket untuk petugas.',
            ], 503);
        }

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $reply,
        ]);

        return response()->json(['reply' => $reply]);
    }

    private function renderConversation(HelpdeskConversation $conversation): View
    {
        return view('chat.index', [
            'conversation' => $conversation->load('messages'),
            'conversations' => Auth::user()->helpdeskConversations()->latest('updated_at')->latest('id')->get(),
        ]);
    }
}
