<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_documents', function (Blueprint $table) {
            $table->enum('review_status', ['pending', 'approved', 'rejected'])->default('pending')->after('file_size_bytes');
            $table->text('review_note')->nullable()->after('review_status');
            $table->foreignId('reviewed_by_user_id')->nullable()->after('review_note')->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by_user_id');
            $table->index(['document_kind', 'review_status']);
        });
    }

    public function down(): void
    {
        Schema::table('letter_documents', function (Blueprint $table) {
            $table->dropIndex(['document_kind', 'review_status']);
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropColumn(['review_status', 'review_note', 'reviewed_at']);
        });
    }
};
