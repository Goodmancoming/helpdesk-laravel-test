<?php

namespace App\Models;

use Database\Factories\HelpdeskConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'title'])]
class HelpdeskConversation extends Model
{
    /** @use HasFactory<HelpdeskConversationFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(HelpdeskMessage::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProcessedDocument::class);
    }
}
