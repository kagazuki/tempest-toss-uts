<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $perihal }} - {{ $application->application_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.8cm 2.2cm 2.5cm 2.2cm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.45;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .header-table td {
            vertical-align: top;
            border: none;
            padding: 0;
        }
        .univ-logo {
            width: 42px;
            height: 42px;
            background-color: #b91c1c;
            border-radius: 9px 9px 9px 3px;
            color: #ffffff;
            font-size: 24px;
            font-weight: bold;
            font-family: Georgia, serif;
            text-align: center;
            line-height: 42px;
            display: inline-block;
        }
        .univ-name {
            font-size: 18px;
            font-weight: 800;
            color: #111827;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }
        .univ-sub {
            font-size: 11px;
            font-weight: 700;
            color: #b91c1c;
            letter-spacing: 2px;
            margin-top: 2px;
        }
        .meta-table {
            margin-top: 25px;
            font-size: 10.5pt;
        }
        .meta-table td {
            padding: 2px 0;
            border: none;
            vertical-align: top;
        }
        .meta-label {
            width: 85px;
        }
        .meta-sep {
            width: 15px;
            text-align: center;
        }
        .recipient-block {
            margin-top: 22px;
            font-size: 10.5pt;
            line-height: 1.35;
        }
        .body-text {
            margin-top: 18px;
            text-align: justify;
            font-size: 10.5pt;
            line-height: 1.5;
        }
        .student-table {
            width: 100%;
            margin: 16px 0;
            border: 1px solid #9ca3af;
            font-size: 9.5pt;
        }
        .student-table th {
            background-color: #f3f4f6;
            color: #111827;
            border: 1px solid #9ca3af;
            padding: 6px 8px;
            text-align: center;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 8.5pt;
            letter-spacing: 0.5px;
        }
        .student-table td {
            border: 1px solid #9ca3af;
            padding: 6px 8px;
            color: #1f2937;
        }
        .signature-section {
            margin-top: 0;
            page-break-inside: avoid;
            font-size: 10.5pt;
        }
        .qr-card {
            display: inline-block;
            border: 1px solid #d1d5db;
            background: #fafafa;
            border-radius: 8px;
            padding: 6px 10px;
            margin: 4px 0;
            text-align: center;
        }
        .qr-placeholder {
            width: 72px;
            height: 72px;
            margin: 0 auto;
            border: 2px solid #b91c1c;
            background-color: #ffffff;
            position: relative;
            padding: 4px;
            box-sizing: border-box;
        }
        .qr-box {
            width: 100%;
            height: 100%;
            background: repeating-linear-gradient(0deg, #111827, #111827 2px, #ffffff 2px, #ffffff 4px),
                        repeating-linear-gradient(90deg, #111827, #111827 2px, #ffffff 2px, #ffffff 4px);
            background-blend-mode: difference;
        }
        .footer-banner {
            position: fixed;
            bottom: -2.5cm;
            left: -2.2cm;
            right: -2.2cm;
            height: 1.8cm;
            background: #b91c1c;
            border-top: 4px solid #7f1d1d;
            color: #ffffff;
            text-align: center;
            padding-top: 8px;
            font-size: 8pt;
            line-height: 1.3;
        }
        .footer-contact {
            position: fixed;
            bottom: -0.25cm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8pt;
            color: #6b7280;
        }
        .manual-signature-space {
            height: 1.9cm;
            width: 6cm;
            padding-top: 0.7cm;
            text-align: center;
            font-size: 7.5pt;
            color: #d1d5db;
        }
        .qr-grid {
            width: auto;
            border: 3px solid #ffffff;
            outline: 1px solid #111827;
        }
        .qr-grid td {
            width: 6px;
            height: 6px;
            padding: 0;
            border: 0;
            font-size: 0;
            line-height: 0;
        }
        .qr-grid td.on { background: #111827; }
        .verified-text {
            font-size: 7.5pt;
            color: #6b7280;
            margin-top: 4px;
        }
    </style>
</head>
<body>

    <!-- Header / Kop Surat (Tempest University) -->
    <table class="header-table">
        <tr>
            <td style="width: 50%;">
                <!-- Kolom Kiri: Penyeimbang tata letak surat resmi -->
            </td>
            <td style="width: 50%; text-align: right;">
                <table style="display: inline-table; width: auto; text-align: left;">
                    <tr>
                        <td style="vertical-align: middle; padding-right: 10px; border: 0;">
                            <div class="univ-logo">T</div>
                        </td>
                        <td style="vertical-align: middle; border: 0;">
                            <div class="univ-name">Tempest</div>
                            <div class="univ-sub">UNIVERSITY</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Metadata Surat -->
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nomor</td>
            <td class="meta-sep">:</td>
            <td><strong>{{ $nomor_surat }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Lampiran</td>
            <td class="meta-sep">:</td>
            <td>-</td>
        </tr>
        <tr>
            <td class="meta-label">Perihal</td>
            <td class="meta-sep">:</td>
            <td><strong>{{ $perihal }}</strong></td>
        </tr>
    </table>

    <!-- Penerima Surat -->
    <div class="recipient-block">
        Kepada Yth,<br>
        <strong>{{ $recipient_title }}</strong><br>
        {{ $recipient_company }}<br>
        {{ $recipient_address }}
    </div>

    <!-- Paragraf Pembuka -->
    <div class="body-text">
        Pertama-tama kami sampaikan salam sejahtera, semoga Bapak/Ibu beserta Perusahaan/Institusi yang Bapak/Ibu pimpin senantiasa ada dalam lindungan Tuhan Yang Maha Esa, Amin YRA.
    </div>

    <div class="body-text" style="margin-top: 10px;">
        Disampaikan bahwa <strong>{{ $application->student?->studyProgram?->program_name ?? 'Program Studi S1 Informatika - Kampus Jakarta' }}</strong> adalah salah satu program studi yang berada di bawah {{ $application->student?->studyProgram?->faculty_name ?? 'Fakultas Informatika' }}, Tempest University.
    </div>

    <!-- Paragraf Konteks Layanan -->
    <div class="body-text" style="margin-top: 10px;">
        {{ $context_paragraph }}
    </div>

    <!-- Tabel Identitas Mahasiswa -->
    <table class="student-table">
        <thead>
            <tr>
                <th style="width: 35px;">NO</th>
                <th style="width: 105px;">NIM</th>
                <th>NAMA</th>
                <th>PRODI</th>
                <th>FAKULTAS</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align: center;">1</td>
                <td style="text-align: center; font-weight: 600;">{{ $application->student?->student_number ?? '1301213045' }}</td>
                <td style="font-weight: 600;">{{ $application->student?->user?->full_name ?? 'Arya Pertamax' }}</td>
                <td>{{ $application->student?->studyProgram?->program_name ?? 'S1 Informatika - Kampus Jakarta' }}</td>
                <td>{{ $application->student?->studyProgram?->faculty_name ?? 'Fakultas Informatika' }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Detail Durasi / Pelaksanaan Khusus -->
    @if(!empty($extra_detail))
        <div class="body-text" style="margin-top: 10px;">
            {!! $extra_detail !!}
        </div>
    @endif

    <div class="signature-section">
    <div class="body-text" style="margin-top: 10px;">
        Demikian surat permohonan ini kami sampaikan. Atas perhatian, perkenan, dan kerja samanya kami ucapkan terima kasih.
    </div>

        <table style="width: 100%; margin-top: 14px;">
            <tr>
                <td style="width: 40%;"></td>
                <td style="width: 60%;">
                    <div>Jakarta, {{ $approval_date }}</div>
                    <div style="font-weight: 600; margin-bottom: 8px;">
                        Wakil Direktur Akademik, Kemahasiswaan & Kerjasama<br>
                        Tempest University
                    </div>

                    @if($version === 'manual')
                    <div class="manual-signature-space">Tanda tangan &amp; cap</div>
                    @else
                    <div class="qr-card">
                        <table style="border: 0; width: auto; margin: 0 auto;">
                            <tr>
                                <td style="border: 0; vertical-align: middle; padding-right: 8px;">
                                    @php
                                        $bits = '';
                                        foreach (str_split(md5($application->application_number)) as $hex) {
                                            $bits .= str_pad(decbin(hexdec($hex)), 4, '0', STR_PAD_LEFT);
                                        }
                                        $isFinder = fn ($r, $c) => ($r < 3 && $c < 3) || ($r < 3 && $c > 5) || ($r > 5 && $c < 3);
                                    @endphp
                                    <table class="qr-grid">
                                        @for($r = 0; $r < 9; $r++)
                                            <tr>
                                                @for($c = 0; $c < 9; $c++)
                                                    <td class="{{ $isFinder($r, $c) || $bits[$r * 9 + $c] === '1' ? 'on' : '' }}"></td>
                                                @endfor
                                            </tr>
                                        @endfor
                                    </table>
                                </td>
                                <td style="border: 0; vertical-align: middle; text-align: left;">
                                    <div style="font-size: 8pt; font-weight: bold; color: #111827;">TERVERIFIKASI SAH</div>
                                    <div style="font-size: 7.5pt; color: #4b5563;">{{ $application->application_number }}</div>
                                    <div style="font-size: 7pt; color: #6b7280;">Sistem Terpadu Tempest University</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                    @endif

                    <div style="font-weight: 700; text-decoration: underline; margin-top: 4px;">
                        {{ $signer_name }}
                    </div>
                    <div style="font-size: 9.5pt; color: #374151;">
                        NIP. {{ $signer_nip }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Footer Institusi (Curved Red Graphic Accent) -->
    <div class="footer-contact">
        Gedung Pusat Layanan Terpadu Tempest University · Kampus Jakarta · Telp: (021) 8370-5555 · Email: layanan@tempest.ac.id<br>
        <strong>www.tempest.ac.id</strong>
    </div>

    <div class="footer-banner">
        <strong>TEMPEST UNIVERSITY</strong> &bull; INTEGRATED STUDENT & ACADEMIC SERVICES
    </div>

</body>
</html>

