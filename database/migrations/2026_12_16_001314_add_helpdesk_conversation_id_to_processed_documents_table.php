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
            $table->foreignId('helpdesk_conversation_id')
                ->nullable()
                ->after('user_id')
                ->constrained()
                ->nullOnDelete();

            $table->index(['helpdesk_conversation_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('processed_documents', function (Blueprint $table) {
            $table->dropIndex(['helpdesk_conversation_id', 'created_at']);
            $table->dropConstrainedForeignId('helpdesk_conversation_id');
        });
    }
};
