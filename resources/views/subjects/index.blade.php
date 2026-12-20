@extends('layouts.app')

@section('content')

    <div class="space-y-10 pb-40">

        <!-- Page Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

            <!-- Title -->
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 tracking-tight">
                {{ __('My Subjects') }}
            </h1>

            <!-- Add Button -->
            <button id="openAddSubjectButton" type="button" onclick="openAddModal()"
                class="flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 text-white font-medium hover:bg-blue-700 active:scale-95 transition shadow-sm w-full md:w-auto">
                <i data-lucide="plus" class="w-5 h-5"></i>
                {{ __('Add Subject') }}
            </button>

        </div>

        <!-- Subscription Status Card -->
        @if($subscription)
            @php
                $daysLeft = now()->diffInDays($subscription->ended_at, false);
                $isLow = $daysLeft <= 5;
                $isExpired = $daysLeft < 0;
            @endphp
            <div class="rounded-3xl p-6 border {{ $isExpired ? 'bg-rose-50 border-rose-100' : ($isLow ? 'bg-amber-50 border-amber-100' : 'bg-indigo-50 border-indigo-100') }} flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex items-center gap-5">
                    <div class="p-4 {{ $isExpired ? 'bg-rose-500' : ($isLow ? 'bg-amber-500' : 'bg-indigo-600') }} rounded-2xl shadow-lg">
                        <i data-lucide="crown" class="w-8 h-8 text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-black {{ $isExpired ? 'text-rose-900' : ($isLow ? 'text-amber-900' : 'text-indigo-900') }}">
                            {{ $subscription->plan->name }}
                        </h2>
                        <p class="text-sm {{ $isExpired ? 'text-rose-600' : ($isLow ? 'text-amber-600' : 'text-indigo-600') }} font-medium">
                            {{ $isExpired ? __('Your subscription has ended. Please renew to continue.') : __('You are currently subscribed to this plan and benefiting from all its features.') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-4 bg-white/50 backdrop-blur-sm px-4 sm:px-6 py-4 rounded-2xl border border-white">
                    <div class="text-center px-2 sm:px-4 border-e border-gray-200">
                        <p class="text-[10px] uppercase font-bold text-gray-400 tracking-widest">{{ __('Remaining') }}</p>
                        <p class="text-2xl font-black {{ $isExpired ? 'text-rose-600' : ($isLow ? 'text-amber-600' : 'text-indigo-600') }}">
                            {{ number_format(max(0, $daysLeft), 0) }}
                        </p>
                        <p class="text-[10px] font-bold text-gray-500">{{ __('Days') }}</p>
                    </div>
                    <div class="text-center px-2 sm:px-4">
                        <p class="text-[10px] uppercase font-bold text-gray-400 tracking-widest">{{ __('Expires on') }}</p>
                        <p class="text-sm font-black text-gray-700">{{ $subscription->ended_at->format('Y-m-d') }}</p>
                        <p class="text-[10px] font-bold text-gray-500">{{ $subscription->ended_at->diffForHumans() }}</p>
                    </div>
                </div>

                <div class="mt-4 md:mt-0 text-[10px] text-gray-500 font-medium md:max-w-[200px] leading-relaxed">
                    <i data-lucide="info" class="inline w-3 h-3 -mt-0.5 mr-1"></i>
                    {{ __('For alternative payment methods, please contact support at') }} {{ \App\Models\Setting::get('support_phone', '01067855817') }}
                </div>
            </div>
        @endif

        <!-- Profit Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-md ring-4 ring-rose-50 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-rose-50 rounded-full opacity-50 group-hover:scale-150 transition-transform duration-700"></div>
                <div class="flex items-center justify-between relative z-10">
                    <div>
                        <p class="text-sm font-bold text-rose-500 uppercase tracking-wider">{{ __('Students in quizzes now') }}</p>
                        <p class="text-4xl font-black text-rose-600 animate-pulse">{{ $liveStudentsCount }}</p>
                        <p class="text-[10px] text-rose-400 mt-1">{{ __('Real-time update') }}</p>
                    </div>
                    <div class="p-3 bg-rose-500 rounded-2xl shadow-lg shadow-rose-200">
                        <i data-lucide="zap" class="w-8 h-8 text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">{{ __('Profit this month') }}</p>
                    <p class="text-3xl font-bold text-green-600 mt-1">{{ number_format($currentMonthProfit) }} ج.م</p>
                </div>
                <div class="bg-green-50 p-3 rounded-xl shadow-sm">
                    <i data-lucide="trending-up" class="w-8 h-8 text-green-600"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">{{ __('Profit last month') }}</p>
                    <p class="text-3xl font-bold text-blue-600 mt-1">{{ number_format($lastMonthProfit) }} ج.م</p>
                </div>
                <div class="bg-blue-50 p-3 rounded-xl shadow-sm">
                    <i data-lucide="calendar" class="w-8 h-8 text-blue-600"></i>
                </div>
            </div>
        </div>

        @if($activeQuizzes->count() > 0)
        <!-- Live Quizzes List -->
        <div class="bg-slate-900 rounded-3xl p-6 shadow-xl border border-slate-800">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-3 h-3 bg-rose-500 rounded-full animate-ping"></div>
                <h2 class="text-white font-bold text-lg">{{ __('Currently active quizzes with students') }}</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($activeQuizzes as $liveQuiz)
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <p class="text-white font-bold text-sm truncate max-w-[150px]">{{ $liveQuiz->title }}</p>
                            <p class="text-slate-400 text-[10px]">{{ $liveQuiz->subject->name }}</p>
                        </div>
                        <div class="flex flex-col items-center bg-rose-500/20 px-3 py-1 rounded-xl border border-rose-500/30">
                            <span class="text-rose-500 font-black text-lg leading-tight">{{ $liveQuiz->live_count }}</span>
                            <span class="text-rose-500 text-[8px] font-bold uppercase">Live</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($latestTutorial)
        <!-- Latest Tutorial Banner -->
        <div class="bg-gradient-to-r from-indigo-600 to-sky-600 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row items-center justify-between gap-6 overflow-hidden relative group">
            <div class="absolute -right-10 -top-10 w-40 h-40 bg-white/10 rounded-full blur-3xl group-hover:scale-150 transition-transform duration-700"></div>
            
            <form action="{{ route('tutorials.dismiss') }}" method="POST" class="absolute top-4 right-4 z-20">
                @csrf
                <input type="hidden" name="tutorial_id" value="{{ $latestTutorial->id }}">
                <button type="submit" class="p-2 bg-white/10 hover:bg-white/20 rounded-xl transition-colors" title="{{ __('Dismiss') }}">
                    <i data-lucide="x" class="w-4 h-4 text-white"></i>
                </button>
            </form>

            <div class="flex items-center gap-5 relative z-10">
                <div class="w-16 h-16 bg-white/20 backdrop-blur-md rounded-2xl flex items-center justify-center border border-white/30">
                    <i data-lucide="monitor-play" class="w-8 h-8 text-white"></i>
                </div>
                <div>
                    <p class="text-indigo-100 text-xs font-black uppercase tracking-widest mb-1">{{ __('New Tutorial Available') }}</p>
                    <h3 class="text-xl font-bold">{{ $latestTutorial->title }}</h3>
                </div>
            </div>

            <a href="{{ route('tutorials.index') }}" class="px-8 py-3 bg-white text-indigo-600 rounded-2xl font-bold hover:bg-indigo-50 transition-premium shadow-lg relative z-10">
                {{ __('Watch Now') }}
            </a>
        </div>
        @endif

        <!-- Search Bar -->
        <div class="flex items-center gap-3">

            <div class="relative w-full md:max-w-md">

                <div class="absolute inset-y-0 left-3 flex items-center text-gray-400">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </div>

                <input type="text" id="searchInput" placeholder="{{ __('Search subjects...') }}" class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200
                                            focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                                            transition shadow-sm bg-white">

            </div>

            <!-- Search Button -->
            <button onclick="focusSearch()" class="flex items-center gap-2 px-4 py-2.5 rounded-xl
                                        bg-blue-600 text-white
                                        hover:bg-blue-700 active:scale-95 transition shadow-sm">

                <i data-lucide="search" class="w-4 h-4"></i>


            </button>

        </div>

        <!-- Cards -->
        <div id="subjectsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-20">
            @forelse ($subjects as $subject)
                <div class="bg-white rounded-2xl p-5 border border-gray-100 hover:shadow-md hover:-translate-y-1 transition duration-200 flex flex-col justify-between">
                    <a href="{{ route('subjects.show', $subject) }}" class="block flex-1 cursor-pointer">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-lg font-semibold text-gray-800">{{ $subject->name }}</h2>
                            <i data-lucide="book" class="w-5 h-5 text-gray-400"></i>
                        </div>

                        <div class="text-sm text-gray-500 space-y-3">
                            <p>{{ $subject->description ?? __('No description yet.') }}</p>
                            
                            <div class="pt-4 border-t border-gray-50 grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <p class="text-gray-400">{{ __('Month') }} {{ now()->translatedFormat('M') }}</p>
                                    <p class="font-semibold text-green-600 text-sm">{{ number_format($subjectCurrentProfits[$subject->id] ?? 0) }} {{ __('EGP') }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-400">{{ __('Last Month') }}</p>
                                    <p class="font-semibold text-blue-600 text-sm">{{ number_format($subjectLastProfits[$subject->id] ?? 0) }} {{ __('EGP') }}</p>
                                </div>
                            </div>
                        </div>
                    </a>

                    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-2">
                        <a href="{{ route('subjects.show', $subject) }}"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-gray-50 text-gray-700 hover:bg-gray-100 text-xs font-semibold transition">
                            <i data-lucide="folder-open" class="w-3.5 h-3.5"></i>
                            {{ __('Manage') }}
                        </a>
                        <a href="{{ route('quizzes.index', $subject) }}"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold transition">
                            <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                            {{ __('Quizzes') }}
                        </a>
                    </div>
                </div>
            @empty
                <div
                    class="col-span-full bg-white rounded-2xl p-6 border border-dashed border-gray-300 text-center text-gray-500">
                    {{ __('No subjects yet. Click "Add Subject" to add a new subject.') }}
                </div>
            @endforelse
        </div>

    </div>

    <!-- Add Subject Modal -->
    <div id="addModal" class="fixed inset-0 bg-slate-900/20 backdrop-blur-sm hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white/95 backdrop-brightness-100 rounded-2xl shadow-xl max-w-md w-full p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-semibold text-gray-800">{{ __('Add New Subject') }}</h3>
                    <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <form id="subjectForm" action="{{ route('subjects.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Subject Name') }}</label>
                        <input type="text" id="name" name="name"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="{{ __('Enter subject name') }}" required>
                        <p id="nameError" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description') }}</label>
                        <textarea id="description" name="description" rows="3"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="{{ __('Enter subject description') }}"></textarea>
                        <p id="descriptionError" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="closeAddModal()"
                            class="flex-1 px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                            {{ __('Cancel') }}
                        </button>
                        <button id="subjectSubmit" type="submit"
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            {{ __('Add Subject') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Additional Mobile Spacer -->
        <div class="h-40 md:hidden"></div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
            clearSubjectErrors();
            document.getElementById('subjectForm').reset();
        }

        function clearSubjectErrors() {
            ['nameError', 'descriptionError'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.textContent = '';
                    el.classList.add('hidden');
                }
            });
        }

        function createSubjectCard(subject) {
            const card = document.createElement('a');
            card.href = `/subjects/${subject.id}`;
            card.className = 'block bg-white rounded-2xl p-5 border border-gray-100 hover:shadow-md hover:-translate-y-1 transition duration-200 cursor-pointer';
            card.innerHTML = `
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-lg font-semibold text-gray-800">${subject.name}</h2>
                        <i data-lucide="book" class="w-5 h-5 text-gray-400"></i>
                    </div>
                    <div class="text-sm text-gray-500 space-y-3">
                        <p>${subject.description || 'No description yet.'}</p>
                        <div class="pt-4 border-t border-gray-50 grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <p class="text-gray-400">شهر ${new Date().toLocaleString('ar-EG', {month: 'short'})}</p>
                                <p class="font-semibold text-green-600 text-sm">0 ج.م</p>
                            </div>
                            <div>
                                <p class="text-gray-400">الشهر الماضي</p>
                                <p class="font-semibold text-blue-600 text-sm">0 ج.م</p>
                            </div>
                        </div>
                    </div>
                `;

            return card;
        }

        document.getElementById('subjectForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            clearSubjectErrors();
            const form = e.target;
            const submitButton = document.getElementById('subjectSubmit');
            submitButton.disabled = true;
            const formData = new FormData(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': formData.get('_token'),
                    },
                    body: formData,
                });

                if (!response.ok) {
                    const data = await response.json();
                    if (data.errors) {
                        Object.keys(data.errors).forEach(key => {
                            const errorEl = document.getElementById(`${key}Error`);
                            if (errorEl) {
                                errorEl.textContent = data.errors[key][0];
                                errorEl.classList.remove('hidden');
                            }
                        });
                    }
                    return;
                }

                const data = await response.json();
                document.getElementById('subjectsGrid').prepend(createSubjectCard(data.subject));
                closeAddModal();
            } catch (error) {
                console.error(error);
            } finally {
                submitButton.disabled = false;
            }
        });

        document.getElementById('addModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeAddModal();
            }
        });

        // Search functionality
        function focusSearch() {
            document.getElementById('searchInput').focus();
        }

        document.getElementById('searchInput').addEventListener('keyup', function (e) {
            const query = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('#subjectsGrid > a, #subjectsGrid > div');

            cards.forEach(card => {
                const title = card.querySelector('h2')?.textContent.toLowerCase() || '';
                const description = card.querySelector('.text-gray-500')?.textContent.toLowerCase() || '';

                if (title.includes(query) || description.includes(query)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>

@endsection