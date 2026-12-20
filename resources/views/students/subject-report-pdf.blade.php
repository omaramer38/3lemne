<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير الطالب - {{ $student->full_name }} ({{ $subject->name }})</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #0f172a; font-size: 12px; direction: rtl; background: #fff; }
        .page { padding: 24px 28px; }
        .header { border-bottom: 3px solid #4f46e5; padding-bottom: 14px; margin-bottom: 18px; }
        .brand { font-size: 22px; font-weight: bold; color: #4f46e5; }
        .sub { font-size: 11px; color: #64748b; margin-top: 4px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; }
        .title { font-size: 14px; font-weight: bold; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th { background: #eef2ff; color: #3730a3; padding: 7px 8px; text-align: right; border-bottom: 1px solid #c7d2fe; }
        td { padding: 7px 8px; border-bottom: 1px solid #f1f5f9; }
        .summary-table td { width: 25%; text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px; }
        .num { font-size: 18px; font-weight: bold; color: #4f46e5; display: block; }
        .badge-ok { color: #065f46; font-weight: bold; }
        .badge-miss { color: #991b1b; font-weight: bold; }
        .badge-pend { color: #92400e; font-weight: bold; }
        .footer { margin-top: 22px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 10px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <div class="brand">3lemne — تقرير متابعة ولي الأمر</div>
        <div class="sub">
            المادة: <strong>{{ $subject->name }}</strong> |
            المدرس: <strong>{{ $subject->teacher->name ?? '—' }}</strong> |
            تاريخ التقرير: {{ now()->format('Y-m-d') }}
        </div>
    </div>

    <div class="box">
        <strong>الطالب:</strong> {{ $student->full_name }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>رقم الطالب:</strong> {{ $student->phone ?? '—' }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>رقم ولي الأمر:</strong> {{ $student->parents_phone ?? '—' }}
    </div>

    <table class="summary-table" style="margin-bottom: 18px;">
        <tr>
            <td><span class="num">{{ $quizzes->count() }}</span>إجمالي الكويزات</td>
            <td><span class="num">{{ $avgQuizScore !== null ? $avgQuizScore . '%' : '—' }}</span>متوسط الكويزات</td>
            <td><span class="num">{{ $submissions->count() }}</span>الواجبات المسلمة</td>
            <td><span class="num">{{ $avgAssignmentScore !== null ? $avgAssignmentScore . '%' : '—' }}</span>متوسط الواجبات</td>
        </tr>
    </table>

    <div class="box">
        <div class="title">سجل الكويزات (الحضور والدرجات)</div>
        @if($quizzes->isEmpty())
            <p style="color:#64748b;">لا توجد كويزات مسجلة لهذه المادة حتى الآن.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>الكويز</th>
                        <th>الموعد</th>
                        <th>الحالة</th>
                        <th>الدرجة</th>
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
                            <td>{{ $quiz->title }}</td>
                            <td>{{ $quiz->start_time?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>
                                @if($isCompleted)
                                    <span class="badge-ok">تم الدخول</span>
                                @elseif($isEnded)
                                    <span class="badge-miss">لم يدخل (انتهى)</span>
                                @else
                                    <span class="badge-pend">قادم / متاح</span>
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
        <div class="title">سجل الواجبات</div>
        @if($submissions->isEmpty())
            <p style="color:#64748b;">لا توجد واجبات مسجلة لهذه المادة.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>الواجب</th>
                        <th>تاريخ التسليم</th>
                        <th>الحالة</th>
                        <th>الدرجة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($submissions as $sub)
                        <tr>
                            <td>{{ $sub->assignment->title ?? '—' }}</td>
                            <td>{{ $sub->submitted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $sub->status }}</td>
                            <td>{{ $sub->score !== null ? $sub->score . ' / ' . ($sub->assignment->total_points ?? 100) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($certificates->isNotEmpty())
        <div class="box">
            <div class="title">الشهادات الصادرة من المدرس</div>
            <table>
                <thead>
                    <tr>
                        <th>الشهادة</th>
                        <th>التقدير / الدرجة</th>
                        <th>كود التحقق</th>
                        <th>تاريخ الإصدار</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($certificates as $cert)
                        <tr>
                            <td>{{ $cert->title }}</td>
                            <td>{{ $cert->score_text ?? '—' }}</td>
                            <td>{{ $cert->issued_code }}</td>
                            <td>{{ $cert->issued_at?->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        تم إنشاء هذا التقرير عبر منصة 3lemne — خاص بمادة ({{ $subject->name }}) فقط.
    </div>
</div>
</body>
</html>
