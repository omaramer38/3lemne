@extends('layouts.app')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $axisEdge = $isRtl ? 'right' : 'left';
        $allEvents = collect($days)->flatMap(fn ($day) => $day['events']);
        
        // Find earliest and latest event times (fallback to 8 AM - 8 PM)
        $minEventMinutes = $allEvents->isNotEmpty() 
            ? $allEvents->min(fn ($e) => ($e['start_at']->hour * 60) + $e['start_at']->minute) 
            : 8 * 60;
            
        $maxEventMinutes = $allEvents->isNotEmpty() 
            ? $allEvents->max(fn ($e) => $e['end_at']->isSameDay($e['start_at'])
                ? ($e['end_at']->hour * 60) + $e['end_at']->minute
                : 22 * 60)
            : 20 * 60;

        // Dynamic but with minimum range 8:00 AM - 8:00 PM
        // Round down to nearest 2-hour slot for start, round up for end
        $timelineStart = floor(min($minEventMinutes, 8 * 60) / 120) * 120;
        $timelineEnd = ceil(max($maxEventMinutes, 20 * 60) / 120) * 120;

        $dayColumnWidth = 100;
        $slotWidth = 240;
        $slotMinutes = 120;
        $rowHeight = 160;
        
        $slotCount = (int) (($timelineEnd - $timelineStart) / $slotMinutes);
        $timeLabels = collect(range(0, $slotCount))->map(function ($index) use ($timelineStart, $slotMinutes) {
            return \Carbon\Carbon::createFromTime(0, 0)->addMinutes($timelineStart + ($index * $slotMinutes));
        });
    @endphp

    <style>
        :root {
            --day-width: 100px;
            --slot-width: 240px;
            --row-height: 160px;
            --grid-color: #e2e8f0;
            --today-bg: #f0f9ff;
            --today-accent: #0ea5e9;
        }

        /* Custom Scrollbar for the table container */
        .overflow-x-auto::-webkit-scrollbar {
            height: 10px;
        }
        .overflow-x-auto::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }
        .overflow-x-auto::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
            border: 2px solid #f1f5f9;
        }
        .overflow-x-auto::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .schedule-board {
            min-width: calc(var(--day-width) + ({{ $slotCount }} * var(--slot-width)));
            background: white;
            border: 1px solid var(--grid-color);
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .schedule-header {
            display: flex;
            background: #f8fafc;
            border-bottom: 2px solid var(--grid-color);
            position: sticky;
            top: 0;
            z-index: 10;
            height: 54px;
        }

        .header-day-label {
            width: var(--day-width);
            flex-shrink: 0;
            border-right: 2px solid var(--grid-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 900;
            color: #64748b;
            text-transform: uppercase;
            background: #f1f5f9;
            letter-spacing: 0.05em;
        }

        [dir="rtl"] .header-day-label {
            border-right: none;
            border-left: 2px solid var(--grid-color);
        }

        .header-time-track {
            position: relative;
            flex-grow: 1;
        }

        .header-cell {
            position: absolute;
            transform: translateX(-50%);
            font-size: 11px;
            font-weight: 800;
            color: #334155;
            white-space: nowrap;
            top: 15px;
            background: white;
            padding: 4px 10px;
            border-radius: 20px;
            border: 1px solid var(--grid-color);
            box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        }

        .header-cell:first-child {
            transform: none;
            left: 20px !important;
        }

        [dir="rtl"] .header-cell {
            transform: translateX(50%);
        }
        
        [dir="rtl"] .header-cell:first-child {
            transform: none;
            left: auto !important;
            right: 20px !important;
        }

        .schedule-row {
            display: grid;
            grid-template-columns: var(--day-width) 1fr;
            min-height: var(--row-height);
            border-bottom: 1px solid var(--grid-color);
        }

        .schedule-row:last-child {
            border-bottom: none;
        }

        .schedule-row.is-today {
            background: var(--today-bg);
        }

        .day-col {
            position: sticky;
            left: 0;
            background: #fff;
            border-right: 2px solid var(--grid-color);
            z-index: 5;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 900;
            color: #1e293b;
            gap: 4px;
        }

        .is-today .day-col {
            background: #e0f2fe;
            color: #0369a1;
        }

        .day-col .day-name {
            font-size: 10px;
            color: #94a3b8;
            text-transform: uppercase;
            font-weight: 800;
        }

        .is-today .day-col .day-name {
            color: var(--today-accent);
        }

        [dir="rtl"] .day-col {
            left: auto;
            right: 0;
            border-right: none;
            border-left: 2px solid var(--grid-color);
        }

        .schedule-track {
            position: relative;
            background-image: 
                linear-gradient(to right, var(--grid-color) 1px, transparent 1px);
            background-size: var(--slot-width) 100%;
            overflow: hidden;
        }

        .event-card {
            position: absolute;
            top: 10px;
            bottom: 10px;
            border-radius: 12px;
            border-width: 2px;
            padding: 12px;
            z-index: 10;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .event-card:hover {
            transform: translateY(-4px);
            z-index: 20;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .event-card-content {
            flex-grow: 1;
            overflow-y: auto;
            padding-right: 6px;
        }
        
        .event-card-content::-webkit-scrollbar {
            width: 4px;
        }
        .event-card-content::-webkit-scrollbar-track {
            background: transparent;
        }
        .event-card-content::-webkit-scrollbar-thumb {
            background: rgba(0,0,0,0.15);
            border-radius: 10px;
        }

        .event-badge {
            font-size: 9px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            opacity: 0.8;
            margin-bottom: 6px;
        }

        .event-title {
            font-size: 14px;
            font-weight: 900;
            line-height: 1.2;
            margin-bottom: 8px;
        }

        .event-meta {
            font-size: 11px;
            font-weight: 700;
            opacity: 0.9;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
    </style>

    <div class="mx-auto max-w-[96rem] space-y-6 pb-24 px-4">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">{{ __('Weekly Schedule') }}</h1>
                <p class="mt-2 text-sm text-slate-500 font-medium">
                    {{ $weekStart->translatedFormat('d M Y') }} - {{ $weekEnd->translatedFormat('d M Y') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('schedule.weekly', ['week' => $weekOffset - 1]) }}"
                    class="rounded-2xl border px-4 py-2.5 text-sm font-medium transition {{ $weekOffset === -1 ? 'border-sky-300 bg-sky-100 text-sky-900 shadow-sm' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                    {{ __('Previous Week') }}
                </a>
                <a href="{{ route('schedule.weekly') }}"
                    class="rounded-2xl px-4 py-2.5 text-sm font-medium transition {{ $weekOffset === 0 ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                    {{ __('Current Week') }}
                </a>
                <a href="{{ route('schedule.weekly', ['week' => $weekOffset + 1]) }}"
                    class="rounded-2xl border px-4 py-2.5 text-sm font-medium transition {{ $weekOffset === 1 ? 'border-emerald-300 bg-emerald-100 text-emerald-900 shadow-sm' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                    {{ __('Next Week') }}
                </a>
            </div>
        </div>

        <div class="flex flex-wrap gap-3 text-sm font-medium">
            <span class="rounded-full border border-cyan-200 bg-cyan-100 px-3 py-1 text-cyan-900">{{ __('Online Session') }}</span>
            <span class="rounded-full border border-orange-200 bg-orange-100 px-3 py-1 text-orange-900">{{ __('Offline Session') }}</span>
            <span class="rounded-full border border-violet-200 bg-violet-100 px-3 py-1 text-violet-900">{{ __('Active Quiz') }}</span>
            <span class="rounded-full border border-slate-300 bg-slate-200 px-3 py-1 text-slate-800">{{ __('Finished Quiz') }}</span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <div class="schedule-board">
                <!-- Time Header -->
                <div class="schedule-header">
                    <div class="header-day-label">{{ __('Day') }}</div>
                    <div class="header-time-track">
                        @foreach ($timeLabels as $index => $timeLabel)
                            <div class="header-cell" style="{{ $axisEdge }}: {{ $index * $slotWidth }}px;">
                                {{ $timeLabel->translatedFormat('h:i A') }}
                            </div>
                        @endforeach
                    </div>
                </div>

                @foreach ($days as $day)
                    <div class="schedule-row {{ $day['date']->isToday() ? 'is-today' : '' }}">
                        <div class="day-col">
                            <span class="day-name">{{ $day['date']->translatedFormat('D') }}</span>
                            <span>{{ $day['date']->format('d') }}</span>
                        </div>

                        <div class="schedule-track">
                            @foreach ($day['events'] as $event)
                                @php
                                    $startMinutes = ($event['start_at']->hour * 60) + $event['start_at']->minute;
                                    $endMinutes = $event['end_at']->isSameDay($event['start_at'])
                                        ? ($event['end_at']->hour * 60) + $event['end_at']->minute
                                        : 24 * 60;
                                    
                                    $eventStart = max($startMinutes, $timelineStart);
                                    $eventEnd = min($endMinutes, $timelineEnd);
                                    
                                    if ($eventEnd <= $timelineStart || $eventStart >= $timelineEnd || $eventEnd <= $eventStart) continue;

                                    $offsetMinutes = $eventStart - $timelineStart;
                                    $durationMinutes = $eventEnd - $eventStart;
                                    
                                    $offsetPx = ($offsetMinutes / $slotMinutes) * $slotWidth;
                                    $width = max(120, ($durationMinutes / $slotMinutes) * $slotWidth);

                                    $palette = match ($event['badge']) {
                                        'Online Session' => 'border-cyan-300 bg-cyan-300/85 text-cyan-950 shadow-cyan-100',
                                        'Offline Session' => 'border-orange-300 bg-orange-300/88 text-orange-950 shadow-orange-100',
                                        'Active Quiz' => 'border-violet-300 bg-violet-300/88 text-violet-950 shadow-violet-100',
                                        default => 'border-slate-300 bg-slate-300/88 text-slate-900 shadow-slate-100',
                                    };
                                @endphp

                                <div class="event-card border-solid border {{ $palette }}"
                                    style="{{ $axisEdge }}: {{ $offsetPx + 4 }}px; width: {{ $width - 8 }}px;">
                                    <div class="event-card-content">
                                        <div class="event-badge">{{ __($event['badge']) }}</div>
                                        <h3 class="event-title">{{ $event['title'] }}</h3>
                                        
                                        <div class="event-meta">
                                            <div class="meta-item">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                <span>{{ $event['start_at']->translatedFormat('h:i') }} - {{ $event['end_at']->translatedFormat('h:i A') }}</span>
                                            </div>
                                            <div class="meta-item">
                                                <i data-lucide="users" class="w-3 h-3"></i>
                                                <span>{{ __($event['group']) }}</span>
                                            </div>
                                            <div class="meta-item">
                                                <i data-lucide="map-pin" class="w-3 h-3"></i>
                                                <span class="truncate">{{ $event['meta'] }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-500">
            {{ __('Finished quizzes appear once after they end. Once the teacher opens the weekly schedule and sees them, they disappear from later weekly views automatically.') }}
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            // Auto-scroll logic only
            const now = new Date();
            const minutes = (now.getHours() * 60) + now.getMinutes();
            const timelineStart = {{ $timelineStart }};
            const timelineEnd = {{ $timelineEnd }};
            const slotMinutes = 120;
            const slotWidth = 240;

            if (minutes >= timelineStart && minutes <= timelineEnd) {
                const offsetMinutes = minutes - timelineStart;
                const left = (offsetMinutes / slotMinutes) * slotWidth;
                
                const container = document.querySelector('.overflow-x-auto');
                if(container) {
                    container.scrollLeft = left - (container.clientWidth / 2) + 100;
                }
            }
        });
    </script>
@endsection
