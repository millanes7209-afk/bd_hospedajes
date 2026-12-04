@php
    $active = $active ?? 'vivo';
    $cierresPendientesTab = \App\Models\CierreDiario::where('estado', 'pendiente')->where('origen', 'remoto')->count();
@endphp
<div class="grid grid-cols-3 gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
    <a href="{{ route('carritos.index') }}"
        class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center {{ $active === 'vivo' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold' }}">
        <i class="fa-solid fa-store"></i>
        <span>EN VIVO</span>
    </a>

    <a href="{{ route('despachos.index') }}"
        class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center {{ $active === 'despachos' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold' }}">
        <i class="fa-solid fa-truck-fast"></i>
        <span>DESPACHOS</span>
    </a>

    <a href="{{ route('cierres.index') }}"
        class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center {{ $active === 'cierres' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold' }}">
        <i class="fa-solid fa-calendar-check"></i>
        <span>CIERRES</span>
        @if($cierresPendientesTab > 0)
            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black bg-rose-600 text-white">
                {{ $cierresPendientesTab }}
            </span>
        @endif
    </a>
</div>
