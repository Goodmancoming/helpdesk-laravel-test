<?php

namespace App\Models;

use Database\Factories\HelpdeskMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['helpdesk_conversation_id', 'role', 'content'])]
class HelpdeskMessage extends Model
{
    /** @use HasFactory<HelpdeskMessageFactory> */
    use HasFactory;

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(HelpdeskConversation::class, 'helpdesk_conversation_id');
    }
}
