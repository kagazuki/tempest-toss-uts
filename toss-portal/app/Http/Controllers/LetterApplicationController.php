<?php

namespace App\Http\Controllers;

use App\Models\ApplicationStatusHistory;
use App\Models\Approval;
use App\Models\LetterApplication;
use App\Models\LetterType;
use App\Notifications\LetterApplicationStatusNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LetterApplicationController extends Controller
{
    private const DETAIL_FIELDS = [
        'course' => ['course_code', 'course_name', 'class_name', 'semester', 'purpose_description'],
        'active' => ['purpose', 'purpose_description'],
        'research' => ['research_type', 'research_title', 'institution_name', 'purpose_description'],
        'internship' => ['company_name', 'position_name', 'start_date', 'end_date', 'purpose_description'],
        'dispensation' => ['purpose', 'event_name', 'start_date', 'end_date', 'purpose_description'],
        'scholarship' => ['scholarship_name', 'provider_name', 'scholarship_period', 'purpose_description'],
        'good_conduct' => ['purpose', 'purpose_description'],
        'competition' => ['competition_name', 'organizer_name', 'competition_level', 'start_date', 'end_date', 'purpose_description'],
    ];

    private const DETAIL_TABLES = [
        'course' => 'course_letter_details',
        'active' => 'active_letter_details',
        'research' => 'research_letter_details',
        'internship' => 'internship_letter_details',
        'dispensation' => 'dispensation_letter_details',
        'scholarship' => 'scholarship_letter_details',
        'good_conduct' => 'good_conduct_letter_details',
        'competition' => 'competition_letter_details',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $pendingSigned = fn ($documents) => $documents->where('document_kind', 'issued_letter')->where('review_status', 'pending');
        $query = LetterApplication::with(['letterType', 'student.user'])
            ->withCount(['documents as pending_signed_count' => $pendingSigned]);
        if ($request->query('signed') === 'pending') {
            $query->whereHas('documents', $pendingSigned);
        }
        if ($request->user()->role === 'student') {
            $query->where('student_id', $request->user()->student?->id ?? 0);
        }
        if ($request->filled('status') && in_array($request->status, ['waiting', 'approved', 'rejected', 'cancelled'], true)) {
            $query->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('application_number', 'like', $term)
                    ->orWhereHas('letterType', fn ($type) => $type->where('name', 'like', $term))
                    ->orWhereHas('student.user', fn ($user) => $user->where('full_name', 'like', $term));
            });
        }

        // Antrean koordinator dikerjakan dari yang paling lama menunggu.
        $isQueue = $request->user()->isCoordinator() && $request->query('status') === 'waiting';
        $applications = $query->orderBy('submitted_at', $isQueue ? 'asc' : 'desc')->paginate(10)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($applications);
        }

        return view('applications.index', [
            'applications' => $applications,
            'letterTypes' => LetterType::where('is_active', true)->orderBy('name')->get(),
            'tabCounts' => $request->user()->isCoordinator() ? [
                'waiting' => LetterApplication::where('status', 'waiting')->count(),
                'signed' => LetterApplication::whereHas('documents', $pendingSigned)->count(),
                'approved' => LetterApplication::where('status', 'approved')->count(),
                'rejected' => LetterApplication::where('status', 'rejected')->count(),
                'all' => LetterApplication::count(),
            ] : [],
        ]);
    }

    public function create(Request $request, LetterType $letterType): View
    {
        abort_unless($request->user()->role === 'student', 403);
        abort_unless($request->user()->student?->academic_status === 'active', 403, __('messages.active_student_only'));
        abort_unless($letterType->is_active && isset(self::DETAIL_FIELDS[$letterType->code]), 404);

        return view('applications.create', compact('letterType'));
    }

    public function store(Request $request, LetterType $letterType): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        abort_unless($request->user()->student?->academic_status === 'active', 403, __('messages.active_student_only'));
        abort_unless($letterType->is_active && isset(self::DETAIL_FIELDS[$letterType->code]), 404);

        $validated = $request->validate($this->rulesFor($letterType->code));
        $details = collect(self::DETAIL_FIELDS[$letterType->code])
            ->mapWithKeys(fn ($field) => [$field => $validated[$field] ?? null])
            ->all();

        $application = DB::transaction(function () use ($request, $letterType, $details, $validated) {
            $application = LetterApplication::create([
                'application_number' => 'CS-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'student_id' => $request->user()->student->id,
                'letter_type_id' => $letterType->id,
                'document_language' => $validated['document_language'],
                'status' => 'waiting',
                'submitted_at' => now(),
            ]);
            DB::table(self::DETAIL_TABLES[$letterType->code])->insert([
                'application_id' => $application->id,
                ...$details,
            ]);

            ApplicationStatusHistory::create([
                'application_id' => $application->id,
                'changed_by_user_id' => $request->user()->id,
                'new_status' => 'waiting',
                'note' => 'Permohonan dibuat.',
                'changed_at' => now(),
            ]);

            return $application;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Permohonan surat berhasil dikirim.',
                'data' => $application->load('letterType'),
            ], 201);
        }

        return redirect()->route('applications.show', $application)->with('success', __('messages.application_created'));
    }

    public function show(Request $request, LetterApplication $application): View|JsonResponse
    {
        $this->authorizeApplication($request, $application);
        $application->load(['letterType', 'student.user', 'student.studyProgram', 'statusHistory.changedBy', 'approvals.approver', 'signedLetters.uploader', 'signedLetters.reviewer']);
        $details = DB::table(self::DETAIL_TABLES[$application->letterType->code])
            ->where('application_id', $application->id)
            ->first();
        $application->setAttribute(
            'letter_details',
            $details ? collect((array) $details)->except('application_id')->all() : []
        );

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'id' => $application->id,
                    'status' => $application->status,
                    'status_label' => __('messages.status_'.$application->status),
                    'history' => $application->timeline()->map(fn ($item) => [
                        'tone' => $item->tone,
                        'status_label' => $item->label,
                        'note' => $item->note,
                        'changed_at' => $item->changed_at->translatedFormat('d M Y, H:i'),
                        'changed_by' => $item->changedBy?->full_name ?? 'System',
                    ])->values(),
                ],
            ]);
        }

        return view('applications.show', compact('application'));
    }

    public function downloadPdf(Request $request, LetterApplication $application): Response
    {
        $this->authorizeApplication($request, $application);
        abort_unless($application->status === 'approved', 403, 'Berkas PDF resmi hanya tersedia untuk permohonan yang telah disetujui.');

        $application->load(['letterType', 'student.user', 'student.studyProgram', 'approvals.approver', 'statusHistory.changedBy']);

        $details = (array) (DB::table(self::DETAIL_TABLES[$application->letterType->code])
            ->where('application_id', $application->id)
            ->first() ?? []);

        $perihalMap = [
            'internship' => 'Permohonan bantuan tempat magang/kerja praktek',
            'active' => 'Surat Keterangan Mahasiswa Aktif Kuliah',
            'research' => 'Permohonan Izin Penelitian Tugas Akhir / Skripsi',
            'course' => 'Permohonan Izin Kunjungan & Studi Perkuliahan',
            'dispensation' => 'Permohonan Dispensasi Kehadiran Kuliah',
            'scholarship' => 'Surat Rekomendasi Pengajuan Beasiswa',
            'good_conduct' => 'Surat Keterangan Berkelakuan Baik',
            'competition' => 'Surat Tugas Delegasi Kompetisi Mahasiswa',
        ];
        $perihal = $perihalMap[$application->letterType->code] ?? ('Surat ' . $application->letterType->name);

        $nomorSurat = sprintf('%03d/AKD11/KJ-WD1/%s', $application->id, $application->submitted_at->format('Y'));

        // Data Penerima Surat
        $recipientTitle = 'Pimpinan / Kepala Instansi Terkait';
        $recipientCompany = 'di Tempat';
        $recipientAddress = '';

        if ($application->letterType->code === 'internship') {
            $recipientTitle = 'HRD / Human Resource Division';
            $recipientCompany = $details['company_name'] ?? 'Perusahaan Mitra';
            $recipientAddress = 'di Tempat';
        } elseif ($application->letterType->code === 'research') {
            $recipientTitle = 'Kepala / Koordinator Riset & Pengembangan';
            $recipientCompany = $details['institution_name'] ?? 'Instansi / Laboratorium Terkait';
            $recipientAddress = 'di Tempat';
        } elseif ($application->letterType->code === 'active') {
            $recipientTitle = 'Pihak yang Berkepentingan / Instansi Terkait';
            $recipientCompany = $details['purpose'] ?? 'Keperluan Administrasi Mahasiswa';
            $recipientAddress = 'di Tempat';
        } elseif ($application->letterType->code === 'competition') {
            $recipientTitle = 'Panitia Penyelenggara Kompetisi';
            $recipientCompany = $details['organizer_name'] ?? 'Panitia Pelaksana';
            $recipientAddress = 'di Tempat';
        }

        // Paragraf Konteks Layanan
        if ($application->letterType->code === 'internship') {
            $contextParagraph = 'Untuk menjaga Link and Match antara dunia pendidikan dan industri, di samping proses belajar mengajar di kelas dan kunjungan ke institusi/perusahaan/industri yang relevan, kami juga telah memprogramkan kegiatan magang. Program magang bertujuan untuk menghasilkan lulusan yang bukan hanya telah memiliki kompetensi akademik, namun juga memiliki wawasan praktis.' . "\n\n" . 'Sehubungan dengan hal di atas, dengan ini kami mohon kesediaan Bapak/Ibu untuk memberikan kesempatan kepada mahasiswa/i kami untuk dapat mengikuti program di institusi/perusahaan yang Bapak/Ibu pimpin, atas nama:';
        } elseif ($application->letterType->code === 'active') {
            $contextParagraph = 'Sehubungan dengan keperluan administrasi akademik mahasiswa, dengan ini Pimpinan Fakultas menerangkan dengan sebenarnya bahwa mahasiswa yang tercantum di bawah ini adalah benar mahasiswa aktif terdaftar pada semester ini di Tempest University, atas nama:';
        } elseif ($application->letterType->code === 'research') {
            $contextParagraph = 'Dalam rangka penyusunan Tugas Akhir / Skripsi sebagai syarat kelulusan program sarjana, mahasiswa kami diwajibkan melakukan penelitian, observasi lapangan, serta pengambilan data primer/sekunder. Sehubungan dengan hal tersebut, kami memohon kesediaan Bapak/Ibu untuk memberikan izin penelitian kepada mahasiswa kami, atas nama:';
        } else {
            $contextParagraph = 'Sehubungan dengan kebutuhan kegiatan akademik mahasiswa yang bersangkutan, dengan ini kami sampaikan permohonan penerbitan surat pengantar resmi bagi mahasiswa Tempest University, atas nama:';
        }

        // Detail Tambahan / Jadwal
        $extraDetail = '';
        if (!empty($details['start_date']) && !empty($details['end_date'])) {
            $startDate = Carbon::parse($details['start_date']);
            $endDate = Carbon::parse($details['end_date']);
            $days = $startDate->diffInDays($endDate) + 1;
            $extraDetail = sprintf(
                'Program ini kami rencanakan akan dilaksanakan selama %d hari, mulai tanggal %s hingga %s.',
                $days,
                $startDate->translatedFormat('d F Y'),
                $endDate->translatedFormat('d F Y')
            );
        } elseif ($application->letterType->code === 'research' && !empty($details['research_title'])) {
            $extraDetail = sprintf(
                'Rencana Judul Penelitian: <strong>"%s"</strong><br>Jenis Kegiatan: <strong>%s</strong>.',
                e($details['research_title']),
                e($details['research_type'] ?? 'Tugas Akhir')
            );
        } elseif ($application->letterType->code === 'active' && !empty($details['purpose'])) {
            $extraDetail = sprintf(
                'Surat keterangan ini diterbitkan khusus untuk keperluan: <strong>%s</strong>.',
                e($details['purpose'])
            );
        }

        $approval = $application->approvals->firstWhere('decision', 'approved');
        $signerName = $approval?->approver?->full_name ?? 'Dr. Ir. Nguyenn, M.T.';
        $signerNip = '198204152010121002';
        $approvalDate = ($approval?->decided_at ?? $application->updated_at ?? now())->translatedFormat('d F Y');
        $version = $request->query('version') === 'manual' ? 'manual' : 'digital';

        $pdf = Pdf::loadView('applications.pdf', [
            'application' => $application,
            'details' => $details,
            'perihal' => $perihal,
            'nomor_surat' => $nomorSurat,
            'recipient_title' => $recipientTitle,
            'recipient_company' => $recipientCompany,
            'recipient_address' => $recipientAddress,
            'context_paragraph' => $contextParagraph,
            'extra_detail' => $extraDetail,
            'signer_name' => $signerName,
            'signer_nip' => $signerNip,
            'approval_date' => $approvalDate,
            'version' => $version,
        ])->setPaper('a4', 'portrait');

        $filename = 'SURAT_' . strtoupper($application->letterType->code) . '_' . $application->application_number . '_' . strtoupper($version) . '.pdf';

        if ($request->query('stream')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    public function edit(Request $request, LetterApplication $application): View
    {
        $this->authorizeStudentApplication($request, $application);
        abort_unless($application->status === 'waiting', 403, 'Permohonan yang sudah diproses tidak dapat diubah.');
        $application->load('letterType');
        $details = DB::table(self::DETAIL_TABLES[$application->letterType->code])
            ->where('application_id', $application->id)
            ->first();
        $application->setAttribute(
            'letter_details',
            $details ? collect((array) $details)->except('application_id')->all() : []
        );

        return view('applications.edit', ['application' => $application]);
    }

    public function update(Request $request, LetterApplication $application): RedirectResponse|JsonResponse
    {
        $this->authorizeStudentApplication($request, $application);
        abort_unless($application->status === 'waiting', 403, 'Permohonan yang sudah diproses tidak dapat diubah.');

        $validated = $request->validate($this->rulesFor($application->letterType->code));
        $details = collect(self::DETAIL_FIELDS[$application->letterType->code])
            ->mapWithKeys(fn ($field) => [$field => $validated[$field] ?? null])
            ->all();
        DB::transaction(function () use ($application, $validated, $details) {
            $application->update(['document_language' => $validated['document_language']]);
            DB::table(self::DETAIL_TABLES[$application->letterType->code])
                ->where('application_id', $application->id)
                ->update($details);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Permohonan berhasil diperbarui.',
                'data' => $application->fresh()->load('letterType'),
            ]);
        }

        return redirect()->route('applications.show', $application)->with('success', __('messages.application_updated'));
    }

    public function destroy(Request $request, LetterApplication $application): RedirectResponse|JsonResponse
    {
        $this->authorizeStudentApplication($request, $application);
        abort_unless($application->status === 'waiting', 403, 'Hanya permohonan yang menunggu yang dapat dihapus.');
        $application->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Permohonan berhasil dihapus.']);
        }

        return redirect()->route('applications.index')->with('success', __('messages.application_deleted'));
    }

    public function review(Request $request, LetterApplication $application): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->isCoordinator(), 403);
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $application, $validated) {
            $lockedApplication = LetterApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);
            abort_unless($lockedApplication->status === 'waiting', 422, 'Permohonan ini sudah diproses.');

            $oldStatus = $lockedApplication->status;
            $lockedApplication->update(['status' => $validated['decision']]);
            Approval::create([
                'application_id' => $lockedApplication->id,
                'approver_user_id' => $request->user()->id,
                'decision' => $validated['decision'],
                'note' => $validated['note'],
                'decided_at' => now(),
            ]);
            ApplicationStatusHistory::create([
                'application_id' => $lockedApplication->id,
                'changed_by_user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $validated['decision'],
                'note' => $validated['note'],
                'changed_at' => now(),
            ]);
        });

        $application->refresh()->load(['letterType', 'student.user']);
        $application->student->user->notify(
            new LetterApplicationStatusNotification($application, $validated['note'])
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Keputusan permohonan telah disimpan.',
                'data' => $application->fresh(),
            ]);
        }

        return redirect()->route('applications.show', $application)->with('success', __('messages.decision_saved'));
    }

    private function authorizeApplication(Request $request, LetterApplication $application): void
    {
        abort_unless(
            $request->user()->role !== 'student'
            || $application->student_id === $request->user()->student?->id,
            403
        );
    }

    private function authorizeStudentApplication(Request $request, LetterApplication $application): void
    {
        abort_unless($request->user()->role === 'student', 403);
        abort_unless($application->student_id === $request->user()->student?->id, 404);
    }

    private function rulesFor(string $code): array
    {
        $required = match ($code) {
            'course' => ['course_code', 'course_name'],
            'active' => ['purpose'],
            'research' => ['research_type', 'research_title'],
            'internship' => ['company_name'],
            'dispensation' => ['purpose', 'start_date', 'end_date'],
            'scholarship' => ['scholarship_name'],
            'good_conduct' => ['purpose'],
            'competition' => ['competition_name'],
            default => [],
        };
        $maxLengths = [
            'course_code' => 30,
            'course_name' => 150,
            'class_name' => 50,
            'semester' => 30,
            'research_type' => 100,
            'research_title' => 255,
            'institution_name' => 200,
            'company_name' => 200,
            'position_name' => 150,
            'purpose' => 200,
            'event_name' => 200,
            'scholarship_name' => 200,
            'provider_name' => 200,
            'scholarship_period' => 100,
            'competition_name' => 200,
            'organizer_name' => 200,
            'competition_level' => 100,
        ];
        $rules = ['document_language' => ['required', 'in:id,en']];
        foreach (self::DETAIL_FIELDS[$code] as $field) {
            $rules[$field] = in_array($field, $required, true)
                ? ['required', 'string', 'max:'.($maxLengths[$field] ?? 255)]
                : ['nullable', 'string', 'max:'.($maxLengths[$field] ?? 255)];
            if (in_array($field, ['start_date', 'end_date'], true)) {
                $rules[$field] = in_array($field, $required, true) ? ['required', 'date'] : ['nullable', 'date'];
            }
            if ($field === 'purpose_description') {
                $rules[$field] = ['nullable', 'string', 'max:5000'];
            }
        }
        if (in_array('end_date', self::DETAIL_FIELDS[$code], true) && in_array('start_date', self::DETAIL_FIELDS[$code], true)) {
            $rules['end_date'][] = 'after_or_equal:start_date';
        }

        return $rules;
    }
}
