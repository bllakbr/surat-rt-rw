<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letterRequest->letterType->name }} - {{ $letterRequest->letter_number }} | Surat RT/RW</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.8cm 2cm 1.8cm 2cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.45;
            color: #000;
        }
        .letterhead {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead .logo-cell {
            width: 18%;
            text-align: center;
            vertical-align: middle;
        }
        .letterhead .logo {
            width: 72px;
            max-height: 72px;
        }
        .letterhead .identity {
            text-align: center;
            line-height: 1.15;
        }
        .letterhead h2,
        .letterhead h3,
        .letterhead p {
            margin: 0;
        }
        .letterhead h2 {
            font-size: 16pt;
            text-transform: uppercase;
        }
        .letterhead h3 {
            font-size: 13pt;
            text-transform: uppercase;
        }
        .letterhead p {
            margin-top: 3px;
            font-size: 10pt;
        }
        .double-line {
            border: 0;
            border-top: 2px solid #000;
            border-bottom: 1px solid #000;
            height: 4px;
            margin: 10px 0 18px;
        }
        .title-box {
            text-align: center;
            margin-bottom: 20px;
        }
        .title {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .number {
            margin-top: 4px;
            font-size: 11pt;
        }
        .content {
            text-align: justify;
        }
        .content p {
            margin: 0 0 11px;
        }
        .template-body {
            white-space: pre-line;
        }
        .table-bio {
            width: 100%;
            margin: 8px 0 14px 12px;
            border-collapse: collapse;
        }
        .table-bio td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 11pt;
        }
        .table-bio .label {
            width: 145px;
        }
        .table-bio .separator {
            width: 15px;
            text-align: center;
        }
        .purpose-box {
            margin: 8px 0 14px 12px;
            font-weight: bold;
            font-style: italic;
        }
        .signature-table {
            width: 100%;
            margin-top: 32px;
            border-collapse: collapse;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .signature-block {
            position: relative;
            height: 105px;
        }
        .signature-image {
            position: absolute;
            top: 4px;
            left: 50%;
            width: 130px;
            max-height: 70px;
            transform: translateX(-50%);
        }
        .stamp-image {
            position: absolute;
            top: 25px;
            left: 56%;
            width: 82px;
            max-height: 82px;
            opacity: 0.8;
        }
        .signature-name {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
        }
        .verification-box {
            width: 100%;
            margin-top: 24px;
            border-top: 1px solid #777;
            padding-top: 10px;
            border-collapse: collapse;
        }
        .verification-box .qr-cell {
            width: 92px;
            vertical-align: middle;
        }
        .verification-qr {
            width: 88px;
            height: 88px;
        }
        .verification-copy {
            padding-left: 10px;
            vertical-align: middle;
            font-size: 8pt;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }
    </style>
</head>
<body>
    @php
        $rt = $settings->rt_name ?: ($letterRequest->user->rt ?? '-');
        $rw = $settings->rw_name ?: ($letterRequest->user->rw ?? '-');
        $letterDate = ($letterRequest->approved_at ?? now())->locale('id')->translatedFormat('j F Y');
        $templateReplacements = [
            '{{nama}}' => $letterRequest->user->name,
            '{{nik}}' => $letterRequest->user->nik ?? '-',
            '{{alamat}}' => $letterRequest->user->alamat ?? '-',
            '{{keperluan}}' => $letterRequest->purpose,
            '{{nomor_surat}}' => $letterRequest->letter_number ?? '-',
            '{{tanggal}}' => $letterDate,
            '{{rt}}' => $rt,
            '{{rw}}' => $rw,
            '{{kelurahan}}' => $settings->kelurahan ?? '-',
            '{{kecamatan}}' => $settings->kecamatan ?? '-',
            '{{kota}}' => $settings->kota ?? '-',
            '{{provinsi}}' => $settings->provinsi ?? '-',
        ];
        foreach ($letterRequest->additional_data ?? [] as $fieldKey => $fieldValue) {
            if (is_scalar($fieldValue)) {
                $templateReplacements['{{'.$fieldKey.'}}'] = (string) $fieldValue;
            }
        }
        $renderedTemplate = $letterRequest->letterType->template_body
            ? strtr($letterRequest->letterType->template_body, $templateReplacements)
            : null;
        $hasRwSigner = filled($settings->rw_signer_name) && filled($settings->rw_signer_position);
    @endphp

    <table class="letterhead">
        <tr>
            @if ($images['logo'])
                <td class="logo-cell"><img class="logo" src="{{ $images['logo'] }}" alt="Logo"></td>
            @endif
            <td class="identity">
                <h3>Rukun Tetangga {{ $rt }} / Rukun Warga {{ $rw }}</h3>
                <h2>Kelurahan/Desa {{ $settings->kelurahan ?? '-' }}</h2>
                <h3>Kecamatan {{ $settings->kecamatan ?? '-' }} - {{ $settings->kota ?? '-' }}</h3>
                <p>{{ $settings->provinsi ?? '-' }} {{ $settings->postal_code ? ' - '.$settings->postal_code : '' }}</p>
                <p>Sekretariat: {{ $settings->secretariat_address ?? '-' }} | WhatsApp: {{ $settings->whatsapp ?? '-' }}</p>
            </td>
            @if ($images['logo'])
                <td class="logo-cell"></td>
            @endif
        </tr>
    </table>

    <div class="double-line"></div>

    <div class="title-box">
        <div class="title">{{ $letterRequest->letterType->name }}</div>
        <div class="number">Nomor: {{ $letterRequest->letter_number ?? '-' }}</div>
    </div>

    <div class="content">
        <p>Yang bertanda tangan di bawah ini Pengurus RT {{ $rt }} / RW {{ $rw }} Kelurahan/Desa {{ $settings->kelurahan ?? '-' }}, menerangkan bahwa:</p>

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
                <td>RT {{ $rt }} / RW {{ $rw }}</td>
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
            <p>Orang tersebut di atas adalah benar-benar warga yang berdomisili di lingkungan RT {{ $rt }} / RW {{ $rw }} Kelurahan/Desa {{ $settings->kelurahan ?? '-' }}. Surat keterangan ini kami berikan untuk keperluan:</p>
            <div class="purpose-box">"{{ $letterRequest->purpose }}"</div>
            <p>Demikian surat keterangan ini kami buat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>
        @endif
    </div>

    <table class="signature-table">
        <tr>
            @if ($hasRwSigner)
                <td>
                    Mengetahui,<br>
                    {{ $settings->rw_signer_position }}
                    <div class="signature-block">
                        @if ($images['stamp'])
                            <img class="stamp-image" src="{{ $images['stamp'] }}" alt="Stempel">
                        @endif
                        @if ($images['signature'])
                            <img class="signature-image" src="{{ $images['signature'] }}" alt="TTD">
                        @endif
                        <strong class="signature-name">{{ $settings->rw_signer_name }}</strong>
                    </div>
                </td>
            @endif
            <td @if (! $hasRwSigner) style="width: 100%" @endif>
                {{ $settings->kota ?? '-' }}, {{ $letterDate }}<br>
                {{ $settings->rt_signer_position ?? 'Ketua RT' }}
                <div class="signature-block">
                    @if ($images['stamp'])
                        <img class="stamp-image" src="{{ $images['stamp'] }}" alt="Stempel">
                    @endif
                    @if ($images['signature'])
                        <img class="signature-image" src="{{ $images['signature'] }}" alt="TTD">
                    @endif
                    <strong class="signature-name">{{ $settings->rt_signer_name ?? '-' }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <table class="verification-box">
        <tr>
            <td class="qr-cell">
                <img class="verification-qr" src="{{ $images['verification_qr'] }}" alt="QR verifikasi surat">
            </td>
            <td class="verification-copy">
                <strong>Pindai untuk memverifikasi keaslian surat.</strong><br>
                URL verifikasi:<br>
                {{ $verificationUrl }}
            </td>
        </tr>
    </table>
</body>
</html>
