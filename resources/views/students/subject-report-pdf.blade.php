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

    $pctList = collect();
    foreach ($attemptsByQuiz as $a) {
        if ($a->is_completed && $a->score !== null) {
            $q = $quizzes->firstWhere('id', $a->quiz_id);
            $tot = (float) ($q?->total_score ?? 0);
            if ($tot > 0) {
                $pctList->push(min(100, ($a->score / $tot) * 100));
            }
        }
    }
    foreach ($submissions as $s) {
        $tot = (float) ($s->assignment?->total_points ?? 0);
        if ($s->score !== null && $tot > 0) {
            $pctList->push(min(100, ($s->score / $tot) * 100));
        }
    }
    $subjectOverallPct = $pctList->isNotEmpty() ? round($pctList->avg(), 1) : null;

    if ($subjectOverallPct === null) {
        $tierLabel = $t('Pending Evaluation', 'قيد التقييم');
        $tierColor = '#475569';
        $tierBg = '#f1f5f9';
    } elseif ($subjectOverallPct >= 85) {
        $tierLabel = $t('Excellent Standing', 'مستوى ممتاز');
        $tierColor = '#065f46';
        $tierBg = '#d1fae5';
    } elseif ($subjectOverallPct >= 75) {
        $tierLabel = $t('Very Good Standing', 'مستوى جيد جدًا');
        $tierColor = '#1e40af';
        $tierBg = '#dbeafe';
    } elseif ($subjectOverallPct >= 60) {
        $tierLabel = $t('Satisfactory Standing', 'مستوى جيد — يحتاج متابعة');
        $tierColor = '#92400e';
        $tierBg = '#fef3c7';
    } else {
        $tierLabel = $t('Needs Academic Follow-up', 'يحتاج متابعة عاجلة');
        $tierColor = '#991b1b';
        $tierBg = '#fee2e2';
    }

    $takenCount = $attemptsByQuiz->where('is_completed', true)->count();
    $missedCount = $quizzes->filter(fn ($q) => !($attemptsByQuiz->get($q->id)?->is_completed) && $q->end_time && $q->end_time->isPast())->count();
    $reportRef = 'SUB-' . $subject->id . '-' . $student->id . '-' . now()->format('Ymd');
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $isAr ? 'تقرير المادة الرسمي — ' . $student->full_name : 'Official Subject Report — ' . $student->full_name }}</title>
    <style>
        @page { margin: 18px 20px; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #0f172a; font-size: 10.5px; background: #fff; line-height: 1.45; }
        .page { padding: 6px 8px; }
        .top-bar { width: 100%; border-bottom: 3px solid #4338ca; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 22px; font-weight: bold; color: #4338ca; }
        .brand-sub { font-size: 9px; color: #64748b; }
        .doc-title { font-size: 14px; font-weight: bold; color: #0f172a; }
        .doc-meta { font-size: 9px; color: #475569; margin-top: 2px; }

        .id-box { width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; margin-bottom: 12px; }
        .id-table { width: 100%; border-collapse: collapse; }
        .id-table td { padding: 3px 6px; text-align: {{ $isAr ? 'right' : 'left' }}; }
        .lbl { font-size: 8.5px; color: #64748b; display: block; }
        .val { font-size: 10.5px; font-weight: bold; color: #1e293b; }

        .eval-box { width: 100%; border-radius: 6px; padding: 9px 12px; margin-bottom: 14px; border: 1px solid #e2e8f0; background: {{ $tierBg }}; }
        .eval-title { font-size: 12px; font-weight: bold; color: {{ $tierColor }}; }
        .eval-score { font-size: 20px; font-weight: bold; color: {{ $tierColor }}; text-align: center; }

        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin-bottom: 14px; }
        .kpi-cell { width: 25%; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 6px; text-align: center; }
        .kpi-num { font-size: 15px; font-weight: bold; display: block; }
        .kpi-lbl { font-size: 8.5px; color: #64748b; display: block; margin-top: 2px; }

        .section { margin-bottom: 14px; page-break-inside: avoid; }
        .sec-title {
            font-size: 12px; font-weight: bold; color: #1e1b4b; background: #eef2ff;
            border-{{ $isAr ? 'right' : 'left' }}: 4px solid #4338ca; padding: 5px 10px; margin-bottom: 8px;
            text-align: {{ $isAr ? 'right' : 'left' }};
        }
        table.data { width: 100%; border-collapse: collapse; font-size: 10px; }
        table.data th { background: #f1f5f9; color: #334155; font-size: 9px; font-weight: bold; padding: 6px 7px; border-bottom: 1.5px solid #cbd5e1; text-align: {{ $isAr ? 'right' : 'left' }}; }
        table.data td { padding: 6px 7px; border-bottom: 1px solid #e2e8f0; color: #1e293b; text-align: {{ $isAr ? 'right' : 'left' }}; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 8px; font-size: 8.5px; font-weight: bold; }
        .b-green { background: #d1fae5; color: #065f46; }
        .b-amber { background: #fef3c7; color: #92400e; }
        .b-red   { background: #fee2e2; color: #991b1b; }
        .sign-table { width: 100%; margin-top: 18px; border-top: 1.5px solid #cbd5e1; padding-top: 10px; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
<div class="page">
    <table class="top-bar">
        <tr>
            <td style="text-align: left;"><div class="brand">3lemne</div><div class="brand-sub">{{ $t('Subject Progress Report', 'تقرير متابعة المادة') }}</div></td>
            <td style="text-align: right;">
                <div class="doc-title">{{ $t('Guardian & School Report', 'تقرير ولي الأمر والمدرسة') }}</div>
                <div class="doc-meta">{{ $reportRef }} | {{ now()->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

    <div class="id-box">
        <table class="id-table">
            <tr>
                <td style="width: 30%;"><span class="lbl">{{ $t('Student', 'الطالب') }}</span><span class="val">{{ $shape($student->full_name) }}</span></td>
                <td style="width: 25%;"><span class="lbl">{{ $t('Subject', 'المادة') }}</span><span class="val">{{ $shape($subject->name) }}</span></td>
                <td style="width: 25%;"><span class="lbl">{{ $t('Instructor', 'المدرس') }}</span><span class="val">{{ $shape($subject->teacher?->name) }}</span></td>
                <td style="width: 20%;"><span class="lbl">{{ $t('Guardian Phone', 'ولي الأمر') }}</span><span class="val">{{ $student->parents_phone ?? '—' }}</span></td>
            </tr>
        </table>
    </div>

    <div class="eval-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 78%; text-align: {{ $isAr ? 'right' : 'left' }}; vertical-align: middle;">
                    <div class="eval-title">{{ $t('Subject Evaluation:', 'تقييم المادة:') }} {{ $tierLabel }}</div>
                </td>
                <td style="width: 22%; vertical-align: middle;">
                    <div class="eval-score">{{ $subjectOverallPct !== null ? $subjectOverallPct . '%' : '—' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><span class="kpi-num" style="color: #059669;">{{ $takenCount }}</span><span class="kpi-lbl">{{ $t('Quizzes Taken', 'اختبارات مكتملة') }}</span></td>
            <td class="kpi-cell"><span class="kpi-num" style="color: #dc2626;">{{ $missedCount }}</span><span class="kpi-lbl">{{ $t('Quizzes Missed', 'اختبارات فائتة') }}</span></td>
            <td class="kpi-cell"><span class="kpi-num" style="color: #2563eb;">{{ $submissions->count() }}</span><span class="kpi-lbl">{{ $t('Assignments', 'الواجبات المسلمة') }}</span></td>
            <td class="kpi-cell"><span class="kpi-num" style="color: #d97706;">{{ $certificates->count() }}</span><span class="kpi-lbl">{{ $t('Certificates', 'الشهادات') }}</span></td>
        </tr>
    </table>

    <div class="section">
        <div class="sec-title">{{ $t('Quizzes Record', 'سجل الاختبارات') }}</div>
        @if($quizzes->isEmpty())
            <p style="color:#64748b; text-align: {{ $isAr ? 'right' : 'left' }};">{{ $t('No quizzes recorded for this subject yet.', 'لا توجد اختبارات مسجلة لهذه المادة حتى الآن.') }}</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Quiz', 'الاختبار') }}</th>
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
                                    <span class="badge b-green">{{ $t('Completed', 'تم الدخول') }}</span>
                                @elseif($isEnded)
                                    <span class="badge b-red">{{ $t('Missed', 'لم يدخل') }}</span>
                                @else
                                    <span class="badge b-amber">{{ $t('Upcoming', 'قادم') }}</span>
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

    @if(!empty($unitEvaluations) && $unitEvaluations->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Unit-by-Unit Mastery Evaluation', 'تقييم الطالب على كل وحدة دراسية') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Unit', 'الوحدة') }}</th>
                        <th>{{ $t('Correct / Total', 'الإجابات الصحيحة') }}</th>
                        <th>{{ $t('Mastery %', 'نسبة الإتقان') }}</th>
                        <th>{{ $t('Evaluation', 'التقييم') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unitEvaluations as $unit)
                        @php
                            $uPct = $unit['pct'];
                            $uBadge = $uPct >= 80 ? 'b-green' : ($uPct >= 60 ? 'b-amber' : 'b-red');
                            $uLabel = $uPct >= 80 ? $t('Mastered', 'ممتاز') : ($uPct >= 60 ? $t('Good', 'جيد') : $t('Needs Review', 'يحتاج مراجعة'));
                        @endphp
                        <tr>
                            <td><strong>{{ $shape($unit['unit_name']) }}</strong></td>
                            <td>{{ $unit['correct_count'] }} / {{ $unit['total_answered'] }}</td>
                            <td><strong>{{ $uPct }}%</strong></td>
                            <td><span class="badge {{ $uBadge }}">{{ $uLabel }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="section">
        <div class="sec-title">{{ $t('Assignments Record (Detailed)', 'سجل الواجبات التفصيلي') }}</div>
        @php $assignmentsList = !empty($allAssignments) ? $allAssignments : collect(); @endphp
        @if($assignmentsList->isEmpty() && $submissions->isEmpty())
            <p style="color:#64748b; text-align: {{ $isAr ? 'right' : 'left' }};">{{ $t('No assignments recorded for this subject.', 'لا توجد واجبات مسجلة لهذه المادة.') }}</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Assignment', 'الواجب') }}</th>
                        <th>{{ $t('Due / Submitted', 'الموعد / التسليم') }}</th>
                        <th>{{ $t('Status', 'الحالة') }}</th>
                        <th>{{ $t('Score', 'الدرجة') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assignmentsList as $assign)
                        @php
                            $sub = !empty($submissionsByAssignment) ? $submissionsByAssignment->get($assign->id) : null;
                            $status = $sub?->status ?? ($assign->due_time && $assign->due_time->isPast() ? 'missed' : 'pending');
                            $statusMap = ['submitted'=>'b-green','graded'=>'b-green','late'=>'b-amber','missed'=>'b-red','pending'=>'b-amber'];
                            $statusAr = ['submitted'=>'مسلّم','graded'=>'متصحح','late'=>'متأخر','missed'=>'لم يسلّم','pending'=>'قيد الانتظار'];
                            $statusEn = ['submitted'=>'Submitted','graded'=>'Graded','late'=>'Late','missed'=>'Missed','pending'=>'Pending'];
                        @endphp
                        <tr>
                            <td>{{ $shape($assign->title) }}</td>
                            <td>{{ ($sub?->submitted_at ?? $assign->due_time)?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td><span class="badge {{ $statusMap[$status] ?? 'b-amber' }}">{{ $isAr ? $shape($statusAr[$status] ?? $status) : ($statusEn[$status] ?? $status) }}</span></td>
                            <td>{{ ($sub && $sub->score !== null) ? $sub->score . ' / ' . ($assign->total_points ?? 100) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($certificates->isNotEmpty())
        <div class="section">
            <div class="sec-title">{{ $t('Certificates Issued', 'الشهادات الصادرة') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>{{ $t('Certificate', 'الشهادة') }}</th>
                        <th>{{ $t('Grade', 'التقدير') }}</th>
                        <th>{{ $t('Verification Code', 'كود التحقق') }}</th>
                        <th>{{ $t('Date', 'التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($certificates as $cert)
                        <tr>
                            <td><strong>{{ $shape($cert->title) }}</strong></td>
                            <td>{{ $shape($cert->score_text) }}</td>
                            <td><code>{{ $cert->issued_code }}</code></td>
                            <td>{{ $cert->issued_at?->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <table class="sign-table">
        <tr>
            <td style="text-align: left;">3lemne Platform — {{ $shape($subject->name) }}</td>
            <td style="text-align: center;">{{ $t('Official Subject Report', 'تقرير مادة رسمي') }}</td>
            <td style="text-align: right;">{{ $reportRef }}</td>
        </tr>
    </table>
</div>
</body>
</html>
