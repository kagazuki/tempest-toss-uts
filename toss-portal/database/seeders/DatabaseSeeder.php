<?php

namespace Database\Seeders;

use App\Models\Approval;
use App\Models\ApplicationStatusHistory;
use App\Models\LetterApplication;
use App\Models\LetterType;
use App\Models\StudyProgram;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $programInformatika = StudyProgram::updateOrCreate(
            ['program_code' => 'IF-JKT'],
            [
                'program_name' => 'S1 Informatika - Kampus Jakarta',
                'faculty_name' => 'Fakultas Informatika',
                'campus_name' => 'Jakarta',
            ]
        );

        StudyProgram::updateOrCreate(
            ['program_code' => 'SI-BDG'],
            [
                'program_name' => 'S1 Sistem Informasi - Kampus Bandung',
                'faculty_name' => 'Fakultas Rekayasa Industri',
                'campus_name' => 'Bandung',
            ]
        );

        // 1. Akun Mahasiswa Resmi
        $studentUser = User::updateOrCreate(
            ['email' => 'aryapertamax@student.tempest.ac.id'],
            [
                'full_name' => 'Arya Pertamax',
                'phone_number' => '081234567890',
                'password' => Hash::make('password'),
                'role' => 'student',
                'is_active' => true,
            ]
        );

        $student = Student::updateOrCreate(
            ['user_id' => $studentUser->id],
            [
                'study_program_id' => $programInformatika->id,
                'student_number' => '1301213045',
                'academic_status' => 'active',
                'enrollment_year' => 2021,
            ]
        );

        // 2. Akun Koordinator Layanan Akademik
        $coordinatorUser = User::updateOrCreate(
            ['email' => 'nguyenn@tempest.ac.id'],
            [
                'full_name' => 'Dr. Ir. Nguyenn, M.T.',
                'phone_number' => '081198765432',
                'staff_number' => '198703152015041001',
                'password' => Hash::make('password'),
                'role' => 'coordinator',
                'is_active' => true,
            ]
        );

        // 3. Akun Administrator Sistem
        $adminUser = User::updateOrCreate(
            ['email' => 'admin.layanan@tempest.ac.id'],
            [
                'full_name' => 'Bambang Widodoh, S.Kom.',
                'phone_number' => '081387654321',
                'staff_number' => '199201102019031002',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // Layanan Surat Resmi
        $letterTypesData = [
            ['course', 'Surat Pengantar Perkuliahan', 'Surat pengantar resmi untuk kegiatan perkuliahan, kunjungan studi, atau praktikum lapangan.'],
            ['active', 'Surat Keterangan Aktif Kuliah', 'Surat keterangan resmi status aktif sebagai mahasiswa untuk keperluan beasiswa, asuransi, atau instansi luar.'],
            ['research', 'Surat Pengantar Penelitian / TA', 'Surat izin pengantar survei, wawancara, dan pengambilan data Tugas Akhir / Skripsi.'],
            ['internship', 'Surat Pengantar Kerja Praktik / Magang', 'Surat permohonan pengantar pelaksanaan magang industri dan Kerja Praktik (KP).'],
            ['dispensation', 'Surat Dispensasi Akademik', 'Permohonan dispensasi kehadiran perkuliahan untuk kegiatan perlombaan atau penugasan resmi universitas.'],
            ['scholarship', 'Surat Rekomendasi Beasiswa', 'Surat rekomendasi akademik dari fakultas untuk pengajuan beasiswa internal maupun eksternal.'],
            ['good_conduct', 'Surat Keterangan Berkelakuan Baik', 'Surat pernyataan resmi tidak sedang dalam sanksi akademik atau pelanggaran kode etik.'],
            ['competition', 'Surat Tugas Delegasi Kompetisi', 'Surat penugasan resmi mewakili universitas dalam kompetisi ilmiah, riset, atau olahraga.'],
        ];

        $letterTypes = [];
        foreach ($letterTypesData as [$code, $name, $description]) {
            $letterTypes[$code] = LetterType::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'description' => $description, 'is_active' => true]
            );
        }

        // Data Permohonan Riil Mahasiswa
        // Permohonan 1: Magang di PT Telkom Indonesia (Disetujui)
        $app1 = LetterApplication::updateOrCreate(
            ['application_number' => 'APP-2026-1101-001'],
            [
                'student_id' => $student->id,
                'letter_type_id' => $letterTypes['internship']->id,
                'document_language' => 'id',
                'status' => 'approved',
                'submitted_at' => now()->subDays(5),
            ]
        );

        DB::table('internship_letter_details')->updateOrInsert(
            ['application_id' => $app1->id],
            [
                'company_name' => 'PT Telkom Indonesia (Persero) Tbk',
                'position_name' => 'Software Engineer Intern - Divisi Digital Service',
                'start_date' => '2026-12-01',
                'end_date' => '2027-02-28',
                'purpose_description' => 'Pengajuan surat pengantar magang industri untuk pemenuhan kurikulum Kerja Praktik (KP) Program Studi S1 Informatika.',
            ]
        );

        ApplicationStatusHistory::updateOrCreate(
            ['application_id' => $app1->id, 'new_status' => 'approved'],
            [
                'changed_by_user_id' => $coordinatorUser->id,
                'old_status' => 'waiting',
                'note' => 'Dokumen permohonan telah diverifikasi lengkap dan memenuhi prasyarat SKS Kerja Praktik. Surat pengantar telah diterbitkan.',
                'changed_at' => now()->subDays(4),
            ]
        );

        Approval::updateOrCreate(
            ['application_id' => $app1->id, 'approver_user_id' => $coordinatorUser->id],
            [
                'decision' => 'approved',
                'note' => 'Disetujui. Dokumen pengantar magang resmi siap diunduh.',
                'decided_at' => now()->subDays(4),
            ]
        );

        // Permohonan 2: Keterangan Aktif (Sedang Menunggu Review)
        $app2 = LetterApplication::updateOrCreate(
            ['application_number' => 'APP-2026-1106-002'],
            [
                'student_id' => $student->id,
                'letter_type_id' => $letterTypes['active']->id,
                'document_language' => 'id',
                'status' => 'waiting',
                'submitted_at' => now()->subHours(8),
            ]
        );

        DB::table('active_letter_details')->updateOrInsert(
            ['application_id' => $app2->id],
            [
                'purpose' => 'Persyaratan Pendaftaran Beasiswa Unggulan Prestasi 2026',
                'purpose_description' => 'Diperlukan untuk kelengkapan administrasi berkas beasiswa semester gasal tahun akademik 2026/2027.',
            ]
        );

        ApplicationStatusHistory::updateOrCreate(
            ['application_id' => $app2->id, 'new_status' => 'waiting'],
            [
                'changed_by_user_id' => $studentUser->id,
                'old_status' => null,
                'note' => 'Permohonan berhasil diajukan oleh mahasiswa dan sedang menunggu antrean verifikasi fakultas.',
                'changed_at' => now()->subHours(8),
            ]
        );

        // Permohonan 3: Pengantar Penelitian / TA (Disetujui)
        $app3 = LetterApplication::updateOrCreate(
            ['application_number' => 'APP-2026-1107-003'],
            [
                'student_id' => $student->id,
                'letter_type_id' => $letterTypes['research']->id,
                'document_language' => 'id',
                'status' => 'approved',
                'submitted_at' => now()->subDays(2),
            ]
        );

        DB::table('research_letter_details')->updateOrInsert(
            ['application_id' => $app3->id],
            [
                'research_type' => 'Tugas Akhir / Skripsi',
                'research_title' => 'Rancang Bangun Sistem Layanan Terpadu Akademik Berbasis Single Sign-On',
                'institution_name' => 'Direktorat Sistem Teknologi Informasi Kampus',
                'purpose_description' => 'Pengambilan data observasi dan survei kebutuhan pengguna untuk penyusunan laporan Tugas Akhir.',
            ]
        );

        ApplicationStatusHistory::updateOrCreate(
            ['application_id' => $app3->id, 'new_status' => 'approved'],
            [
                'changed_by_user_id' => $coordinatorUser->id,
                'old_status' => 'waiting',
                'note' => 'Disetujui. Surat pengantar penelitian resmi telah ditandatangani koordinator akademik.',
                'changed_at' => now()->subDay(),
            ]
        );

        Approval::updateOrCreate(
            ['application_id' => $app3->id, 'approver_user_id' => $coordinatorUser->id],
            [
                'decision' => 'approved',
                'note' => 'Disetujui untuk izin penelitian Tugas Akhir.',
                'decided_at' => now()->subDay(),
            ]
        );
    }
}
