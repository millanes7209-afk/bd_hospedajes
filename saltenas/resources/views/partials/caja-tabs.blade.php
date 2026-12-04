@php
    $active = $active ?? 'boveda';
@endphp
<div class="grid grid-cols-3 gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
    <a href="{{ route('boveda.index') }}"
        class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center {{ $active === 'boveda' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold' }}">
        <i class="fa-solid fa-vault"></i>
        <span>BÓVEDA</span>
    </a>

    <a href="{{ route('compras.index') }}"
        class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center {{ $active === 'compras' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold' }}">
        <i class="fa-solid fa-cart-shopping"></i>
        <span>COMPRAS</span>
    </a>

    <a href="{{ route('insumos.index') }}"
        class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center {{ $active === 'insumos' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold' }}">
        <i class="fa-solid fa-boxes-stacked"></i>
        <span>INSUMOS</span>
    </a>
</div>
