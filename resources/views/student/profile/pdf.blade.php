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

    // Truly weighted overall score percentage: SUM(earned) / SUM(max) * 100 (matches /student/profile 100%!)
    $totalEarned = 0.0;
    $totalMax = 0.0;
    foreach ($quizAttempts as $a) {
        if (($a->status ?? null) === 'absent') {
            continue;
        }
        $tot = (float) ($a->quiz?->total_score ?? 0);
        if ($a->score !== null && $tot > 0) {
            $totalEarned += (float) $a->score;
            $totalMax += $tot;
        }
    }
    foreach ($submissions as $s) {
        if (($s->status ?? null) === 'missed') {
            continue;
        }
        $tot = (float) ($s->assignment?->total_points ?? 0);
        if ($s->score !== null && $tot > 0) {
            $totalEarned += (float) $s->score;
            $totalMax += $tot;
        }
    }
    $overallPct = $totalMax > 0 ? round(min(100, ($totalEarned / $totalMax) * 100), 1) : null;

    $fontRegularPath = str_replace('\\', '/', public_path('fonts/Tajawal-Regular.ttf'));
    $fontBoldPath = str_replace('\\', '/', public_path('fonts/Tajawal-Bold.ttf'));
    $hasTajawal = is_file(public_path('fonts/Tajawal-Regular.ttf')) && is_file(public_path('fonts/Tajawal-Bold.ttf'));
    $fontRegularUrl = 'file://' . (str_starts_with($fontRegularPath, '/') ? '' : '/') . $fontRegularPath;
    $fontBoldUrl = 'file://' . (str_starts_with($fontBoldPath, '/') ? '' : '/') . $fontBoldPath;

    if ($overallPct === null) {
        $tierLabel = $t('Pending Evaluation', 'قيد التقييم');
        $tierColor = '#475569';
        $tierBg = '#f1f5f9';
        $tierNote = $t('No graded quizzes or assignments recorded yet.', 'لا توجد اختبارات أو واجبات مصححة كافية للتقييم حتى الآن.');
    } elseif ($overallPct >= 85) {
        $tierLabel = $t('Excellent Standing', 'مستوى ممتاز');
        $tierColor = '#065f46';
        $tierBg = '#d1fae5';
        $tierNote = $t('Outstanding academic performance and consistent engagement across subjects.', 'أداء أكاديمي متميز والتزام مستمر في الاختبارات والواجبات.');
    } elseif ($overallPct >= 75) {
        $tierLabel = $t('Very Good Standing', 'مستوى جيد جدًا');
        $tierColor = '#1e40af';
        $tierBg = '#dbeafe';
        $tierNote = $t('Strong academic progress with room to reach top distinction.', 'تقدم أكاديمي قوي مع فرصة ممتازة للوصول لأعلى الدرجات.');
    } elseif ($overallPct >= 60) {
        $tierLabel = $t('Satisfactory Standing', 'مستوى جيد — يحتاج متابعة');
        $tierColor = '#92400e';
        $tierBg = '#fef3c7';
        $tierNote = $t('Acceptable performance; regular revision and completing missed tasks is recommended.', 'أداء مقبول؛ يُنصح بالمراجعة المستمرة واستكمال أي واجبات أو اختبارات فائتة.');
    } else {
        $tierLabel = $t('Needs Academic Follow-up', 'يحتاج متابعة أكاديمية عاجلة');
        $tierColor = '#991b1b';
        $tierBg = '#fee2e2';
        $tierNote = $t('Parent and teacher follow-up is strongly recommended to improve test scores and attendance.', 'يُوصى بمتابعة مكثفة بين ولي الأمر والمدرس لتحسين الدرجات والالتزام.');
    }

    $missedTotal = !empty($untakenQuizzes)
        ? $untakenQuizzes->filter(function ($q) use ($student) {
            $end = method_exists($q, 'getStudentTiming') ? $q->getStudentTiming($student)->end_time : $q->end_time;
            return $end && $end->isPast();
        })->count()
        : 0;
    $reportRef = 'RPT-' . $student->id . '-' . now()->format('Ymd');
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $isAr ? 'التقرير الأكاديمي الشامل — ' . $student->full_name : 'Official Academic Report — ' . $student->full_name }}</title>
    <style>
        @if($hasTajawal)
        @font-face {
            font-family: 'Tajawal';
            font-style: normal;
            font-weight: 400;
            src: url('{{ $fontRegularUrl }}') format('truetype');
        }
        @font-face {
            font-family: 'Tajawal';
            font-style: normal;
            font-weight: 700;
            src: url('{{ $fontBoldUrl }}') format('truetype');
        }
        @endif
        @page { margin: 18px 20px; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: {{ $hasTajawal ? "'Tajawal', 'DejaVu Sans', sans-serif" : "'DejaVu Sans', sans-serif" }};
            color: #0f172a;
            background: #ffffff;
            font-size: 10.5px;
            line-height: 1.45;
        }
        .page { padding: 6px 8px; }
        .align { text-align: {{ $isAr ? 'right' : 'left' }}; }

        /* Top Banner */
        .top-bar {
            width: 100%;
            border-bottom: 3px solid #4338ca;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand { font-size: 22px; font-weight: bold; color: #4338ca; }
        .brand-sub { font-size: 9px; color: #64748b; }
        .doc-title { font-size: 14px; font-weight: bold; color: #0f172a; }
        .doc-meta { font-size: 9px; color: #475569; margin-top: 2px; }

        /* Student Identity Box */
        .id-box {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
        .id-table { width: 100%; border-collapse: collapse; }
        .id-table td { padding: 3px 6px; vertical-align: top; text-align: {{ $isAr ? 'right' : 'left' }}; }
        .student-title { font-size: 15px; font-weight: bold; color: #0f172a; }
        .lbl { font-size: 8.5px; color: #64748b; display: block; }
        .val { font-size: 10.5px; font-weight: bold; color: #1e293b; }

        /* Evaluation Banner */
        .eval-box {
            width: 100%;
            border-radius: 6px;
            padding: 9px 12px;
            margin-bottom: 14px;
            border: 1px solid #e2e8f0;
            background: {{ $tierBg }};
        }
        .eval-table { width: 100%; border-collapse: collapse; }
        .eval-title { font-size: 12px; font-weight: bold; color: {{ $tierColor }}; }
        .eval-note { font-size: 9.5px; color: #334155; margin-top: 2px; }
        .eval-score { font-size: 20px; font-weight: bold; color: {{ $tierColor }}; text-align: center; }

        /* KPI Strip */
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin-bottom: 14px; }
        .kpi-cell {
            width: 20%;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 6px;
            text-align: center;
        }
        .kpi-num { font-size: 15px; font-weight: bold; display: block; }
        .kpi-lbl { font-size: 8.5px; color: #64748b; display: block; margin-top: 2px; }

        /* Sections & Tables */
        .section { margin-bottom: 14px; page-break-inside: avoid; }
        .sec-title {
            font-size: 12px;
            font-weight: bold;
            color: #1e1b4b;
            background: #eef2ff;
            border-{{ $isAr ? 'right' : 'left' }}: 4px solid #4338ca;
            padding: 5px 10px;
            margin-bottom: 8px;
            text-align: {{ $isAr ? 'right' : 'left' }};
        }

        table.data { width: 100%; border-collapse: collapse; font-size: 10px; }
        table.data th {
            background: #f1f5f9;
            color: #334155;
            font-size: 9px;
            font-weight: bold;
            padding: 6px 7px;
            border-bottom: 1.5px solid #cbd5e1;
            text-align: {{ $isAr ? 'right' : 'left' }};
        }
        table.data td {
            padding: 6px 7px;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
            text-align: {{ $isAr ? 'right' : 'left' }};
        }

        /* Progress Bar */
        .bar-wrap { width: 65px; height: 6px; background: #e2e8f0; border-radius: 3px; display: inline-block; vertical-align: middle; overflow: hidden; }
        .bar-fill { height: 6px; border-radius: 3px; }

        .badge { display: inline-block; padding: 2px 6px; border-radius: 8px; font-size: 8.5px; font-weight: bold; }
        .b-green { background: #d1fae5; color: #065f46; }
        .b-amber { background: #fef3c7; color: #92400e; }
        .b-red   { background: #fee2e2; color: #991b1b; }
        .b-blue  { background: #dbeafe; color: #1e40af; }
        .b-gray  { background: #f1f5f9; color: #475569; }

        /* Official Footer */
        .sign-table { width: 100%; margin-top: 18px; border-top: 1.5px solid #cbd5e1; padding-top: 10px; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
<div class="page">

    {{-- Official Header --}}
    <table class="top-bar">
        <tr>
            <td style="text-align: left; vertical-align: middle;">
                <div class="brand">3lemne</div>
                <div class="brand-sub">{{ $t('Official Academic Performance Record', 'سجل الأداء الأكاديمي الرسمي') }}</div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <div class="doc-title">{{ $t('Comprehensive Student Transcript', 'التقرير الأكاديمي الشامل للطالب') }}</div>
                <div class="doc-meta">{{ $t('Report ID:', 'رقم التقرير:') }} {{ $reportRef }} | {{ $t('Issued:', 'تاريخ الإصدار:') }} {{ now()->format('Y-m-d H:i') }}</div>
            </td>
        </tr>
    </table>

    {{-- Student Identity --}}
    <div class="id-box">
        <table class="id-table">
            <tr>
                <td style="width: 34%;">
                    <span class="lbl">{{ $t('Student Full Name', 'اسم الطالب بالكامل') }}</span>
                    <span class="student-title">{{ $shape($student->full_name) }}</span>
                </td>
                <td style="width: 22%;">
                    <span class="lbl">{{ $t('Student Mobile', 'هاتف الطالب') }}</span>
                    <span class="val">{{ $student->phone ?? '—' }}</span>
                </td>
                <td style="width: 22%;">
                    <span class="lbl">{{ $t('Guardian Mobile', 'هاتف ولي الأمر') }}</span>
                    <span class="val">{{ $student->parents_phone ?? '—' }}</span>
                </td>
                <td style="width: 22%;">
                    <span class="lbl">{{ $t('Student ID / Subjects', 'رقم القيد / المواد') }}</span>
                    <span class="val">#{{ $student->id }} ({{ $subjects->count() }})</span>
                </td>
            </tr>
        </table>
    </div>

    {{-- Academic Evaluation Summary --}}
    <div class="eval-box">
        <table class="eval-table">
            <tr>
                <td style="width: 78%; text-align: {{ $isAr ? 'right' : 'left' }}; vertical-align: middle;">
                    <div class="eval-title">{{ $t('Academic Standing:', 'التقييم العام:') }} {{ $tierLabel }}</div>
                    <div class="eval-note">{{ $tierNote }}</div>
                </td>
                <td style="width: 22%; vertical-align: middle;">
                    <div class="eval-score">{{ $overallPct !== null ? $overallPct . '%' : '—' }}</div>
                    <div style="font-size: 8px; color: #475569; text-align: center;">{{ $t('Overall Average', 'المعدل العام') }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- KPI Strip --}}
    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <span class="kpi-num" style="color: #4338ca;">{{ $subjects->count() }}</span>
                <span class="kpi-lbl">{{ $t('Enrolled Subjects', 'المواد المسجلة') }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-num" style="color: #059669;">{{ $quizAttempts->count() }}</span>
                <span class="kpi-lbl">{{ $t('Quizzes Completed', 'اختبارات مكتملة') }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-num" style="color: #dc2626;">{{ $missedTotal }}</span>
                <span class="kpi-lbl">{{ $t('Quizzes Missed', 'اختبارات فائتة') }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-num" style="color: #2563eb;">{{ $submissions->whereIn('status', ['submitted', 'graded'])->count() }}</span>
                <span class="kpi-lbl">{{ $t('Assignments Done', 'واجبات مسلمة') }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-num" style="color: #d97706;">{{ !empty($certificates) ? $certificates->count() : 0 }}</span>
                <span class="kpi-lbl">{{ $t('Certificates', 'الشهادات') }}</span>
            </td>
        </tr>
    </table>

    {{-- Executive Per-Subject Breakdown --}}
    @if(!empty($subjectSummaries) && $subjectSummaries->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Executive Summary by Subject & Teacher', 'ملخص الأداء حسب المادة والمدرس') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Instructor', 'المدرس') }}</th>
                        <th>{{ $t('Quizzes (Taken / Missed)', 'الاختبارات (تم / فائت)') }}</th>
                        <th>{{ $t('Quiz Avg', 'متوسط الاختبارات') }}</th>
                        <th>{{ $t('Assignments', 'الواجبات') }}</th>
                        <th>{{ $t('Assign Avg', 'متوسط الواجبات') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subjectSummaries as $row)
                        @php
                            $qPct = $row['quiz_avg_pct'];
                            $qColor = $qPct === null ? '#94a3b8' : ($qPct >= 75 ? '#10b981' : ($qPct >= 55 ? '#f59e0b' : '#ef4444'));
                        @endphp
                        <tr>
                            <td><strong>{{ $shape($row['subject_name']) }}</strong></td>
                            <td>{{ $shape($row['teacher_name']) }}</td>
                            <td>
                                <span class="badge b-green">{{ $row['quizzes_taken'] }}</span>
                                @if($row['quizzes_missed'] > 0)
                                    <span class="badge b-red">{{ $row['quizzes_missed'] }}</span>
                                @else
                                    <span class="badge b-gray">0</span>
                                @endif
                            </td>
                            <td>
                                @if($qPct !== null)
                                    <span class="bar-wrap"><span class="bar-fill" style="width: {{ min($qPct, 100) }}%; background: {{ $qColor }};"></span></span>
                                    <strong>{{ $qPct }}%</strong>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $row['assignments_count'] }}</td>
                            <td>{{ $row['assign_avg_pct'] !== null ? $row['assign_avg_pct'] . '%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Per-Unit Evaluation --}}
    @if(!empty($unitEvaluations) && $unitEvaluations->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Unit-by-Unit Mastery Evaluation', 'تقييم الطالب على كل وحدة دراسية') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Unit', 'الوحدة') }}</th>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Correct / Total', 'الإجابات الصحيحة') }}</th>
                        <th>{{ $t('Mastery %', 'نسبة الإتقان') }}</th>
                        <th>{{ $t('Evaluation', 'التقييم') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unitEvaluations as $unit)
                        @php
                            $uPct = $unit['pct'];
                            $uColor = $uPct >= 80 ? '#10b981' : ($uPct >= 60 ? '#f59e0b' : '#ef4444');
                            $uBadge = $uPct >= 80 ? 'b-green' : ($uPct >= 60 ? 'b-amber' : 'b-red');
                            $uLabel = $uPct >= 80 ? $t('Mastered', 'ممتاز') : ($uPct >= 60 ? $t('Good', 'جيد') : $t('Needs Review', 'يحتاج مراجعة'));
                        @endphp
                        <tr>
                            <td><strong>{{ $shape($unit['unit_name']) }}</strong></td>
                            <td>{{ $shape($unit['subject_name']) }}</td>
                            <td>{{ $unit['correct_count'] }} / {{ $unit['total_answered'] }}</td>
                            <td>
                                <span class="bar-wrap"><span class="bar-fill" style="width: {{ min($uPct, 100) }}%; background: {{ $uColor }};"></span></span>
                                <strong>{{ $uPct }}%</strong>
                            </td>
                            <td><span class="badge {{ $uBadge }}">{{ $uLabel }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Detailed Completed Quizzes --}}
    @if($quizAttempts->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Detailed Quiz Results', 'تفاصيل درجات الاختبارات') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Quiz Title', 'الاختبار') }}</th>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Score', 'الدرجة') }}</th>
                        <th>{{ $t('Percentage', 'النسبة') }}</th>
                        <th>{{ $t('Date', 'التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($quizAttempts as $attempt)
                        @php
                            $tot = (float) ($attempt->quiz?->total_score ?? 0);
                            $pct = ($attempt->score !== null && $tot > 0) ? round(($attempt->score / $tot) * 100, 1) : null;
                        @endphp
                        <tr>
                            <td>{{ $shape($attempt->quiz?->title) }}</td>
                            <td>{{ $shape($attempt->quiz?->subject?->name) }}</td>
                            <td><strong>{{ $attempt->score !== null ? $attempt->score . ' / ' . ($tot ?: 100) : '—' }}</strong></td>
                            <td>
                                @if($pct !== null)
                                    <span class="badge {{ $pct >= 75 ? 'b-green' : ($pct >= 50 ? 'b-amber' : 'b-red') }}">{{ $pct }}%</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $attempt->submitted_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Missed & Upcoming Quizzes --}}
    @if(!empty($untakenQuizzes) && $untakenQuizzes->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Missed & Upcoming Quizzes', 'الاختبارات الفائتة والقادمة') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Quiz Title', 'الاختبار') }}</th>
                        <th>{{ $t('Subject & Teacher', 'المادة والمدرس') }}</th>
                        <th>{{ $t('Scheduled Time', 'الموعد المحدد') }}</th>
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
                                <span class="badge {{ $ended ? 'b-red' : 'b-amber' }}">
                                    {{ $ended ? $t('Missed', 'فاته') : $t('Upcoming', 'قادم') }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Assignments (All active assignments: submitted, graded, pending, or missed) --}}
    @php
        $assignmentsList = !empty($allAssignments) ? $allAssignments : collect();
    @endphp
    @if($assignmentsList->isNotEmpty() || $submissions->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Assignments & Homework Record (Detailed)', 'سجل الواجبات والتكليفات التفصيلي') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Assignment', 'الواجب') }}</th>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Status', 'الحالة') }}</th>
                        <th>{{ $t('Score', 'الدرجة') }}</th>
                        <th>{{ $t('Due / Submitted', 'الموعد / التسليم') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @if($assignmentsList->isNotEmpty())
                        @foreach($assignmentsList as $assign)
                            @php
                                $sub = !empty($submissionsByAssignment) ? $submissionsByAssignment->get($assign->id) : null;
                                $status = $sub?->status ?? ($assign->due_time && $assign->due_time->isPast() ? 'missed' : 'pending');
                                $statusMap = ['submitted'=>'b-blue','graded'=>'b-green','late'=>'b-amber','missed'=>'b-red','pending'=>'b-gray'];
                                $statusAr = ['submitted'=>'مسلّم','graded'=>'متصحح','late'=>'متأخر','missed'=>'لم يسلّم (فائت)','pending'=>'قيد الانتظار'];
                                $statusEn = ['submitted'=>'Submitted','graded'=>'Graded','late'=>'Late','missed'=>'Missed','pending'=>'Pending'];
                                $pts = (float) ($assign->total_points ?? 100);
                                $sPct = ($sub && $sub->score !== null && $pts > 0) ? round(($sub->score / $pts) * 100, 1) : null;
                            @endphp
                            <tr>
                                <td>{{ $shape($assign->title) }}</td>
                                <td>{{ $shape($assign->subject?->name) }}</td>
                                <td><span class="badge {{ $statusMap[$status] ?? 'b-gray' }}">{{ $isAr ? $shape($statusAr[$status] ?? $status) : ($statusEn[$status] ?? $status) }}</span></td>
                                <td>
                                    @if($sub && $sub->score !== null)
                                        <strong>{{ $sub->score }}</strong> / {{ $pts }} ({{ $sPct }}%)
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ ($sub?->submitted_at ?? $assign->due_time)?->format('Y-m-d') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    @else
                        @foreach($submissions as $sub)
                            @php
                                $statusMap = ['submitted'=>'b-blue','graded'=>'b-green','late'=>'b-amber','missed'=>'b-red','pending'=>'b-gray'];
                                $statusAr = ['submitted'=>'مسلّم','graded'=>'متصحح','late'=>'متأخر','missed'=>'فاته','pending'=>'معلق'];
                                $statusEn = ['submitted'=>'Submitted','graded'=>'Graded','late'=>'Late','missed'=>'Missed','pending'=>'Pending'];
                            @endphp
                            <tr>
                                <td>{{ $shape($sub->assignment?->title) }}</td>
                                <td>{{ $shape($sub->assignment?->subject?->name) }}</td>
                                <td><span class="badge {{ $statusMap[$sub->status] ?? 'b-gray' }}">{{ $isAr ? $shape($statusAr[$sub->status] ?? $sub->status) : ($statusEn[$sub->status] ?? $sub->status) }}</span></td>
                                <td>{{ $sub->score !== null ? $sub->score . ' / ' . ($sub->assignment?->total_points ?? 100) : '—' }}</td>
                                <td>{{ $sub->submitted_at?->format('Y-m-d') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    @endif

    {{-- Official Certificates --}}
    @if(!empty($certificates) && $certificates->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Verified Certificates & Honors', 'الشهادات والتكريمات المعتمدة') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Certificate', 'الشهادة') }}</th>
                        <th>{{ $t('Issued By', 'المدرس المانح') }}</th>
                        <th>{{ $t('Subject', 'المادة') }}</th>
                        <th>{{ $t('Grade', 'التقدير') }}</th>
                        <th>{{ $t('Verification Code', 'كود التحقق') }}</th>
                        <th>{{ $t('Date', 'التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($certificates as $cert)
                        <tr>
                            <td><strong>{{ $shape($cert->title) }}</strong></td>
                            <td>{{ $shape($cert->teacher?->name) }}</td>
                            <td>{{ $shape($cert->subject?->name) }}</td>
                            <td>{{ $shape($cert->score_text) }}</td>
                            <td><code>{{ $cert->issued_code }}</code></td>
                            <td>{{ $cert->issued_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Official Footer --}}
    <table class="sign-table">
        <tr>
            <td style="text-align: left;">3lemne Education Platform (3lemne.com)</td>
            <td style="text-align: center;">{{ $t('Verified Electronic Academic Record', 'سجل أكاديمي إلكتروني موثق') }}</td>
            <td style="text-align: right;">{{ $reportRef }}</td>
        </tr>
    </table>

</div>
</body>
</html>
