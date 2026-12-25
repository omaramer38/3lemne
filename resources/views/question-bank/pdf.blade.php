<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $labels['title'] }}</title>
    <style>
        @font-face {
            font-family: 'Tajawal';
            src: url('{{ public_path('fonts/Tajawal-Regular.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'Tajawal';
            src: url('{{ public_path('fonts/Tajawal-Bold.ttf') }}') format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        @page {
            margin: 1.5cm 1.4cm 1.8cm 1.4cm;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', 'DejaVu Sans', sans-serif;
        }
        body {
            text-align: right;
            color: #1e293b;
            line-height: 1.6;
            background-color: #ffffff;
            font-size: 12px;
        }
        .header {
            background-color: #0f172a;
            color: #ffffff;
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-bottom: 4px solid #f59e0b;
        }
        .header h1 {
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 6px;
            color: #ffffff;
        }
        .header-subtitle {
            font-size: 12px;
            color: #fbbf24;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .header-meta {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .header-meta td {
            font-size: 11px;
            color: #cbd5e1;
            padding: 2px 0;
        }
        .unit-banner {
            background-color: #eef2ff;
            border-right: 4px solid #4f46e5;
            padding: 8px 14px;
            margin: 18px 0 12px 0;
            font-size: 14px;
            font-weight: bold;
            color: #1e1b4b;
            page-break-after: avoid;
        }
        .question-card {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            page-break-inside: avoid;
            border: 1px solid #e2e8f0;
        }
        .question-header {
            background-color: #f8fafc;
            padding: 10px 14px;
            text-align: right;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
        }
        .q-num {
            color: #2563eb;
            font-weight: bold;
        }
        .q-points {
            font-size: 10px;
            color: #64748b;
            font-weight: normal;
        }
        .question-image-cell {
            padding: 10px 14px 4px 14px;
            text-align: center;
            background-color: #ffffff;
        }
        .question-image-cell img {
            max-width: 85%;
            max-height: 220px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .answer-cell {
            padding: 8px 14px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12px;
            text-align: right;
            vertical-align: middle;
        }
        .answer-cell.last {
            border-bottom: none;
        }
        .answer-correct {
            background-color: #ecfdf5;
            color: #065f46;
            font-weight: bold;
        }
        .correct-badge {
            display: inline-block;
            font-size: 9px;
            background-color: #d1fae5;
            color: #065f46;
            padding: 1px 7px;
            border-radius: 4px;
            font-weight: bold;
            margin-right: 8px;
        }
        .footer {
            position: fixed;
            bottom: -1.1cm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9.5px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $shapedSubjectName }}</h1>
        <div class="header-subtitle">{{ $labels['mode'] }}</div>
        <table class="header-meta">
            <tr>
                <td style="text-align: right;">{{ $shapedTeacherName }} :{{ $labels['teacher'] }}</td>
                <td style="text-align: center;">{{ $totalQuestions }} :{{ $labels['total_questions'] }}</td>
                <td style="text-align: left;">{{ $generatedAt }}</td>
            </tr>
        </table>
    </div>

    @php $questionCounter = 0; @endphp

    @foreach ($grouped as $unitName => $unitQuestions)
        <div class="unit-banner">{{ $unitName }} ({{ $unitQuestions->count() }})</div>

        @foreach ($unitQuestions as $question)
            @php $questionCounter++; @endphp
            <table class="question-card">
                <thead>
                    <tr>
                        <th class="question-header">
                            {{ $question->shaped_text }}
                            <span class="q-num">(#{{ $questionCounter }})</span>
                            @if ($question->points !== null)
                                <div class="q-points">{{ $question->points }} {{ $labels['points'] }}</div>
                            @endif
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @if (!empty($question->pdf_image_uri))
                        <tr>
                            <td class="question-image-cell">
                                <img src="{{ $question->pdf_image_uri }}" alt="question-image">
                            </td>
                        </tr>
                    @endif
                    @foreach ($question->answers as $answer)
                        @php $isLast = $loop->last; @endphp
                        <tr>
                            <td class="answer-cell {{ $isLast ? 'last' : '' }} {{ ($includeAnswers && $answer->is_correct) ? 'answer-correct' : '' }}">
                                @if ($includeAnswers && $answer->is_correct)
                                    <span class="correct-badge">{{ $labels['correct_answer'] }}</span>
                                @endif
                                {{ $answer->shaped_text }}
                                &nbsp;{{ ($includeAnswers && $answer->is_correct) ? '●' : '○' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @endforeach

    <div class="footer">
        {{ $labels['generated_via'] }} — {{ now()->year }}
    </div>
</body>
</html>
