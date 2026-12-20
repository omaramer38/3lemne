@php
    $lang = $lang ?? 'ar';
    $isAr = $lang === 'ar';
    $arabic = class_exists(\ArPHP\I18N\Arabic::class) ? new \ArPHP\I18N\Arabic() : null;

    $shape = function (?string $text) use ($arabic): string {
        if ($text === null || $text === '') {
            return '—';
        }
        if ($arabic && preg_match('/\p{Arabic}/u', $text)) {
            return $arabic->utf8Glyphs($text, 1000, true, true);
        }
        return $text;
    };

    $t = fn (string $en, string $ar): string => $shape($isAr ? $ar : $en);
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $t('Parent Report', 'تقرير ولي الأمر') }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #0f172a; font-size: 11px; background: #fff; line-height: 1.5; }
        .page { padding: 24px 28px; }
        .header-table { width: 100%; border-bottom: 3px solid #4f46e5; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 22px; font-weight: bold; color: #4f46e5; }
        .sub { font-size: 10px; color: #64748b; margin-top: 3px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; }
        .title { font-size: 13px; font-weight: bold; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 10px; text-align: {{ $isAr ? 'right' : 'left' }}; }
        table.data { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        table.data th { background: #eef2ff; color: #3730a3; padding: 7px 8px; text-align: {{ $isAr ? 'right' : 'left' }}; border-bottom: 1px solid #c7d2fe; }
        table.data td { padding: 7px 8px; border-bottom: 1px solid #f1f5f9; text-align: {{ $isAr ? 'right' : 'left' }}; }
        table.summary { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin-bottom: 18px; }
        table.summary td { width: 25%; text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; }
        .num { font-size: 18px; font-weight: bold; color: #4f46e5; display: block; }
        .lbl { font-size: 9px; color: #64748b; display: block; margin-top: 2px; }
        .badge-ok { color: #065f46; font-weight: bold; }
        .badge-miss { color: #991b1b; font-weight: bold; }
        .badge-pend { color: #92400e; font-weight: bold; }
        .footer { margin-top: 22px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 9px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
<div class="page">
    <table class="header-table">
        <tr>
            <td style="text-align: left;"><span class="brand">3lemne</span></td>
            <td style="text-align: right;">
                <strong>{{ $t('Parent Follow-up Report', 'تقرير متابعة ولي الأمر') }}</strong>
                <div class="sub">{{ $shape($subject->name) }} | {{ $shape($subject->teacher?->name) }} | {{ now()->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

    <div class="box" style="text-align: {{ $isAr ? 'right' : 'left' }};">
        <strong>{{ $t('Student:', 'الطالب:') }}</strong> {{ $shape($student->full_name) }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>{{ $t('Phone:', 'رقم الطالب:') }}</strong> {{ $student->phone ?? '—' }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>{{ $t('Parent:', 'ولي الأمر:') }}</strong> {{ $student->parents_phone ?? '—' }}
    </div>

    <table class="summary">
        <tr>
            <td><span class="num">{{ $quizzes->count() }}</span><span class="lbl">{{ $t('Total Quizzes', 'إجمالي الكويزات') }}</span></td>
            <td><span class="num">{{ $avgQuizScore !== null ? $avgQuizScore . '%' : '—' }}</span><span class="lbl">{{ $t('Quiz Average', 'متوسط الكويزات') }}</span></td>
            <td><span class="num">{{ $submissions->count() }}</span><span class="lbl">{{ $t('Assignments', 'الواجبات المسلمة') }}</span></td>
            <td><span class="num">{{ $avgAssignmentScore !== null ? $avgAssignmentScore . '%' : '—' }}</span><span class="lbl">{{ $t('Assignment Avg', 'متوسط الواجبات') }}</span></td>
        </tr>
    </table>

    <div class="box">
        <div class="title">{{ $t('Quizzes Record', 'سجل الكويزات') }}</div>
        @if($quizzes->isEmpty())
            <p style="color:#64748b; text-align: {{ $isAr ? 'right' : 'left' }};">{{ $t('No quizzes recorded for this subject yet.', 'لا توجد كويزات مسجلة لهذه المادة حتى الآن.') }}</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Quiz', 'الكويز') }}</th>
                        <th>{{ $t('Schedule', 'الموعد') }}</th>
                        <th>{{ $t('Status', 'الحالة') }}</th>
                        <th>{{ $t('Score', 'الدرجة') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($quizzes as $quiz)
                        @php
                            $attempt = $attemptsByQuiz->get($quiz->id);
                            $isCompleted = $attempt && $attempt->is_completed;
                            $isEnded = $quiz->end_time && $quiz->end_time->isPast();
                        @endphp
                        <tr>
                            <td>{{ $shape($quiz->title) }}</td>
                            <td>{{ $quiz->start_time?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>
                                @if($isCompleted)
                                    <span class="badge-ok">{{ $t('Completed', 'تم الدخول') }}</span>
                                @elseif($isEnded)
                                    <span class="badge-miss">{{ $t('Missed', 'لم يدخل') }}</span>
                                @else
                                    <span class="badge-pend">{{ $t('Upcoming', 'قادم / متاح') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($isCompleted && $attempt->score !== null)
                                    <strong>{{ $attempt->score }}</strong> / {{ $quiz->total_score ?? 100 }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="box">
        <div class="title">{{ $t('Assignments Record', 'سجل الواجبات') }}</div>
        @if($submissions->isEmpty())
            <p style="color:#64748b; text-align: {{ $isAr ? 'right' : 'left' }};">{{ $t('No assignments recorded for this subject.', 'لا توجد واجبات مسجلة لهذه المادة.') }}</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Assignment', 'الواجب') }}</th>
                        <th>{{ $t('Submitted At', 'تاريخ التسليم') }}</th>
                        <th>{{ $t('Status', 'الحالة') }}</th>
                        <th>{{ $t('Score', 'الدرجة') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($submissions as $sub)
                        <tr>
                            <td>{{ $shape($sub->assignment?->title) }}</td>
                            <td>{{ $sub->submitted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $sub->status }}</td>
                            <td>{{ $sub->score !== null ? $sub->score . ' / ' . ($sub->assignment?->total_points ?? 100) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($certificates->isNotEmpty())
        <div class="box">
            <div class="title">{{ $t('Certificates', 'الشهادات الصادرة') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Certificate', 'الشهادة') }}</th>
                        <th>{{ $t('Grade', 'التقدير') }}</th>
                        <th>{{ $t('Code', 'الكود') }}</th>
                        <th>{{ $t('Date', 'التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($certificates as $cert)
                        <tr>
                            <td>{{ $shape($cert->title) }}</td>
                            <td>{{ $shape($cert->score_text) }}</td>
                            <td>{{ $cert->issued_code }}</td>
                            <td>{{ $cert->issued_at?->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        3lemne — {{ $shape($subject->name) }}
    </div>
</div>
</body>
</html>
