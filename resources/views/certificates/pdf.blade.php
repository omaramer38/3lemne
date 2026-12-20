<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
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
        .field {
            position: absolute;
            transform: translate(-50%, -50%);
            text-align: center;
            white-space: nowrap;
            font-weight: bold;
        }
        .code {
            position: absolute;
            bottom: 12px;
            left: 18px;
            font-size: 9px;
            color: rgba(15, 23, 42, 0.55);
        }
    </style>
</head>
<body>
    <div class="canvas">
        @if ($backgroundDataUri)
            <img src="{{ $backgroundDataUri }}" class="bg" alt="Certificate Background">
        @endif

        @if ($template)
            <div class="field" style="left: {{ $template->name_x }}%; top: {{ $template->name_y }}%; font-size: {{ $template->name_font_size }}px; color: {{ $template->name_color }};">
                {{ $studentName }}
            </div>

            @if ($template->show_teacher && !empty($teacherName))
                <div class="field" style="left: {{ $template->teacher_x }}%; top: {{ $template->teacher_y }}%; font-size: {{ $template->teacher_font_size }}px; color: {{ $template->teacher_color }};">
                    {{ $teacherName }}
                </div>
            @endif

            @if ($template->show_score && $scoreText)
                <div class="field" style="left: {{ $template->score_x }}%; top: {{ $template->score_y }}%; font-size: {{ $template->score_font_size }}px; color: {{ $template->score_color }};">
                    {{ $scoreText }}
                </div>
            @endif

            @if ($template->show_date)
                <div class="field" style="left: {{ $template->date_x }}%; top: {{ $template->date_y }}%; font-size: {{ $template->date_font_size }}px; color: {{ $template->date_color }};">
                    {{ $dateText }}
                </div>
            @endif
        @endif

        <div class="code">ID: {{ $certificate->issued_code }}</div>
    </div>
</body>
</html>
