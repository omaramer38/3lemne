<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    @if(!empty($googleFontUrl))
        <link rel="stylesheet" href="{{ $googleFontUrl }}">
    @endif
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            font-family: '{{ $activeFont ?? 'DejaVu Sans' }}', 'DejaVu Sans', sans-serif;
            overflow: hidden;
        }
        .canvas {
            position: relative;
            width: 100%;
            height: 100%;
        }
        .bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        /* DomPDF does not reliably support CSS transform: translate(-50%, -50%).
           Using a fixed 60% width centered box with left = (x - 30)% centers reliably at exact X%. */
        .field {
            position: absolute;
            width: 60%;
            text-align: center;
            white-space: nowrap;
            font-weight: bold;
            line-height: 1.2;
        }
        .code {
            position: absolute;
            bottom: 12px;
            left: 18px;
            font-size: 9px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="canvas">
        @if ($backgroundDataUri)
            <img src="{{ $backgroundDataUri }}" class="bg" alt="Certificate Background">
        @endif

        @if ($template)
            @php
                $scale = ($template->orientation === 'portrait') ? 1.15 : 1.35;
                $nameFs = round($template->name_font_size * $scale);
                $teacherFs = round($template->teacher_font_size * $scale);
                $scoreFs = round($template->score_font_size * $scale);
                $dateFs = round($template->date_font_size * $scale);
            @endphp

            <div class="field" style="left: {{ $template->name_x - 30 }}%; top: {{ $template->name_y }}%; margin-top: -{{ round($nameFs * 0.65) }}px; font-size: {{ $nameFs }}px; color: {{ $template->name_color }};">
                {{ $studentName }}
            </div>

            @if ($template->show_teacher && !empty($teacherName))
                <div class="field" style="left: {{ $template->teacher_x - 30 }}%; top: {{ $template->teacher_y }}%; margin-top: -{{ round($teacherFs * 0.65) }}px; font-size: {{ $teacherFs }}px; color: {{ $template->teacher_color }};">
                    {{ $teacherName }}
                </div>
            @endif

            @if ($template->show_score && $scoreText)
                <div class="field" style="left: {{ $template->score_x - 30 }}%; top: {{ $template->score_y }}%; margin-top: -{{ round($scoreFs * 0.65) }}px; font-size: {{ $scoreFs }}px; color: {{ $template->score_color }};">
                    {{ $scoreText }}
                </div>
            @endif

            @if ($template->show_date)
                <div class="field" style="left: {{ $template->date_x - 30 }}%; top: {{ $template->date_y }}%; margin-top: -{{ round($dateFs * 0.65) }}px; font-size: {{ $dateFs }}px; color: {{ $template->date_color }};">
                    {{ $dateText }}
                </div>
            @endif
        @endif

        <div class="code">ID: {{ $certificate->issued_code }}</div>
    </div>
</body>
</html>
