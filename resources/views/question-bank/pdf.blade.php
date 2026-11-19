<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>Question Bank - {{ $subject->name }}</title>
    <style>
        @page {
            margin: 2cm;
        }
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'DejaVu Sans', sans-serif;
        }
        body {
            text-align: right;
            color: #334155;
            line-height: 1.6;
            background-color: #fff;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }
        .header h1 {
            font-size: 24px;
            color: #1e293b;
            margin-bottom: 10px;
        }
        .header .meta {
            font-size: 12px;
            color: #64748b;
        }
        .question-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            page-break-inside: avoid;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }
        .question-header {
            background-color: #f8fafc;
            padding: 15px 20px;
            text-align: right;
            border-bottom: 1px solid #e2e8f0;
        }
        .question-title {
            font-size: 16px;
            font-weight: bold;
            color: #1e293b;
            display: block;
        }
        .question-number {
            color: #3b82f6;
            font-weight: 800;
            margin-left: 10px;
            font-size: 14px;
        }
        .answer-cell {
            padding: 12px 20px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
            vertical-align: middle;
        }
        .answer-cell:last-child {
            border-bottom: none;
        }
        .answer-correct {
            background-color: #f0fdf4;
        }
        .bullet {
            display: inline-block;
            width: 20px;
            margin-left: 10px;
            font-size: 18px;
            color: #94a3b8;
        }
        .answer-correct .bullet {
            color: #22c55e;
        }
        .correct-badge {
            display: inline-block;
            font-size: 10px;
            background: #dcfce7;
            color: #166534;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: bold;
            margin-right: 15px;
            vertical-align: middle;
        }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            padding: 20px 0;
            border-top: 1px solid #f1f5f9;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $subject->name }}</h1>
        <div class="meta">
            {{ __('Teacher') }}: {{ $subject->user->name ?? '—' }} | 
            {{ __('Total Questions') }}: {{ $questions->count() }} | 
            {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    @foreach ($questions as $index => $question)
        <table class="question-table">
            <thead>
                <tr>
                    <th class="question-header">
                        <span class="question-title">
                            <span class="question-number">#{{ $index + 1 }}</span>
                            {{ $question->question_text }}
                        </span>
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach ($question->options ?? $question->answers as $answer)
                    <tr>
                        <td class="answer-cell {{ $answer->is_correct ? 'answer-correct' : '' }}">
                            <span class="bullet">{{ $answer->is_correct ? '●' : '○' }}</span>
                            {{ $answer->answer_text }}
                            @if ($answer->is_correct)
                                <span class="correct-badge">{{ $labels['correct_answer'] }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <div class="footer">
        {{ $labels['generated_via'] }} — {{ now()->year }}
    </div>
</body>
</html>
