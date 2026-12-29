<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('processed_documents', function (Blueprint $table) {
            $table->foreignId('ticket_id')
                ->nullable()
                ->after('helpdesk_conversation_id')
                ->constrained()
                ->nullOnDelete();

            $table->index(['ticket_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('processed_documents', function (Blueprint $table) {
            $table->dropIndex(['ticket_id', 'created_at']);
            $table->dropConstrainedForeignId('ticket_id');
        });
    }
};
