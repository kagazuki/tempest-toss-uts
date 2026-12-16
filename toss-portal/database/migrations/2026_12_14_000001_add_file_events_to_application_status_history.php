<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE application_status_history MODIFY new_status ENUM('waiting', 'approved', 'rejected', 'cancelled', 'file_uploaded', 'file_verified', 'file_rejected') NOT NULL");

        // Isi riwayat untuk file yang sudah diunggah sebelum migrasi ini.
        foreach (DB::table('letter_documents')->where('document_kind', 'issued_letter')->get() as $document) {
            $uploaderIsReviewer = $document->reviewed_by_user_id && $document->reviewed_by_user_id === $document->uploaded_by_user_id;
            if (! $uploaderIsReviewer) {
                DB::table('application_status_history')->insert([
                    'application_id' => $document->application_id,
                    'changed_by_user_id' => $document->uploaded_by_user_id,
                    'new_status' => 'file_uploaded',
                    'note' => 'Surat bertanda tangan diunggah: '.$document->original_filename,
                    'changed_at' => $document->uploaded_at,
                ]);
            }
            if ($document->review_status !== 'pending') {
                DB::table('application_status_history')->insert([
                    'application_id' => $document->application_id,
                    'changed_by_user_id' => $document->reviewed_by_user_id,
                    'new_status' => $document->review_status === 'approved' ? 'file_verified' : 'file_rejected',
                    'note' => $document->review_note ?? ($uploaderIsReviewer ? 'Diunggah & diverifikasi koordinator: '.$document->original_filename : null),
                    'changed_at' => $document->reviewed_at ?? $document->uploaded_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('application_status_history')->whereIn('new_status', ['file_uploaded', 'file_verified', 'file_rejected'])->delete();
        DB::statement("ALTER TABLE application_status_history MODIFY new_status ENUM('waiting', 'approved', 'rejected', 'cancelled') NOT NULL");
    }
};
