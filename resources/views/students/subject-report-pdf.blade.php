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

    $shapeParagraph = function (?string $text, int $maxChars = 90) use ($arabic): string {
        if ($text === null || $text === '') {
            return '—';
        }
        if ($arabic && preg_match('/\p{Arabic}/u', $text)) {
            return nl2br(e($arabic->utf8Glyphs($text, $maxChars, true, true)));
        }
        return e($text);
    };

    $displayName = $displayName ?? $student->full_name;
    $displayParentsPhone = $displayParentsPhone ?? $student->parents_phone;
    $groupName = $groupName ?? null;
    $hasPaidThisMonth = $hasPaidThisMonth ?? false;
    $perQuizAvg = $perQuizAvg ?? [];
    $classAvgPct = $classAvgPct ?? null;
    $highestPct = $highestPct ?? null;
    $studentRankPercentile = $studentRankPercentile ?? null;
    $studentRankPosition = $studentRankPosition ?? null;
    $rankedCount = $rankedCount ?? 0;
    $totalActiveMaterials = $totalActiveMaterials ?? 0;
    $watchedMaterialsCount = $watchedMaterialsCount ?? 0;
    $totalVideoViewsCount = $totalVideoViewsCount ?? 0;
    $videoCoveragePct = $videoCoveragePct ?? null;
    $totalSessionsCount = $totalSessionsCount ?? 0;

    // 1. Overall percentage from real quiz attempts & graded assignments
    $quizzesById = $quizzes->keyBy('id');
    $pctList = collect();
    $weakestQuiz = null;
    $weakestQuizPct = 101;
    $totalEarnedQuizScore = 0.0;
    $totalPossibleQuizScore = 0.0;

    foreach ($attemptsByQuiz as $a) {
        if ($a->is_completed && $a->score !== null) {
            $q = $quizzesById->get($a->quiz_id);
            $tot = (float) ($q?->total_score ?? 0);
            if ($tot > 0) {
                $pct = min(100, ($a->score / $tot) * 100);
                $pctList->push($pct);
                $totalEarnedQuizScore += (float) $a->score;
                $totalPossibleQuizScore += $tot;
                if ($pct < $weakestQuizPct) {
                    $weakestQuizPct = $pct;
                    $weakestQuiz = $q;
                }
            }
        }
    }
    foreach ($submissions as $s) {
        $tot = (float) ($s->assignment?->total_points ?? 0);
        if ($s->score !== null && $tot > 0) {
            $pctList->push(min(100, ($s->score / $tot) * 100));
        }
    }

    $subjectOverallPct = $pctList->isNotEmpty() ? round($pctList->avg()) : null;
    $donutPct = $subjectOverallPct ?? 0;

    $fontRegularPath = str_replace('\\', '/', public_path('fonts/Tajawal-Regular.ttf'));
    $fontBoldPath = str_replace('\\', '/', public_path('fonts/Tajawal-Bold.ttf'));
    $hasTajawal = is_file(public_path('fonts/Tajawal-Regular.ttf')) && is_file(public_path('fonts/Tajawal-Bold.ttf'));

    // 2. Standing tier & dynamic colors
    if ($subjectOverallPct === null) {
        $tierLabel = $t('Pending Evaluation', 'قيد التقييم');
        $tierSub = $t('Waiting for graded tasks', 'بانتظار إكمال التقييمات');
        $tierColor = '#475569';
        $ringColor = '#64748b';
    } elseif ($subjectOverallPct >= 85) {
        $tierLabel = $t('Excellent Standing', 'مستوى ممتاز');
        $tierSub = $t('Outstanding academic progress', 'تقدم أكاديمي متميز ومشرف');
        $tierColor = '#0f6b47';
        $ringColor = '#10b981';
    } elseif ($subjectOverallPct >= 75) {
        $tierLabel = $t('Very Good Standing', 'مستوى جيد جدًا');
        $tierSub = $t('Strong consistency & mastery', 'التزام قوي وتقدم واضح');
        $tierColor = '#163c63';
        $ringColor = '#1e5a96';
    } elseif ($subjectOverallPct >= 60) {
        $tierLabel = $t('Satisfactory Standing', 'مستوى مرضٍ');
        $tierSub = $t('Room for further growth', 'هناك مجال للتطور والتحسن');
        $tierColor = '#163c63';
        $ringColor = '#c99b32';
    } else {
        $tierLabel = $t('Needs Follow-up', 'يحتاج متابعة');
        $tierSub = $t('Requires closer academic support', 'يتطلب دعمًا ومراجعة منتظمة');
        $tierColor = '#991b1b';
        $ringColor = '#dc2626';
    }

    // 3. Achievement metrics
    $totalQuizzes = $quizzes->count();
    $takenCount = $attemptsByQuiz->where('is_completed', true)->count();
    $missedCount = $quizzes->filter(fn ($q) => !($attemptsByQuiz->get($q->id)?->is_completed) && $q->end_time && $q->end_time->isPast())->count();
    $missedPct = $totalQuizzes > 0 ? round(($missedCount / $totalQuizzes) * 100) : 0;

    $totalAssignments = $allAssignments->count();
    $submittedAssignmentsCount = $allAssignments->filter(fn ($asg) => in_array($submissionsByAssignment->get($asg->id)?->status, ['submitted', 'graded'], true))->count();
    $missingAssignmentsCount = $allAssignments->filter(function ($asg) use ($submissionsByAssignment) {
        $sub = $submissionsByAssignment->get($asg->id);
        return !$sub && $asg->due_time && $asg->due_time->isPast();
    })->count();
    $assignmentPct = $totalAssignments > 0 ? round(($submittedAssignmentsCount / $totalAssignments) * 100) : null;

    // Platform activity score (average of available real engagement rates)
    $activityComponents = collect();
    if ($totalQuizzes > 0) {
        $activityComponents->push(round(($takenCount / $totalQuizzes) * 100));
    }
    if ($totalAssignments > 0) {
        $activityComponents->push(round(($submittedAssignmentsCount / $totalAssignments) * 100));
    }
    if ($videoCoveragePct !== null) {
        $activityComponents->push($videoCoveragePct);
    }
    $platformActivityPct = $activityComponents->isNotEmpty() ? round($activityComponents->avg()) : null;

    $activityLabel = $platformActivityPct === null
        ? $t('No data', 'لا توجد بيانات')
        : ($platformActivityPct >= 80
            ? $t('Continuous', 'مستمر')
            : ($platformActivityPct >= 50 ? $t('Moderate', 'متوسط') : $t('Needs Effort', 'يحتاج التزام')));

    $studentCode = 'STU-' . str_pad((string) $student->id, 5, '0', STR_PAD_LEFT);
    $reportRef = 'REP-' . now()->format('Y') . '-' . $subject->id . '-' . now()->format('md');
    $issueDate = now()->format('Y-m-d');
    $enrollmentStatus = $hasPaidThisMonth
        ? $t('Regular / Active', 'منتظم ومفعل')
        : $t('Enrolled', 'مسجل بالمادة');

    // 4. Dynamic Behavioral Evaluation & Recommendations (100% data-driven)
    $disciplineLabel = $platformActivityPct === null
        ? $t('Pending', 'قيد المتابعة')
        : ($platformActivityPct >= 80 && $missedCount === 0
            ? $t('Excellent', 'ممتاز')
            : ($platformActivityPct >= 55 ? $t('Good', 'جيد') : $t('Needs Improvement', 'يحتاج متابعة')));

    $taskCommitmentLabel = $totalAssignments === 0
        ? $t('No tasks yet', 'لا توجد مهام بعد')
        : ($assignmentPct >= 80
            ? $t('Committed', 'ملتزم')
            : ($assignmentPct >= 50 ? $t('Moderate', 'متوسط') : $t('Needs Monitoring', 'يحتاج متابعة')));

    $weakestUnit = $unitEvaluations->sortBy('pct')->first();
    $recommendationLinesAr = [];
    $recommendationLinesEn = [];
    $enSubjectName = $shape($subject->name);

    if ($subjectOverallPct === null) {
        $recommendationLinesAr[] = 'لم يُسجل للطالب تقييمات مكتملة بعد في مادة ' . $subject->name . '.';
        $recommendationLinesEn[] = 'No completed assessments are recorded yet for ' . $enSubjectName . '.';
    } elseif ($subjectOverallPct >= 85) {
        $recommendationLinesAr[] = 'يُظهر الطالب أداءً ممتازًا ومستوى متقدمًا في مادة ' . $subject->name . ' (' . $subjectOverallPct . '%).';
        $recommendationLinesEn[] = 'The student demonstrates excellent mastery and high performance in ' . $enSubjectName . ' (' . $subjectOverallPct . '%).';
    } elseif ($subjectOverallPct >= 75) {
        $recommendationLinesAr[] = 'يُظهر الطالب مستوى جيدًا جدًا ومستقرًا في مادة ' . $subject->name . ' (' . $subjectOverallPct . '%) مع فرصة قريبة للوصول للامتياز.';
        $recommendationLinesEn[] = 'The student shows very good and steady performance in ' . $enSubjectName . ' (' . $subjectOverallPct . '%) with strong potential to reach excellence.';
    } elseif ($subjectOverallPct >= 60) {
        $recommendationLinesAr[] = 'الطالب منتظم في حضور الاختبارات، ومستواه الأكاديمي مرضٍ حاليًا (' . $subjectOverallPct . '%) مع مجال واضح للتطور عبر المراجعة المنتظمة.';
        $recommendationLinesEn[] = 'The student shows good commitment to taking exams, and holds a satisfactory academic level (' . $subjectOverallPct . '%) with clear room to grow through regular review.';
    } else {
        $recommendationLinesAr[] = 'يحتاج الطالب إلى مزيد من التركيز والمراجعة المنتظمة لتحسين درجاته في مادة ' . $subject->name . ' (' . $subjectOverallPct . '%).';
        $recommendationLinesEn[] = 'The student needs focused review and regular practice to improve grades in ' . $enSubjectName . ' (' . $subjectOverallPct . '%).';
    }

    if ($missingAssignmentsCount > 0 || ($totalAssignments > 0 && $assignmentPct < 100)) {
        $recommendationLinesAr[] = 'يُوصى بتسليم الواجبات المتبقية (' . ($totalAssignments - $submittedAssignmentsCount) . ' من ' . $totalAssignments . ') لتحسين التقييم الإجمالي.';
        $recommendationLinesEn[] = 'Immediate follow-up is recommended to complete remaining assignments (' . ($totalAssignments - $submittedAssignmentsCount) . ' of ' . $totalAssignments . ').';
    }

    if ($missedCount > 0) {
        $recommendationLinesAr[] = 'توجد اختبارات فائتة (' . $missedCount . ')؛ يُنصح بمتابعة مواعيد الاختبارات القادمة.';
        $recommendationLinesEn[] = 'There are ' . $missedCount . ' missed exam(s); regular schedule tracking is advised.';
    }

    if ($videoCoveragePct !== null && $videoCoveragePct < 70) {
        $recommendationLinesAr[] = 'نسبة مشاهدة المحاضرات المسجلة ' . $videoCoveragePct . '%؛ يُوصى باستكمال الدروس المتبقية.';
        $recommendationLinesEn[] = 'Recorded lecture coverage is ' . $videoCoveragePct . '%; completing remaining videos is recommended.';
    }

    if ($weakestUnit && $weakestUnit['pct'] < 75) {
        $recommendationLinesAr[] = 'يُوصى بمراجعة وحدة ' . $weakestUnit['unit_name'] . ' (دقة الإجابات ' . $weakestUnit['pct'] . '%).';
        $recommendationLinesEn[] = 'Targeted review is recommended for unit "' . $shape($weakestUnit['unit_name']) . '" (accuracy ' . $weakestUnit['pct'] . '%).';
    } elseif ($weakestQuiz && $weakestQuizPct < 75) {
        $recommendationLinesAr[] = 'يُوصى بمراجعة درس ' . $weakestQuiz->title . ' وحضور جلسات الدعم.';
        $recommendationLinesEn[] = 'Reviewing the "' . $shape($weakestQuiz->title) . '" lesson and attending support sessions is recommended.';
    }

    $recommendationItems = $isAr ? $recommendationLinesAr : $recommendationLinesEn;
    $donutChartUri = \App\Services\ReportChartService::donutChartDataUri($subjectOverallPct, $ringColor);
    $align = $isAr ? 'right' : 'left';
    $alignOpp = $isAr ? 'left' : 'right';
    $textDir = $isAr ? 'rtl' : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $isAr ? 'تقرير الطالب الشامل — ' . $displayName : 'Comprehensive Student Report — ' . $displayName }}</title>
    <style>
        @if($hasTajawal)
        @font-face {
            font-family: 'Tajawal';
            font-style: normal;
            font-weight: 400;
            src: url('file://{{ $fontRegularPath }}') format('truetype');
        }
        @font-face {
            font-family: 'Tajawal';
            font-style: normal;
            font-weight: 700;
            src: url('file://{{ $fontBoldPath }}') format('truetype');
        }
        @endif
        @page { margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: {{ $hasTajawal ? "'Tajawal', 'DejaVu Sans', sans-serif" : "'DejaVu Sans', sans-serif" }};
            background: #f5f7fa;
            color: #16263d;
            font-size: 9.8px;
            line-height: 1.45;
        }

        /* Header Banner — NO explicit width:100% + padding so DomPDF never clips the logo! */
        .hero {
            background: #14375c;
            color: #ffffff;
            padding: 13px 22px 11px 22px;
            border-bottom: 4px solid #c9a24b;
        }
        .hero-table { width: 100%; border-collapse: collapse; }
        .brand-logo-cell { width: 42px; vertical-align: middle; text-align: center; }
        .brand-badge {
            display: inline-block;
            width: 34px;
            height: 34px;
            line-height: 30px;
            text-align: center;
            background: #c9a24b;
            color: #14375c;
            font-weight: bold;
            font-size: 18px;
            border-radius: 7px;
        }
        .brand-title { font-size: 17px; font-weight: bold; color: #ffffff; line-height: 1.15; }
        .brand-sub { font-size: 8.5px; color: #cbd5e1; margin-top: 2px; }
        .doc-meta { font-size: 8.3px; color: #e2e8f0; line-height: 1.6; }

        /* Body Container */
        .container { padding: 10px 20px 8px 20px; }

        /* Centered Title */
        .title-block { text-align: center; margin-bottom: 7px; }
        .main-title { font-size: 16.5px; font-weight: bold; color: #14375c; letter-spacing: 0.4px; }
        .main-subtitle { font-size: 8.8px; color: #475569; margin-top: 1px; }
        .gold-line { width: 65%; height: 1px; background: #c9a24b; margin: 5px auto 0 auto; }

        /* Card Section */
        .card {
            background: #ffffff;
            border: 1px solid #d5dee8;
            border-radius: 7px;
            padding: 7px 10px;
            margin-bottom: 6px;
            page-break-inside: avoid;
        }
        .card-title {
            font-size: 9.8px;
            font-weight: bold;
            color: #14375c;
            margin-bottom: 5px;
            text-align: {{ $align }};
        }

        /* Info Pills */
        .info-grid { width: 100%; border-collapse: separate; border-spacing: 6px 5px; }
        .info-pill {
            width: 33.33%;
            background: #f4f7fa;
            border: 1px solid #dde4ec;
            border-radius: 6px;
            padding: 6px 9px;
            font-size: 9px;
            color: #1e293b;
            text-align: {{ $align }};
        }
        .pill-lbl { color: #64748b; font-weight: normal; }
        .pill-val { color: #14375c; font-weight: bold; }

        /* Performance Analysis Box */
        .perf-table { width: 100%; border-collapse: collapse; }
        .perf-metrics td { padding: 3px 6px; font-size: 8.8px; vertical-align: middle; }
        .m-lbl { color: #475569; }
        .m-val { color: #14375c; font-weight: bold; }
        .tier-heading { font-size: 12px; font-weight: bold; color: {{ $tierColor }}; line-height: 1.2; }
        .tier-sub { font-size: 8px; color: #64748b; margin-top: 2px; }

        /* 4 KPI Cards */
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin-bottom: 6px; }
        .kpi-card {
            width: 25%;
            background: #ffffff;
            border: 1px solid #d5dee8;
            border-radius: 7px;
            padding: 6px 5px;
            text-align: center;
        }
        .kpi-title { font-size: 8.5px; font-weight: bold; color: #14375c; margin-bottom: 3px; }
        .kpi-val { font-size: 15px; font-weight: bold; line-height: 1.1; }
        .kpi-sub { font-size: 7.5px; color: #64748b; margin-top: 3px; }
        .c-green { color: #15803d; }
        .c-amber { color: #b45309; }
        .c-red { color: #b91c1c; }
        .c-navy { color: #14375c; }

        /* Data Tables */
        table.data { width: 100%; border-collapse: collapse; font-size: 8.5px; }
        table.data th {
            background: #14375c;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 6px;
            text-align: center;
            border: 1px solid #14375c;
            font-size: 8.2px;
        }
        table.data td {
            padding: 5.5px 6px;
            border: 1px solid #dce3ec;
            color: #1e293b;
            text-align: center;
            vertical-align: middle;
        }
        table.data tr:nth-child(even) td { background: #f8fafc; }

        .warn-bar {
            background: #fef8e7;
            border: 1px solid #e7cf91;
            border-radius: 5px;
            color: #8a5a12;
            font-size: 8.2px;
            font-weight: bold;
            padding: 5px 9px;
            margin-top: 6px;
            text-align: {{ $align }};
        }

        .rec-box {
            background: #fbf5e6;
            border: 1px solid #dfc585;
            border-{{ $align }}: 4px solid #c9a24b;
            border-radius: 6px;
            padding: 8px 11px;
            text-align: {{ $align }};
        }
        .rec-head { font-size: 9px; font-weight: bold; color: #14375c; margin-bottom: 4px; }
        .rec-text { font-size: 8.5px; color: #334155; line-height: 1.55; }

        .footer-bar {
            background: #14375c;
            border-top: 3px solid #c9a24b;
            color: #cbd5e1;
            padding: 7px 22px;
            font-size: 7.8px;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
        }
        .empty-row { color: #64748b; font-style: italic; padding: 8px !important; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 7.5px;
            font-weight: bold;
        }
        .b-green { background: #dcfce7; color: #166534; }
        .b-amber { background: #fef3c7; color: #92400e; }
        .b-red { background: #fee2e2; color: #991b1b; }
        .b-slate { background: #e2e8f0; color: #334155; }
    </style>
</head>
<body>

    <!-- Top Navy & Gold Header -->
    <div class="hero">
        <table class="hero-table">
            <tr>
                @if($isAr)
                    <td style="text-align: left; vertical-align: middle; width: 42%;">
                        <div class="doc-meta">
                            {{ $reportRef }} :{{ $shape('وثيقة رقم') }}<br>
                            {{ $issueDate }} :{{ $shape('تاريخ الإصدار') }}
                        </div>
                    </td>
                    <td style="text-align: right; vertical-align: middle; padding-right: 10px;">
                        <div class="brand-title">{{ $shape('علمني') }}</div>
                        <div class="brand-sub">{{ $shape('منصة علمني التعليمية الذكية') }}</div>
                    </td>
                    <td class="brand-logo-cell">
                        <div class="brand-badge">3</div>
                    </td>
                @else
                    <td class="brand-logo-cell">
                        <div class="brand-badge">3</div>
                    </td>
                    <td style="text-align: left; vertical-align: middle; padding-left: 10px;">
                        <div class="brand-title">3lemne</div>
                        <div class="brand-sub">Smart Educational Platform</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle; width: 42%;">
                        <div class="doc-meta">
                            Document No.: {{ $reportRef }}<br>
                            Issued Date: {{ $issueDate }}
                        </div>
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <div class="container">
        <!-- Main Title -->
        <div class="title-block">
            <div class="main-title">{{ $t('COMPREHENSIVE STUDENT REPORT', 'تقرير الطالب الشامل') }}</div>
            <div class="main-subtitle">{{ $t('Detailed report to track student grades, engagement, and academic performance', 'تقرير تفصيلي شامل لمتابعة درجات الطالب والأداء الأكاديمي') }}</div>
            <div class="gold-line"></div>
        </div>

        <!-- 1. Student Information & Academic Path -->
        <div class="card">
            <div class="card-title">{{ $t('Student Information & Academic Path', 'معلومات الطالب والمسار الأكاديمي') }}</div>
            <table class="info-grid">
                <tr>
                    @if($isAr)
                        <td class="info-pill"><span class="pill-val">{{ $shape($subject->name) }}</span> <span class="pill-lbl">:{{ $shape('المادة') }}</span></td>
                        <td class="info-pill"><span class="pill-val">{{ $studentCode }}</span> <span class="pill-lbl">:{{ $shape('رقم الطالب') }}</span></td>
                        <td class="info-pill"><span class="pill-val">{{ $shape($displayName) }}</span> <span class="pill-lbl">:{{ $shape('الطالب') }}</span></td>
                    @else
                        <td class="info-pill"><span class="pill-lbl">Student:</span> <span class="pill-val">{{ $shape($displayName) }}</span></td>
                        <td class="info-pill"><span class="pill-lbl">Student ID:</span> <span class="pill-val">{{ $studentCode }}</span></td>
                        <td class="info-pill"><span class="pill-lbl">Subject:</span> <span class="pill-val">{{ $shape($subject->name) }}</span></td>
                    @endif
                </tr>
                <tr>
                    @if($isAr)
                        <td class="info-pill"><span class="pill-val">{{ $displayParentsPhone ?: '—' }}</span> <span class="pill-lbl">:{{ $shape('هاتف ولي الأمر') }}</span></td>
                        <td class="info-pill"><span class="pill-val">{{ $enrollmentStatus }}</span> <span class="pill-lbl">:{{ $shape('حالة التسجيل') }}</span></td>
                        <td class="info-pill"><span class="pill-val">{{ $shape($subject->teacher?->name) }}</span> <span class="pill-lbl">:{{ $shape('المعلم') }}</span></td>
                    @else
                        <td class="info-pill"><span class="pill-lbl">Teacher:</span> <span class="pill-val">{{ $shape($subject->teacher?->name) }}</span></td>
                        <td class="info-pill"><span class="pill-lbl">Enrollment Status:</span> <span class="pill-val">{{ $enrollmentStatus }}</span></td>
                        <td class="info-pill"><span class="pill-lbl">Parent Phone:</span> <span class="pill-val">{{ $displayParentsPhone ?: '—' }}</span></td>
                    @endif
                </tr>
            </table>
        </div>

        <!-- 2. Comprehensive Performance Analysis & General Evaluation -->
        <div class="card">
            <div class="card-title">{{ $t('Comprehensive Performance Analysis & General Evaluation', 'تحليل الأداء الشامل والتقييم العام') }}</div>
            <table class="perf-table">
                <tr>
                    @if(!$isAr)
                        <td style="width: 15%; text-align: center; vertical-align: middle;">
                            @if($donutChartUri)
                                <img src="{{ $donutChartUri }}" width="86" height="86" alt="Overall Score" style="display: inline-block;">
                            @endif
                        </td>
                        <td style="width: 21%; vertical-align: middle; padding-right: 10px;">
                            <div class="tier-heading">{{ $tierLabel }}</div>
                            <div class="tier-sub">{{ $tierSub }}</div>
                        </td>
                    @endif

                    <td style="width: 30%; border-{{ $isAr ? 'left' : 'right' }}: 1px solid #e2e8f0; border-{{ $isAr ? 'right' : 'left' }}: 1px solid #e2e8f0; padding: 0 10px; vertical-align: middle;">
                        <table class="perf-metrics" style="width: 100%;">
                            <tr>
                                <td class="m-lbl" style="text-align: {{ $align }};">{{ $t('Class Average:', 'متوسط الصف / المجموعة:') }}</td>
                                <td class="m-val" style="text-align: {{ $alignOpp }};">{{ $classAvgPct !== null ? $classAvgPct . '%' : '—' }}</td>
                            </tr>
                            <tr>
                                <td class="m-lbl" style="text-align: {{ $align }};">{{ $t('Highest Score:', 'أعلى درجة في الصف:') }}</td>
                                <td class="m-val" style="text-align: {{ $alignOpp }};">{{ $highestPct !== null ? $highestPct . '%' : '—' }}</td>
                            </tr>
                            <tr>
                                <td class="m-lbl" style="text-align: {{ $align }};">{{ $t('Student Rank:', 'ترتيب الطالب:') }}</td>
                                <td class="m-val" style="text-align: {{ $alignOpp }};">
                                    @if($studentRankPercentile !== null)
                                        {{ $t('Top ' . $studentRankPercentile . '%', 'ضمن أفضل ' . $studentRankPercentile . '%') }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>

                    <td style="width: 34%; padding: 0 10px; vertical-align: middle;">
                        <table class="perf-metrics" style="width: 100%;">
                            <tr>
                                <td class="m-lbl" style="text-align: {{ $align }};">{{ $t('Lecture Views:', 'مشاهدات المحاضرات:') }}</td>
                                <td class="m-val" style="text-align: {{ $alignOpp }};">
                                    @if($videoCoveragePct !== null)
                                        {{ $videoCoveragePct }}% ({{ $watchedMaterialsCount }}/{{ $totalActiveMaterials }})
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="m-lbl" style="text-align: {{ $align }};">{{ $t('Platform Activity:', 'نشاط المنصة:') }}</td>
                                <td class="m-val" style="text-align: {{ $alignOpp }};">
                                    {{ $platformActivityPct !== null ? $platformActivityPct . '% (' . $activityLabel . ')' : '—' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="m-lbl" style="text-align: {{ $align }};">{{ $t('Total Views / Sessions:', 'المشاهدات / الحصص:') }}</td>
                                <td class="m-val" style="text-align: {{ $alignOpp }};">
                                    {{ $totalVideoViewsCount }} / {{ $totalSessionsCount }}
                                </td>
                            </tr>
                        </table>
                    </td>

                    @if($isAr)
                        <td style="width: 21%; vertical-align: middle; text-align: right; padding-left: 10px;">
                            <div class="tier-heading">{{ $tierLabel }}</div>
                            <div class="tier-sub">{{ $tierSub }}</div>
                        </td>
                        <td style="width: 15%; text-align: center; vertical-align: middle;">
                            @if($donutChartUri)
                                <img src="{{ $donutChartUri }}" width="86" height="86" alt="Overall Score" style="display: inline-block;">
                            @endif
                        </td>
                    @endif
                </tr>
            </table>

            <!-- Visual Performance Comparison Bars (Vector-crisp in DomPDF) -->
            @php
                $comparisonBars = [];
                if ($subjectOverallPct !== null) {
                    $comparisonBars[] = ['label' => $t('Student Average', 'معدل الطالب'), 'value' => $subjectOverallPct, 'color' => '#14375c'];
                }
                if ($classAvgPct !== null) {
                    $comparisonBars[] = ['label' => $t('Class Average', 'متوسط الصف'), 'value' => $classAvgPct, 'color' => '#3b82f6'];
                }
                if ($highestPct !== null) {
                    $comparisonBars[] = ['label' => $t('Highest Score', 'أعلى درجة'), 'value' => $highestPct, 'color' => '#c9a24b'];
                }
                if ($videoCoveragePct !== null) {
                    $comparisonBars[] = ['label' => $t('Lecture Views', 'مشاهدات المحاضرات'), 'value' => $videoCoveragePct, 'color' => '#0f6b47'];
                }
                if ($assignmentPct !== null) {
                    $comparisonBars[] = ['label' => $t('Assignments Done', 'تسليم الواجبات'), 'value' => $assignmentPct, 'color' => ($assignmentPct >= 70 ? '#15803d' : '#d97706')];
                }
            @endphp

            @if(count($comparisonBars) > 0)
                <div style="margin-top: 8px; padding-top: 7px; border-top: 1px solid #e2e8f0;">
                    <table style="width: 100%; border-collapse: collapse;">
                        @foreach($comparisonBars as $bar)
                            @php $barPct = max(0, min(100, (int) round($bar['value']))); @endphp
                            <tr>
                                @if($isAr)
                                    <td style="width: 8%; text-align: left; font-size: 8px; font-weight: bold; color: #14375c; padding: 2px 4px;">{{ $barPct }}%</td>
                                    <td style="width: 68%; padding: 2px 4px; vertical-align: middle;">
                                        <div style="width: 100%; height: 8px; background: #e8eef5; border-radius: 4px; overflow: hidden;">
                                            <div style="width: {{ $barPct }}%; height: 8px; background: {{ $bar['color'] }}; border-radius: 4px; margin-left: {{ 100 - $barPct }}%;"></div>
                                        </div>
                                    </td>
                                    <td style="width: 24%; text-align: right; font-size: 8px; font-weight: bold; color: #334155; padding: 2px 4px;">{{ $bar['label'] }}</td>
                                @else
                                    <td style="width: 24%; text-align: left; font-size: 8px; font-weight: bold; color: #334155; padding: 2px 4px;">{{ $bar['label'] }}</td>
                                    <td style="width: 68%; padding: 2px 4px; vertical-align: middle;">
                                        <div style="width: 100%; height: 8px; background: #e8eef5; border-radius: 4px; overflow: hidden;">
                                            <div style="width: {{ $barPct }}%; height: 8px; background: {{ $bar['color'] }}; border-radius: 4px;"></div>
                                        </div>
                                    </td>
                                    <td style="width: 8%; text-align: right; font-size: 8px; font-weight: bold; color: #14375c; padding: 2px 4px;">{{ $barPct }}%</td>
                                @endif
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

        <!-- 3. Achievement Metrics (4 KPI Cards) -->
        <table class="kpi-table">
            <tr>
                @if($isAr)
                    <td class="kpi-card">
                        <div class="kpi-title">{{ $t('Issued Certificates', 'الشهادات الصادرة') }}</div>
                        <div class="kpi-val c-navy">{{ $certificates->count() }}</div>
                        <div class="kpi-sub">{{ $certificates->count() > 0 ? $t('Certified', 'معتمدة') : $t('None yet', 'لا توجد بعد') }}</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-title">{{ $t('Submitted Assignments', 'الواجبات المسلمة') }}</div>
                        <div class="kpi-val {{ $totalAssignments > 0 && $submittedAssignmentsCount < $totalAssignments ? 'c-amber' : 'c-green' }}">{{ $submittedAssignmentsCount }} {{ $t('of', 'من') }} {{ $totalAssignments }}</div>
                        <div class="kpi-sub">{{ $assignmentPct !== null ? $assignmentPct . '%' : '—' }}</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-title">{{ $t('Missed Exams', 'الاختبارات الفائتة') }}</div>
                        <div class="kpi-val {{ $missedCount > 0 ? 'c-red' : 'c-amber' }}">{{ $missedCount }}</div>
                        <div class="kpi-sub">({{ $missedPct }}%)</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-title">{{ $t('Completed Exams', 'الاختبارات المكتملة') }}</div>
                        <div class="kpi-val c-green">{{ $takenCount }} {{ $t('of', 'من') }} {{ $totalQuizzes }}</div>
                        <div class="kpi-sub">({{ number_format($totalEarnedQuizScore, 1) }} / {{ number_format($totalPossibleQuizScore, 1) }})</div>
                    </td>
                @else
                    <td class="kpi-card">
                        <div class="kpi-title">Completed Exams</div>
                        <div class="kpi-val c-green">{{ $takenCount }} of {{ $totalQuizzes }}</div>
                        <div class="kpi-sub">({{ number_format($totalEarnedQuizScore, 1) }} / {{ number_format($totalPossibleQuizScore, 1) }})</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-title">Missed Exams</div>
                        <div class="kpi-val {{ $missedCount > 0 ? 'c-red' : 'c-amber' }}">{{ $missedCount }}</div>
                        <div class="kpi-sub">({{ $missedPct }}%)</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-title">Submitted Assignments</div>
                        <div class="kpi-val {{ $totalAssignments > 0 && $submittedAssignmentsCount < $totalAssignments ? 'c-amber' : 'c-green' }}">{{ $submittedAssignmentsCount }} of {{ $totalAssignments }}</div>
                        <div class="kpi-sub">{{ $assignmentPct !== null ? $assignmentPct . '%' : '—' }}</div>
                    </td>
                    <td class="kpi-card">
                        <div class="kpi-title">Issued Certificates</div>
                        <div class="kpi-val c-navy">{{ $certificates->count() }}</div>
                        <div class="kpi-sub">{{ $certificates->count() > 0 ? 'Certified' : 'None yet' }}</div>
                    </td>
                @endif
            </tr>
        </table>

        <!-- 4. Exams & Assessments Record -->
        <div class="card">
            <div class="card-title">{{ $t('Exams & Objective Assessment Details | Quizzes Record', 'تفاصيل الاختبارات والتقييم الموضوعي | سجل الاختبارات والتقييمات') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        @if($isAr)
                            <th style="width: 15%;">{{ $t('Grade / Rating', 'التقدير / التقييم') }}</th>
                            <th style="width: 13%;">{{ $t('Class Average', 'متوسط الصف') }}</th>
                            <th style="width: 19%;">{{ $t('Student Score', 'درجة الطالب') }}</th>
                            <th style="width: 13%;">{{ $t('Status', 'الحالة') }}</th>
                            <th style="width: 16%;">{{ $t('Date', 'التاريخ') }}</th>
                            <th style="width: 24%;">{{ $t('Exam / Topic', 'الاختبار / الموضوع') }}</th>
                        @else
                            <th style="width: 24%;">Exam / Topic</th>
                            <th style="width: 16%;">Date &amp; Schedule</th>
                            <th style="width: 13%;">Status</th>
                            <th style="width: 19%;">Student Score</th>
                            <th style="width: 13%;">Class Average</th>
                            <th style="width: 15%;">Grade / Rating</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($quizzes as $quiz)
                        @php
                            $attempt = $attemptsByQuiz->get($quiz->id);
                            $totalQ = (float) ($quiz->total_score ?? 0);
                            $scoreVal = $attempt?->score;
                            $qPct = ($attempt && $attempt->is_completed && $scoreVal !== null && $totalQ > 0)
                                ? round(min(100, ($scoreVal / $totalQ) * 100))
                                : null;
                            $classAvgQuiz = $perQuizAvg[$quiz->id] ?? null;

                            if ($attempt && $attempt->is_completed) {
                                $statusBadge = '<span class="badge b-green">' . $t('Completed', 'مكتمل') . '</span>';
                            } elseif ($quiz->end_time && $quiz->end_time->isPast()) {
                                $statusBadge = '<span class="badge b-red">' . $t('Missed', 'فائت') . '</span>';
                            } else {
                                $statusBadge = '<span class="badge b-slate">' . $t('Upcoming', 'متاح / قادم') . '</span>';
                            }

                            if ($qPct === null) {
                                $rating = '—';
                            } elseif ($qPct >= 85) {
                                $rating = $t('Excellent', 'ممتاز');
                            } elseif ($qPct >= 75) {
                                $rating = $t('Very Good', 'جيد جدًا');
                            } elseif ($qPct >= 60) {
                                $rating = $t('Pass / Acceptable', 'مقبول');
                            } else {
                                $rating = $t('Needs Support', 'يحتاج دعم');
                            }

                            $scoreText = ($attempt && $attempt->is_completed && $scoreVal !== null)
                                ? number_format((float) $scoreVal, 2) . ' / ' . number_format($totalQ, 2) . ($qPct !== null ? ' (' . $qPct . '%)' : '')
                                : '—';
                            $classAvgText = $classAvgQuiz !== null ? number_format($classAvgQuiz, 1) . ' / ' . number_format($totalQ, 0) : '—';
                            $dateText = $quiz->start_time ? $quiz->start_time->format('Y-m-d H:i') : '—';
                        @endphp
                        <tr>
                            @if($isAr)
                                <td>{{ $rating }}</td>
                                <td>{{ $classAvgText }}</td>
                                <td>{{ $scoreText }}</td>
                                <td>{!! $statusBadge !!}</td>
                                <td>{{ $dateText }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ $shape($quiz->title) }}</td>
                            @else
                                <td style="text-align: left; font-weight: bold;">{{ $shape($quiz->title) }}</td>
                                <td>{{ $dateText }}</td>
                                <td>{!! $statusBadge !!}</td>
                                <td>{{ $scoreText }}</td>
                                <td>{{ $classAvgText }}</td>
                                <td>{{ $rating }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-row">{{ $t('No exams recorded for this subject yet.', 'لا توجد اختبارات مسجلة لهذه المادة بعد.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 5. Assignments & Detailed Tasks Record -->
        <div class="card">
            <div class="card-title">{{ $t('Assignments & Detailed Tasks Record', 'سجل الواجبات والمهام التفصيلية') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        @if($isAr)
                            <th style="width: 24%;">{{ $t('Score / Note', 'الدرجة / ملاحظة') }}</th>
                            <th style="width: 20%;">{{ $t('Status', 'الحالة') }}</th>
                            <th style="width: 18%;">{{ $t('Due / Submitted', 'تاريخ الاستحقاق') }}</th>
                            <th style="width: 38%;">{{ $t('Assignment / Task', 'الواجب / المهمة') }}</th>
                        @else
                            <th style="width: 38%;">Assignment / Task</th>
                            <th style="width: 18%;">Due Date / Submission</th>
                            <th style="width: 20%;">Status</th>
                            <th style="width: 24%;">Score / Note</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($allAssignments as $assignment)
                        @php
                            $sub = $submissionsByAssignment->get($assignment->id);
                            $asgTotal = (float) ($assignment->total_points ?? 0);
                            $asgDue = $assignment->due_time ? $assignment->due_time->format('Y-m-d') : '—';

                            if ($sub && in_array($sub->status, ['submitted', 'graded'], true)) {
                                $asgBadge = $sub->status === 'graded'
                                    ? '<span class="badge b-green">' . $t('Graded', 'مُصحح') . '</span>'
                                    : '<span class="badge b-amber">' . $t('Submitted', 'تم التسليم') . '</span>';
                                $asgNote = $sub->score !== null
                                    ? number_format((float) $sub->score, 1) . ' / ' . number_format($asgTotal, 1)
                                    : $t('Under review', 'قيد التصحيح');
                            } elseif ($assignment->due_time && $assignment->due_time->isPast()) {
                                $asgBadge = '<span class="badge b-red">' . $t('Not Submitted (Late)', 'لم يُسلَّم (متأخر)') . '</span>';
                                $asgNote = '0 / ' . number_format($asgTotal, 0) . ' (' . $t('Follow-up needed', 'مطلوب المتابعة') . ')';
                            } else {
                                $asgBadge = '<span class="badge b-slate">' . $t('Pending', 'قيد الانتظار') . '</span>';
                                $asgNote = '— / ' . number_format($asgTotal, 0);
                            }
                        @endphp
                        <tr>
                            @if($isAr)
                                <td>{{ $asgNote }}</td>
                                <td>{!! $asgBadge !!}</td>
                                <td>{{ $asgDue }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ $shape($assignment->title) }}</td>
                            @else
                                <td style="text-align: left; font-weight: bold;">{{ $shape($assignment->title) }}</td>
                                <td>{{ $asgDue }}</td>
                                <td>{!! $asgBadge !!}</td>
                                <td>{{ $asgNote }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-row">{{ $t('No assignments recorded for this subject yet.', 'لا توجد واجبات مسجلة لهذه المادة بعد.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

            @if($missingAssignmentsCount > 0)
                <div class="warn-bar">
                    {{ $t('Warning: Failure to submit assignments affects the overall subject evaluation.', 'تنبيه: عدم تسليم الواجبات يؤثر على التقييم الإجمالي للمادة.') }}
                </div>
            @endif
        </div>

        @if($unitEvaluations->isNotEmpty())
            <!-- Optional Bonus: Unit Performance Breakdown -->
            <div class="card">
                <div class="card-title">{{ $t('Unit Mastery Analysis', 'تحليل إتقان الوحدات الدراسية') }}</div>
                <table class="data">
                    <thead>
                        <tr>
                            @if($isAr)
                                <th style="width: 22%;">{{ $t('Accuracy %', 'نسبة الدقة') }}</th>
                                <th style="width: 22%;">{{ $t('Correct / Total', 'الصحيح / الإجمالي') }}</th>
                                <th style="width: 56%;">{{ $t('Unit Name', 'اسم الوحدة') }}</th>
                            @else
                                <th style="width: 56%;">Unit Name</th>
                                <th style="width: 22%;">Correct / Total</th>
                                <th style="width: 22%;">Accuracy %</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unitEvaluations as $unit)
                            <tr>
                                @if($isAr)
                                    <td><span class="badge {{ $unit['pct'] >= 75 ? 'b-green' : ($unit['pct'] >= 55 ? 'b-amber' : 'b-red') }}">{{ $unit['pct'] }}%</span></td>
                                    <td>{{ $unit['correct_count'] }} / {{ $unit['total_answered'] }}</td>
                                    <td style="text-align: right; font-weight: bold;">{{ $shape($unit['unit_name']) }}</td>
                                @else
                                    <td style="text-align: left; font-weight: bold;">{{ $shape($unit['unit_name']) }}</td>
                                    <td>{{ $unit['correct_count'] }} / {{ $unit['total_answered'] }}</td>
                                    <td><span class="badge {{ $unit['pct'] >= 75 ? 'b-green' : ($unit['pct'] >= 55 ? 'b-amber' : 'b-red') }}">{{ $unit['pct'] }}%</span></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- 6. Issued Certificates & Accreditations -->
        <div class="card">
            <div class="card-title">{{ $t('Issued Certificates & Accreditations', 'الشهادات والاعتمادات الصادرة') }}</div>
            <table class="data">
                <thead>
                    <tr>
                        @if($isAr)
                            <th style="width: 18%;">{{ $t('Date', 'التاريخ') }}</th>
                            <th style="width: 26%;">{{ $t('Verification Code', 'رمز التحقق') }}</th>
                            <th style="width: 30%;">{{ $t('Event / Occasion', 'الفعالية / المناسبة') }}</th>
                            <th style="width: 26%;">{{ $t('Certificate Type', 'نوع الشهادة') }}</th>
                        @else
                            <th style="width: 26%;">Certificate Type</th>
                            <th style="width: 30%;">Event / Occasion</th>
                            <th style="width: 26%;">Verification Code</th>
                            <th style="width: 18%;">Date</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($certificates as $cert)
                        @php
                            $certType = $cert->template?->title ?: $t('Achievement Certificate', 'شهادة تقدير وإنجاز');
                            $certDate = $cert->issued_at ? $cert->issued_at->format('Y-m-d') : '—';
                        @endphp
                        <tr>
                            @if($isAr)
                                <td>{{ $certDate }}</td>
                                <td style="font-weight: bold; color: #14375c;">{{ $cert->issued_code }}</td>
                                <td>{{ $shape($cert->title) }}</td>
                                <td>{{ $shape($certType) }}</td>
                            @else
                                <td>{{ $shape($certType) }}</td>
                                <td>{{ $shape($cert->title) }}</td>
                                <td style="font-weight: bold; color: #14375c;">{{ $cert->issued_code }}</td>
                                <td>{{ $certDate }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-row">{{ $t('No certificates issued yet.', 'لا توجد شهادات صادرة بعد.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 7. Behavioral Evaluation & Teacher Recommendations -->
        <div class="card">
            <div class="card-title">{{ $t('Behavioral Evaluation & Teacher Recommendations', 'التقييم السلوكي وتوصيات المعلم') }}</div>
            <div class="rec-box">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 5px; border-bottom: 1px solid #e7cf91;">
                    <tr>
                        @if($isAr)
                            <td style="text-align: left; font-size: 8.8px; font-weight: bold; color: #14375c; padding-bottom: 4px;">
                                {{ $taskCommitmentLabel }} <span style="color: #64748b; font-weight: normal;">:{{ $shape('الالتزام بالمهام') }}</span>
                            </td>
                            <td style="text-align: right; font-size: 8.8px; font-weight: bold; color: #14375c; padding-bottom: 4px;">
                                {{ $disciplineLabel }} <span style="color: #64748b; font-weight: normal;">:{{ $shape('الانضباط والمشاركة') }}</span>
                            </td>
                        @else
                            <td style="text-align: left; font-size: 8.8px; font-weight: bold; color: #14375c; padding-bottom: 4px;">
                                <span style="color: #64748b; font-weight: normal;">Discipline &amp; Participation:</span> {{ $disciplineLabel }}
                            </td>
                            <td style="text-align: right; font-size: 8.8px; font-weight: bold; color: #14375c; padding-bottom: 4px;">
                                <span style="color: #64748b; font-weight: normal;">Task Commitment:</span> {{ $taskCommitmentLabel }}
                            </td>
                        @endif
                    </tr>
                </table>

                @foreach($recommendationItems as $recLine)
                    <div class="rec-text" style="text-align: {{ $align }}; margin-bottom: 2px;">
                        @if($isAr)
                            {{ $shape($recLine) }} •
                        @else
                            • {{ $recLine }}
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Bottom Footer -->
    <div class="footer-bar">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="text-align: left;">3lemne Educational Platform — Official Automated Report</td>
                <td style="text-align: right;">{{ $reportRef }} | {{ $issueDate }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
