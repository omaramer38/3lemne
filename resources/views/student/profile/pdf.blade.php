<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تقرير الطالب — {{ $student->full_name }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Cairo', 'Arial', sans-serif; color: #1e293b; background: #fff; font-size: 13px; direction: rtl; }
        .page { padding: 30px 35px; }

        /* Header */
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #4f46e5; padding-bottom: 18px; margin-bottom: 24px; }
        .header-logo { font-size: 28px; font-weight: 900; color: #4f46e5; }
        .header-meta { text-align: left; }
        .header-meta p { font-size: 11px; color: #64748b; }
        .header-meta strong { display: block; font-size: 14px; color: #1e293b; }

        /* Student Info */
        .student-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 20px; margin-bottom: 24px; }
        .student-name { font-size: 20px; font-weight: 900; color: #1e293b; margin-bottom: 6px; }
        .student-info { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; font-size: 12px; color: #475569; }
        .student-info span { display: block; }
        .student-info strong { font-size: 11px; color: #94a3b8; display: block; margin-bottom: 2px; }

        /* Stats Row */
        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; text-align: center; }
        .stat-num { font-size: 22px; font-weight: 900; }
        .stat-label { font-size: 10px; color: #64748b; margin-top: 2px; }
        .blue { color: #3b82f6; } .green { color: #10b981; } .indigo { color: #6366f1; } .violet { color: #8b5cf6; }

        /* Section */
        .section { margin-bottom: 24px; }
        .section-title { font-size: 15px; font-weight: 800; color: #1e293b; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 12px; }

        /* Table */
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { background: #f1f5f9; color: #475569; font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 8px 10px; text-align: right; }
        td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        tr:last-child td { border-bottom: none; }

        /* Badges */
        .badge { display: inline-block; padding: 2px 8px; border-radius: 50px; font-size: 10px; font-weight: 700; }
        .badge-green { background: #d1fae5; color: #065f46; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .badge-red   { background: #fee2e2; color: #991b1b; }
        .badge-blue  { background: #dbeafe; color: #1e40af; }
        .badge-gray  { background: #f1f5f9; color: #64748b; }

        /* Analytics bars */
        .bar-row { margin-bottom: 10px; }
        .bar-label { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 3px; }
        .bar-track { background: #e2e8f0; border-radius: 4px; height: 8px; overflow: hidden; }
        .bar-fill { height: 100%; border-radius: 4px; }

        /* Footer */
        .footer { margin-top: 30px; border-top: 1px solid #e2e8f0; padding-top: 10px; display: flex; justify-content: space-between; font-size: 10px; color: #94a3b8; }
    </style>
</head>
<body>
<div class="page">

    {{-- Header --}}
    <div class="header">
        <div class="header-logo">3lemne</div>
        <div class="header-meta">
            <strong>تقرير أداء الطالب</strong>
            <p>تاريخ التقرير: {{ now()->format('d M Y') }}</p>
        </div>
    </div>

    {{-- Student Info --}}
    <div class="student-card">
        <div class="student-name">{{ $student->full_name }}</div>
        <div class="student-info">
            <div><strong>رقم التليفون</strong>{{ $student->phone ?? '—' }}</div>
            <div><strong>رقم ولي الأمر</strong>{{ $student->parents_phone ?? '—' }}</div>
            <div><strong>عدد المواد</strong>{{ $subjects->count() }} مواد</div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="stats-row">
        <div class="stat-box"><div class="stat-num blue">{{ $quizAttempts->count() }}</div><div class="stat-label">كويزات اتعملت</div></div>
        <div class="stat-box"><div class="stat-num green">{{ $overallQuizAvg ? $overallQuizAvg . '%' : '—' }}</div><div class="stat-label">متوسط الكويزات</div></div>
        <div class="stat-box"><div class="stat-num indigo">{{ $submissions->where('status', 'submitted')->count() }}</div><div class="stat-label">واجبات مسلمة</div></div>
        <div class="stat-box"><div class="stat-num violet">{{ $overallAssignmentAvg ? $overallAssignmentAvg . '%' : '—' }}</div><div class="stat-label">متوسط الواجبات</div></div>
    </div>

    {{-- Analytics --}}
    @if($quizStatsBySubject->isNotEmpty())
    <div class="section">
        <div class="section-title">📊 تحليل الكويزات لكل مادة</div>
        @foreach($quizStatsBySubject as $stat)
            @php
                $pct = $stat['avg_score'] ?? 0;
                $color = $pct >= 70 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
            @endphp
            <div class="bar-row">
                <div class="bar-label">
                    <span>{{ $stat['subject_name'] }} ({{ $stat['count'] }} كويز)</span>
                    <span style="font-weight:800; color:{{ $color }}">{{ $stat['avg_score'] !== null ? $stat['avg_score'] . '%' : '—' }}</span>
                </div>
                <div class="bar-track">
                    <div class="bar-fill" style="width:{{ min($pct, 100) }}%; background:{{ $color }};"></div>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    {{-- Quizzes Table --}}
    @if($quizAttempts->isNotEmpty())
    <div class="section">
        <div class="section-title">📝 سجل الكويزات</div>
        <table>
            <thead>
                <tr>
                    <th>الكويز</th>
                    <th>المادة</th>
                    <th>الدرجة</th>
                    <th>التاريخ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($quizAttempts as $attempt)
                    @php $score = $attempt->score; $total = $attempt->quiz->total_score; $pct = $total > 0 ? round($score / $total * 100) : 0; @endphp
                    <tr>
                        <td>{{ $attempt->quiz->title }}</td>
                        <td>{{ $attempt->quiz->subject->name ?? '—' }}</td>
                        <td>
                            @if($score !== null)
                                <span class="badge {{ $pct >= 70 ? 'badge-green' : ($pct >= 50 ? 'badge-amber' : 'badge-red') }}">
                                    {{ $score }} / {{ $total }}
                                </span>
                            @else
                                <span class="badge badge-gray">قيد التصحيح</span>
                            @endif
                        </td>
                        <td>{{ $attempt->submitted_at?->format('d M Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Assignments Table --}}
    @if($submissions->isNotEmpty())
    <div class="section">
        <div class="section-title">📋 سجل الواجبات</div>
        <table>
            <thead>
                <tr>
                    <th>الواجب</th>
                    <th>المادة</th>
                    <th>الحالة</th>
                    <th>الدرجة</th>
                    <th>تاريخ التسليم</th>
                </tr>
            </thead>
            <tbody>
                @foreach($submissions as $sub)
                    @php
                        $statusMap = ['submitted'=>'badge-blue','graded'=>'badge-green','late'=>'badge-amber','missed'=>'badge-red','pending'=>'badge-gray'];
                        $statusLabelMap = ['submitted'=>'مسلّم','graded'=>'متصحح','late'=>'متأخر','missed'=>'فاته','pending'=>'معلق'];
                    @endphp
                    <tr>
                        <td>{{ $sub->assignment->title }}</td>
                        <td>{{ $sub->assignment->subject->name ?? '—' }}</td>
                        <td><span class="badge {{ $statusMap[$sub->status] ?? 'badge-gray' }}">{{ $statusLabelMap[$sub->status] ?? $sub->status }}</span></td>
                        <td>{{ $sub->score !== null ? $sub->score . ' / ' . $sub->assignment->total_points : '—' }}</td>
                        <td>{{ $sub->submitted_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Untaken / Upcoming Quizzes --}}
    @if(!empty($untakenQuizzes) && $untakenQuizzes->isNotEmpty())
    <div class="section">
        <div class="section-title">كويزات لم يتم دخولها / قادمة</div>
        <table>
            <thead>
                <tr>
                    <th>الكويز</th>
                    <th>المادة / المدرس</th>
                    <th>الموعد</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($untakenQuizzes as $quiz)
                    @php $ended = $quiz->end_time && $quiz->end_time->isPast(); @endphp
                    <tr>
                        <td>{{ $quiz->title }}</td>
                        <td>{{ $quiz->subject?->name ?? '—' }} ({{ $quiz->subject?->teacher?->name ?? '—' }})</td>
                        <td>{{ $quiz->start_time?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td><span class="badge {{ $ended ? 'badge-red' : 'badge-amber' }}">{{ $ended ? 'فاته' : 'قادم / متاح' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Certificates --}}
    @if(!empty($certificates) && $certificates->isNotEmpty())
    <div class="section">
        <div class="section-title">الشهادات والتكريمات</div>
        <table>
            <thead>
                <tr>
                    <th>الشهادة</th>
                    <th>المدرس</th>
                    <th>المادة</th>
                    <th>الدرجة / التقدير</th>
                    <th>تاريخ الإصدار</th>
                </tr>
            </thead>
            <tbody>
                @foreach($certificates as $cert)
                    <tr>
                        <td>{{ $cert->title }}</td>
                        <td>أ. {{ $cert->teacher?->name ?? '—' }}</td>
                        <td>{{ $cert->subject?->name ?? '—' }}</td>
                        <td>{{ $cert->score_text ?? '—' }}</td>
                        <td>{{ $cert->issued_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Footer --}}
    <div class="footer">
        <span>{{ $student->full_name }} — تقرير الأداء</span>
        <span>3lemne Platform — {{ now()->format('Y') }}</span>
    </div>

</div>
</body>
</html>
