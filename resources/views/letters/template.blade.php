<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letterRequest->letterType->name }} - {{ $letterRequest->letter_number }} | Surat RT/RW</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2cm 2.5cm 2cm 2.5cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #000;
        }
        .header {
            text-align: center;
            line-height: 1.2;
        }
        .header h3 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .header h2 {
            margin: 2px 0;
            font-size: 15pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .header p {
            margin: 4px 0 0 0;
            font-size: 10pt;
            font-style: italic;
        }
        .double-line {
            border: 0;
            border-top: 2px solid #000;
            border-bottom: 1px solid #000;
            height: 4px;
            margin: 12px 0 20px 0;
        }
        .title-box {
            text-align: center;
            margin-bottom: 24px;
        }
        .title-box .title {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            margin: 0;
        }
        .title-box .number {
            font-size: 11pt;
            margin-top: 4px;
        }
        .content {
            text-align: justify;
        }
        .content p {
            margin-bottom: 12px;
        }
        .template-body {
            white-space: pre-line;
        }
        .table-bio {
            width: 100%;
            margin: 10px 0 15px 15px;
            border-collapse: collapse;
        }
        .table-bio td {
            padding: 3px 0;
            vertical-align: top;
            font-size: 11pt;
        }
        .table-bio td.label {
            width: 140px;
        }
        .table-bio td.separator {
            width: 15px;
            text-align: center;
        }
        .purpose-box {
            margin: 10px 0 15px 15px;
            font-style: italic;
            font-weight: bold;
        }
        .signature-table {
            width: 100%;
            margin-top: 40px;
            border-collapse: collapse;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .signature-space {
            height: 75px;
        }
    </style>
</head>
<body>
    {{-- Kop Surat Resmi RT/RW --}}
    <div class="header">
        <h3>RUKUN TETANGGA {{ str_pad((string) ($letterRequest->user->rt ?? '01'), 2, '0', STR_PAD_LEFT) }} / RUKUN WARGA {{ str_pad((string) ($letterRequest->user->rw ?? '01'), 2, '0', STR_PAD_LEFT) }}</h3>
        <h2>KELURAHAN SEJAHTERA KECAMATAN MAKMUR</h2>
        <p>Sekretariat: Jl. Warga Rukun No. 123, Telp / HP: {{ $letterRequest->user->no_hp ?? '-' }}</p>
    </div>

    <div class="double-line"></div>

    {{-- Judul dan Nomor Surat --}}
    <div class="title-box">
        <div class="title">{{ $letterRequest->letterType->name }}</div>
        <div class="number">Nomor: {{ $letterRequest->letter_number ?? '-' }}</div>
    </div>

    {{-- Isi Surat --}}
    <div class="content">
        @php
            $letterDate = ($letterRequest->approved_at ?? now())->locale('id')->translatedFormat('j F Y');
            $templateReplacements = [
                '{{nama}}' => $letterRequest->user->name,
                '{{nik}}' => $letterRequest->user->nik ?? '-',
                '{{alamat}}' => $letterRequest->user->alamat ?? '-',
                '{{keperluan}}' => $letterRequest->purpose,
                '{{nomor_surat}}' => $letterRequest->letter_number ?? '-',
                '{{tanggal}}' => $letterDate,
            ];
            foreach ($letterRequest->additional_data ?? [] as $fieldKey => $fieldValue) {
                if (is_scalar($fieldValue)) {
                    $templateReplacements['{{'.$fieldKey.'}}'] = (string) $fieldValue;
                }
            }
            $renderedTemplate = $letterRequest->letterType->template_body
                ? strtr($letterRequest->letterType->template_body, $templateReplacements)
                : null;
        @endphp

        <p>Yang bertanda tangan di bawah ini Pengurus RT {{ $letterRequest->user->rt ?? '01' }} / RW {{ $letterRequest->user->rw ?? '01' }} Kelurahan Sejahtera, menerangkan bahwa:</p>

        <table class="table-bio">
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="separator">:</td>
                <td><strong>{{ $letterRequest->user->name }}</strong></td>
            </tr>
            <tr>
                <td class="label">NIK</td>
                <td class="separator">:</td>
                <td>{{ $letterRequest->user->nik ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">No. Telepon / HP</td>
                <td class="separator">:</td>
                <td>{{ $letterRequest->user->no_hp ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">RT / RW</td>
                <td class="separator">:</td>
                <td>RT {{ $letterRequest->user->rt ?? '-' }} / RW {{ $letterRequest->user->rw ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Alamat</td>
                <td class="separator">:</td>
                <td>{{ $letterRequest->user->alamat ?? '-' }}</td>
            </tr>
        </table>

        @if ($renderedTemplate)
            <p class="template-body">{{ $renderedTemplate }}</p>
        @else
            <p>Orang tersebut di atas adalah benar-benar warga yang berdomisili di lingkungan RT {{ $letterRequest->user->rt ?? '01' }} / RW {{ $letterRequest->user->rw ?? '01' }} Kelurahan Sejahtera. Surat keterangan ini kami berikan untuk keperluan:</p>

            <div class="purpose-box">
                "{{ $letterRequest->purpose }}"
            </div>

            <p>Demikian surat keterangan ini kami buat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>
        @endif
    </div>

    @php
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $date = $letterRequest->approved_at ?? now();
        $formattedDate = $date->day . ' ' . ($months[$date->month] ?? '') . ' ' . $date->year;
    @endphp

    {{-- Tanda Tangan --}}
    <table class="signature-table">
        <tr>
            <td>
                Mengetahui,<br>
                Ketua RW {{ $letterRequest->user->rw ?? '01' }}
                <div class="signature-space"></div>
                <strong>( .................................................. )</strong>
            </td>
            <td>
                Jakarta, {{ $formattedDate }}<br>
                Ketua RT {{ $letterRequest->user->rt ?? '01' }}
                <div class="signature-space"></div>
                <strong>( Pengurus RT )</strong>
            </td>
        </tr>
    </table>
</body>
</html>
