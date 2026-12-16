<?php

namespace App\Http\Controllers;

use App\Models\ApplicationStatusHistory;
use App\Models\LetterApplication;
use App\Models\LetterDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SignedLetterController extends Controller
{
    // Tanpa rule "mimes" dan facade Storage: keduanya butuh ekstensi fileinfo yang tidak ada di XAMPP ini.
    private const SIGNATURES = [
        'pdf' => ["%PDF-", 'application/pdf'],
        'png' => ["\x89PNG", 'image/png'],
        'jpg' => ["\xFF\xD8\xFF", 'image/jpeg'],
    ];

    public function store(Request $request, LetterApplication $application): RedirectResponse
    {
        $this->authorizeAccess($request, $application);
        abort_unless($application->status === 'approved', 403, 'Surat bertanda tangan hanya untuk permohonan yang disetujui.');

        $type = null;
        $request->validate([
            'signed_letter' => ['required', 'file', 'max:5120', function ($attribute, $file, $fail) use (&$type) {
                $type = $this->detectType($file->getRealPath());
                if ($type === null) {
                    $fail(__('messages.signed_file_type'));
                }
            }],
        ], [
            'signed_letter.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $file = $request->file('signed_letter');
        $storagePath = 'signed-letters/'.$application->id.'/'.Str::random(40).'.'.$type;
        $target = storage_path('app/'.$storagePath);
        File::ensureDirectoryExists(dirname($target));
        // copy, bukan $file->move(): folder di OneDrive bertanda read-only sehingga move() menolaknya.
        abort_unless(File::copy($file->getRealPath(), $target), 500, 'File gagal disimpan.');

        $byCoordinator = $request->user()->isCoordinator();
        DB::transaction(function () use ($application, $request, $file, $storagePath, $type, $byCoordinator) {
            $application->documents()->create([
                'uploaded_by_user_id' => $request->user()->id,
                'document_kind' => 'issued_letter',
                'original_filename' => $file->getClientOriginalName(),
                'storage_path' => $storagePath,
                'mime_type' => self::SIGNATURES[$type][1],
                'file_size_bytes' => $file->getSize(),
                // Unggahan koordinator tidak perlu diverifikasi lagi.
                'review_status' => $byCoordinator ? 'approved' : 'pending',
                'reviewed_by_user_id' => $byCoordinator ? $request->user()->id : null,
                'reviewed_at' => $byCoordinator ? now() : null,
            ]);
            $this->logHistory($application, $request, $byCoordinator ? 'file_verified' : 'file_uploaded', $byCoordinator
                ? 'Diunggah & diverifikasi koordinator: '.$file->getClientOriginalName()
                : 'Surat bertanda tangan diunggah: '.$file->getClientOriginalName());
        });

        return redirect()->route('applications.show', $application)->with('success', __($byCoordinator ? 'messages.signed_uploaded_verified' : 'messages.signed_uploaded_pending'));
    }

    public function show(Request $request, LetterApplication $application, LetterDocument $document): BinaryFileResponse
    {
        $this->authorizeAccess($request, $application);
        abort_unless($document->document_kind === 'issued_letter', 404);

        $path = storage_path('app/'.$document->storage_path);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => $document->mime_type])
            ->setContentDisposition('inline', $document->original_filename, Str::ascii(preg_replace('/[^\w.\- ]/', '_', $document->original_filename)));
    }

    public function destroy(Request $request, LetterApplication $application, LetterDocument $document): RedirectResponse
    {
        $this->authorizeAccess($request, $application);
        abort_unless($document->document_kind === 'issued_letter', 404);
        abort_unless($document->canBeDeletedBy($request->user()), 403);

        @unlink(storage_path('app/'.$document->storage_path));
        $document->delete();

        return redirect()->route('applications.show', $application)->with('success', __('messages.signed_deleted'));
    }

    public function review(Request $request, LetterApplication $application, LetterDocument $document): RedirectResponse
    {
        abort_unless($document->document_kind === 'issued_letter', 404);
        abort_unless($document->review_status === 'pending', 422, 'File ini sudah diverifikasi.');

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ], [
            'review_note.required_if' => __('messages.review_note_required'),
        ]);

        DB::transaction(function () use ($application, $request, $document, $validated) {
            $document->update([
                'review_status' => $validated['decision'],
                'review_note' => $validated['review_note'] ?? null,
                'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            $this->logHistory(
                $application,
                $request,
                $validated['decision'] === 'approved' ? 'file_verified' : 'file_rejected',
                $validated['review_note'] ?? 'Surat bertanda tangan sah: '.$document->original_filename
            );
        });

        return redirect()->route('applications.show', $application)->with('success', __($validated['decision'] === 'approved' ? 'messages.signed_verified' : 'messages.signed_rejected'));
    }

    private function logHistory(LetterApplication $application, Request $request, string $event, string $note): void
    {
        ApplicationStatusHistory::create([
            'application_id' => $application->id,
            'changed_by_user_id' => $request->user()->id,
            'old_status' => null,
            'new_status' => $event,
            'note' => $note,
            'changed_at' => now(),
        ]);
    }

    private function authorizeAccess(Request $request, LetterApplication $application): void
    {
        abort_unless(
            $request->user()->isCoordinator() || $application->student_id === $request->user()->student?->id,
            403
        );
    }

    private function detectType(string $path): ?string
    {
        $head = (string) file_get_contents($path, false, null, 0, 8);
        foreach (self::SIGNATURES as $type => [$magic]) {
            if (str_starts_with($head, $magic)) {
                return $type;
            }
        }

        return null;
    }
}
