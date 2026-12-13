<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #f9fafb;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 560px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
        }
        .header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            padding: 32px;
            text-align: center;
        }
        .header .logo {
            width: 48px;
            height: 48px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            margin-bottom: 12px;
        }
        .header h1 {
            color: white;
            font-size: 18px;
            margin: 0;
        }
        .body {
            padding: 32px;
            color: #374151;
            font-size: 14px;
            line-height: 1.7;
        }
        .body p {
            margin: 0 0 16px;
        }
        .greeting {
            font-weight: 600;
            color: #1f2937;
            font-size: 16px;
        }
        .footer {
            padding: 24px 32px;
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 12px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">AI</div>
            <h1>AI Event Organizer</h1>
        </div>
        <div class="body">
            @if($recipientName)
                <p class="greeting">Halo, {{ $recipientName }} 👋</p>
            @endif
            <div>{!! nl2br(e($messageText)) !!}</div>
        </div>
        <div class="footer">
            <p>© 2026 AI Event Organizer · Email otomatis, tidak perlu dibalas</p>
        </div>
    </div>
</body>
</html>