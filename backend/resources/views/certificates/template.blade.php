<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; size: A4 landscape; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            margin: 0;
            padding: 0;
        }
        .certificate {
            width: 100%;
            height: 100vh;
            background-color: #ffffff;
            border: 12px solid #000000;
            padding: 40px;
            box-sizing: border-box;
            position: relative;
            text-align: center;
        }
        .inner-border {
            border: 1px solid #000000;
            height: 100%;
            padding: 50px 60px;
            box-sizing: border-box;
        }
        .header-label {
            color: #000000;
            font-size: 16px;
            letter-spacing: 6px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .cert-title {
            font-size: 42px;
            font-weight: bold;
            color: #1f2937;
            margin: 10px 0 30px;
        }
        .given-to {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 5px;
        }
        .recipient-name {
            font-size: 36px;
            font-weight: bold;
            color: #000000;
            margin: 10px 0 25px;
            border-bottom: 2px solid #000000;
            display: inline-block;
            padding: 0 20px 8px;
        }
        .body-text {
            font-size: 14px;
            color: #4b5563;
            max-width: 600px;
            margin: 0 auto 40px;
            line-height: 1.7;
        }
        .footer {
            display: table;
            width: 100%;
            margin-top: 40px;
        }
        .footer-cell {
            display: table-cell;
            width: 33%;
            text-align: center;
            vertical-align: bottom;
        }
        .signature-line {
            border-top: 1px solid #9ca3af;
            width: 160px;
            margin: 50px auto 8px;
        }
        .signer-name {
            font-weight: bold;
            font-size: 13px;
            color: #1f2937;
        }
        .signer-position {
            font-size: 11px;
            color: #6b7280;
        }
        .cert-meta {
            font-size: 9px;
            color: #9ca3af;
            position: absolute;
            bottom: 25px;
            left: 0;
            right: 0;
        }
        .logo {
            width: 60px;
            height: 60px;
            margin: 0 auto 15px;
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="inner-border">

            <img v-if="false" /> <!-- placeholder, dihapus kalau tidak ada logo -->
            @if($template->logo_path)
                <img src="{{ storage_path('app/public/' . $template->logo_path) }}" class="logo" />
            @endif

            <p class="header-label">{{ $event->organization->name ?? 'AI Event Organizer' }}</p>
            <h1 class="cert-title">{{ $template->title }}</h1>

            <p class="given-to">Dengan bangga diberikan kepada</p>
            <div class="recipient-name">{{ $recipient_name }}</div>

            <p class="body-text">{!! $body_text !!}</p>

            <div class="footer">
                <div class="footer-cell">
                    <p style="font-size: 10px; color: #9ca3af;">No. Sertifikat</p>
                    <p style="font-size: 11px; font-weight: bold;">{{ $certificate_number }}</p>
                </div>
                <div class="footer-cell">
                    <div class="signature-line"></div>
                    <p class="signer-name">{{ $template->signer_name ?? '-' }}</p>
                    <p class="signer-position">{{ $template->signer_position ?? '-' }}</p>
                </div>
                <div class="footer-cell">
                    <p style="font-size: 10px; color: #9ca3af;">Tanggal Terbit</p>
                    <p style="font-size: 11px; font-weight: bold;">{{ now()->format('d F Y') }}</p>
                </div>
            </div>

            <p class="cert-meta">
                Verifikasi keaslian sertifikat di: {{ url('/verify-certificate/' . $verification_code) }}
            </p>

        </div>
    </div>
</body>
</html>