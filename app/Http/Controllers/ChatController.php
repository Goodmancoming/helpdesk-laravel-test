<?php

namespace App\Http\Controllers;

use App\Models\HelpdeskConversation;
use App\Services\ChatbotAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class ChatController extends Controller
{
    public function index(): View
    {
        $conversation = Auth::user()->helpdeskConversations()->latest('updated_at')->first()
            ?? Auth::user()->helpdeskConversations()->create(['title' => 'Percakapan baru']);

        return view('chat.index', [
            'conversation' => $conversation->load('messages'),
        ]);
    }

    public function send(Request $request, HelpdeskConversation $conversation, ChatbotAgent $agent): JsonResponse
    {
        abort_unless($conversation->user_id === Auth::id(), 404);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $conversation->messages()->create([
            'role' => 'user',
            'content' => $validated['message'],
        ]);

        if ($conversation->title === 'Percakapan baru') {
            $conversation->update(['title' => mb_substr($validated['message'], 0, 80)]);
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
}
