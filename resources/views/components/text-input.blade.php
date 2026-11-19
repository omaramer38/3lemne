@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'px-5 py-3 border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 focus:border-emerald-500 dark:focus:border-emerald-600 focus:ring-emerald-500 dark:focus:ring-emerald-600 rounded-[0.95rem] shadow-sm transition-premium']) }}>
