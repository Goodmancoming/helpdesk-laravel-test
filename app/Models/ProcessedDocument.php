<?php

namespace App\Models;

use Database\Factories\ProcessedDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'helpdesk_conversation_id', 'ticket_id', 'original_name', 'path', 'mime_type', 'status', 'analysis', 'error', 'review_status', 'reviewed_by_id', 'reviewed_at', 'staff_review_note'])]
class ProcessedDocument extends Model
{
    /** @use HasFactory<ProcessedDocumentFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(HelpdeskConversation::class, 'helpdesk_conversation_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }
}
