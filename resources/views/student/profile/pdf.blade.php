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
    <title>{{ $t('Student Report', 'تقرير الطالب') }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #1e293b;
            background: #ffffff;
            font-size: 11px;
            line-height: 1.5;
        }
        .page { padding: 24px 28px; }
        .text-align { text-align: {{ $isAr ? 'right' : 'left' }}; }
        .header-table { width: 100%; border-bottom: 3px solid #4f46e5; padding-bottom: 12px; margin-bottom: 18px; }
        .header-logo { font-size: 24px; font-weight: bold; color: #4f46e5; }
        .header-title { font-size: 14px; font-weight: bold; color: #0f172a; }
        .header-date { font-size: 10px; color: #64748b; margin-top: 2px; }

        .card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; }
        .student-name { font-size: 16px; font-weight: bold; color: #0f172a; margin-bottom: 8px; }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td { width: 33.33%; font-size: 11px; color: #334155; padding: 2px 4px; text-align: {{ $isAr ? 'right' : 'left' }}; }
        .label-muted { font-size: 9px; color: #64748b; display: block; }

        .stats-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin-bottom: 18px; }
        .stat-cell { width: 25%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; text-align: center; }
        .stat-num { font-size: 18px; font-weight: bold; display: block; }
        .stat-label { font-size: 9px; color: #64748b; margin-top: 3px; display: block; }
        .blue { color: #2563eb; } .green { color: #059669; } .indigo { color: #4f46e5; } .violet { color: #7c3aed; }

        .section { margin-bottom: 18px; }
        .section-title { font-size: 13px; font-weight: bold; color: #0f172a; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 10px; text-align: {{ $isAr ? 'right' : 'left' }}; }

        table.data { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        table.data th {
            background: #eef2ff;
            color: #3730a3;
            font-size: 10px;
            font-weight: bold;
            padding: 7px 8px;
            text-align: {{ $isAr ? 'right' : 'left' }};
            border-bottom: 1px solid #c7d2fe;
        }
        table.data td {
            padding: 7px 8px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            text-align: {{ $isAr ? 'right' : 'left' }};
        }

        .badge { display: inline-block; padding: 2px 7px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .badge-green { background: #d1fae5; color: #065f46; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .badge-red   { background: #fee2e2; color: #991b1b; }
        .badge-blue  { background: #dbeafe; color: #1e40af; }
        .badge-gray  { background: #f1f5f9; color: #475569; }

        .footer { margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 9px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
<div class="page">

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td style="text-align: left; vertical-align: middle;">
                <span class="header-logo">3lemne</span>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <div class="header-title">{{ $t('Student Academic Report', 'تقرير أداء الطالب الشامل') }}</div>
                <div class="header-date">{{ $t('Date:', 'تاريخ التقرير:') }} {{ now()->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

    {{-- Student Info --}}
    <div class="card">
        <div class="student-name text-align">{{ $shape($student->full_name) }}</div>
        <table class="info-table">
            <tr>
                <td>
                    <span class="label-muted">{{ $t('Student Phone', 'رقم الطالب') }}</span>
                    <strong>{{ $student->phone ?? '—' }}</strong>
                </td>
                <td>
                    <span class="label-muted">{{ $t('Parent Phone', 'رقم ولي الأمر') }}</span>
                    <strong>{{ $student->parents_phone ?? '—' }}</strong>
                </td>
                <td>
                    <span class="label-muted">{{ $t('Enrolled Subjects', 'عدد المواد المشترك بها') }}</span>
                    <strong>{{ $subjects->count() }}</strong>
                </td>
            </tr>
        </table>
    </div>

    {{-- Stats --}}
    <table class="stats-table">
        <tr>
            <td class="stat-cell">
                <span class="stat-num blue">{{ $quizAttempts->count() }}</span>
                <span class="stat-label">{{ $t('Quizzes Taken', 'كويزات تم دخولها') }}</span>
            </td>
            <td class="stat-cell">
                <span class="stat-num green">{{ $overallQuizAvg ? $overallQuizAvg . '%' : '—' }}</span>
                <span class="stat-label">{{ $t('Quiz Average', 'متوسط الكويزات') }}</span>
            </td>
            <td class="stat-cell">
                <span class="stat-num indigo">{{ $submissions->whereIn('status', ['submitted', 'graded'])->count() }}</span>
                <span class="stat-label">{{ $t('Assignments Submitted', 'واجبات مسلمة') }}</span>
            </td>
            <td class="stat-cell">
                <span class="stat-num violet">{{ $overallAssignmentAvg ? $overallAssignmentAvg . '%' : '—' }}</span>
                <span class="stat-label">{{ $t('Assignment Average', 'متوسط الواجبات') }}</span>
            </td>
        </tr>
    </table>

    {{-- Enrolled Teachers & Subjects --}}
    @if($subjects->isNotEmpty())
        <div class="section">
            <div class="section-title">{{ $t('Enrolled Subjects & Teachers', 'المواد والمدرسين') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Teacher', 'المدرس') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subjects as $sub)
                        <tr>
                            <td><strong>{{ $shape($sub->name) }}</strong></td>
                            <td>{{ $shape($sub->teacher?->name) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Quiz Results --}}
    @if($quizAttempts->isNotEmpty())
        <div class="section">
            <div class="section-title">{{ $t('Completed Quizzes', 'الكويزات التي تم دخولها') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Quiz', 'الكويز') }}</th>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Score', 'الدرجة') }}</th>
                        <th>{{ $t('Date', 'التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($quizAttempts as $attempt)
                        <tr>
                            <td>{{ $shape($attempt->quiz?->title) }}</td>
                            <td>{{ $shape($attempt->quiz?->subject?->name) }}</td>
                            <td><strong>{{ $attempt->score !== null ? $attempt->score . ' / ' . ($attempt->quiz?->total_score ?? 100) : '—' }}</strong></td>
                            <td>{{ $attempt->submitted_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Untaken / Upcoming Quizzes --}}
    @if(!empty($untakenQuizzes) && $untakenQuizzes->isNotEmpty())
        <div class="section">
            <div class="section-title">{{ $t('Missed & Upcoming Quizzes', 'كويزات لم يتم دخولها / قادمة') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Quiz', 'الكويز') }}</th>
                        <th>{{ $t('Subject / Teacher', 'المادة / المدرس') }}</th>
                        <th>{{ $t('Schedule', 'الموعد') }}</th>
                        <th>{{ $t('Status', 'الحالة') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($untakenQuizzes as $quiz)
                        @php $ended = $quiz->end_time && $quiz->end_time->isPast(); @endphp
                        <tr>
                            <td>{{ $shape($quiz->title) }}</td>
                            <td>{{ $shape($quiz->subject?->name) }} — {{ $shape($quiz->subject?->teacher?->name) }}</td>
                            <td>{{ $quiz->start_time?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $ended ? 'badge-red' : 'badge-amber' }}">
                                    {{ $ended ? $t('Missed', 'فاته') : $t('Upcoming', 'قادم') }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Assignments --}}
    @if($submissions->isNotEmpty())
        <div class="section">
            <div class="section-title">{{ $t('Assignments Log', 'سجل الواجبات') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Assignment', 'الواجب') }}</th>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Status', 'الحالة') }}</th>
                        <th>{{ $t('Score', 'الدرجة') }}</th>
                        <th>{{ $t('Date', 'التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($submissions as $sub)
                        @php
                            $statusMap = ['submitted'=>'badge-blue','graded'=>'badge-green','late'=>'badge-amber','missed'=>'badge-red','pending'=>'badge-gray'];
                            $statusAr = ['submitted'=>'مسلّم','graded'=>'متصحح','late'=>'متأخر','missed'=>'فاته','pending'=>'معلق'];
                            $statusEn = ['submitted'=>'Submitted','graded'=>'Graded','late'=>'Late','missed'=>'Missed','pending'=>'Pending'];
                        @endphp
                        <tr>
                            <td>{{ $shape($sub->assignment?->title) }}</td>
                            <td>{{ $shape($sub->assignment?->subject?->name) }}</td>
                            <td><span class="badge {{ $statusMap[$sub->status] ?? 'badge-gray' }}">{{ $isAr ? $shape($statusAr[$sub->status] ?? $sub->status) : ($statusEn[$sub->status] ?? $sub->status) }}</span></td>
                            <td>{{ $sub->score !== null ? $sub->score . ' / ' . ($sub->assignment?->total_points ?? 100) : '—' }}</td>
                            <td>{{ $sub->submitted_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Certificates --}}
    @if(!empty($certificates) && $certificates->isNotEmpty())
        <div class="section">
            <div class="section-title">{{ $t('Certificates Earned', 'الشهادات والتكريمات') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Certificate', 'الشهادة') }}</th>
                        <th>{{ $t('Teacher', 'المدرس') }}</th>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Grade', 'التقدير') }}</th>
                        <th>{{ $t('Date', 'التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($certificates as $cert)
                        <tr>
                            <td>{{ $shape($cert->title) }}</td>
                            <td>{{ $shape($cert->teacher?->name) }}</td>
                            <td>{{ $shape($cert->subject?->name) }}</td>
                            <td>{{ $shape($cert->score_text) }}</td>
                            <td>{{ $cert->issued_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        3lemne Platform — {{ $shape($student->full_name) }} — {{ now()->format('Y') }}
    </div>

</div>
</body>
</html>
