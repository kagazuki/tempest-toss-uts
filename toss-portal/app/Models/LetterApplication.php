<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterApplication extends Model
{
    protected $fillable = [
        'application_number',
        'student_id',
        'letter_type_id',
        'document_language',
        'status',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class, 'application_id')->orderByDesc('changed_at');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'application_id')->orderByDesc('created_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LetterDocument::class, 'application_id');
    }

    /**
     * Riwayat (terbaru dulu) dengan warna tiap tahap: done = sudah dilewati, failed = ditolak, pending = sedang ditunggu.
     */
    public function timeline()
    {
        $pendingUploads = $this->signedLetters()->where('review_status', 'pending')->count();

        return $this->statusHistory->each(function (ApplicationStatusHistory $item) use (&$pendingUploads) {
            $item->tone = match ($item->new_status) {
                'rejected', 'cancelled', 'file_rejected' => 'failed',
                'waiting' => $this->status === 'waiting' ? 'pending' : 'done',
                // Upload terbaru sebanyak file yang belum diperiksa masih menunggu.
                'file_uploaded' => $pendingUploads-- > 0 ? 'pending' : 'done',
                default => 'done',
            };
            $item->label = $item->new_status === 'waiting' && $item->tone === 'done'
                ? __('messages.history_submitted')
                : __('messages.status_'.$item->new_status);
        });
    }

    public function signedLetters(): HasMany
    {
        return $this->documents()->where('document_kind', 'issued_letter')->latest('uploaded_at');
    }
}
