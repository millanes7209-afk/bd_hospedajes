@extends('layouts.app')

@section('title', 'Nuevo Despacho — Salteñas')

@section('content')
    <div class="space-y-6">
        <div class="max-w-2xl mx-auto space-y-6">

        {{-- Header --}}
        <div class="flex items-center gap-3">
            <a href="{{ route('despachos.index') }}"
                class="p-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition text-sm">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="fa-solid fa-truck-fast text-orange-500"></i> Nuevo Despacho
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Asigna el stock diario a un carrito.
                </p>
            </div>
        </div>

        {{-- Formulario con cálculo automático del total de salteñas --}}
        <form method="POST" action="{{ route('despachos.store') }}" id="formDespacho"
            class="fixed inset-0 z-[10000] flex items-center justify-center overflow-y-auto bg-slate-950/75 backdrop-blur-sm p-3">
            @csrf
            <div class="w-full max-w-4xl max-h-[94vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl p-4 sm:p-6 space-y-6">
            <input type="hidden" name="_modal" value="despacho">
            @if($errors->any())<div role="alert" class="rounded-xl border border-rose-300 bg-rose-50 p-3 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>@endif
            <div class="flex items-center justify-between"><h2 class="text-sm font-black uppercase">Registrar despacho</h2><a href="{{ route('despachos.index') }}" class="text-slate-400"><i class="fa-solid fa-xmark"></i></a></div>

            {{-- Carrito y Fecha --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1.5">
                        Carrito (Punto de Venta) <span class="text-rose-500">*</span>
                    </label>
                    <select name="carrito_id" required
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200 text-sm font-bold px-3 py-2.5 focus:ring-2 focus:ring-amber-500 focus:outline-none transition">
                        <option value="">— Seleccionar carrito —</option>
                        @foreach($carritos as $c)
                            <option value="{{ $c->id }}" {{ old('carrito_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <input type="hidden" name="fecha" value="{{ now()->toDateString() }}">
                    <div class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-slate-800 dark:text-slate-200 text-sm font-bold px-3 py-2.5 flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-calendar-check text-emerald-500"></i>
                            {{ now()->format('d/m/Y') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Variantes / Cantidades --}}
            <div>
                <div class="flex items-center justify-between mb-3">
                    <label class="text-[10px] font-black uppercase text-slate-500 dark:text-slate-400">
                        Salteñas <span class="text-rose-500">*</span>
                    </label>
                    @if($variantes->isEmpty())
                        <span class="text-[10px] text-rose-500 font-bold">⚠ No hay variantes activas</span>
                    @endif
                </div>

                <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden shadow-sm">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950/50 border-b border-slate-200 dark:border-slate-700">
                                <th class="px-4 py-2.5 text-left font-black uppercase text-slate-500 dark:text-slate-400">
                                    Salteña</th>
                                <th
                                    class="px-4 py-2.5 text-center font-black uppercase text-slate-500 dark:text-slate-400 w-36">
                                    Cantidad</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($variantes as $i => $v)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-4 py-3 font-bold text-slate-700 dark:text-slate-300">
                                        <input type="hidden" name="detalles[{{ $i }}][variante_id]" value="{{ $v->id }}">
                                        <span class="text-sm font-bold text-slate-900 dark:text-white">{{ $v->nombre }}</span><span class="block text-[10px] uppercase text-slate-500">Disponible: {{ number_format((float)$v->stock_listas, 0) }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="detalles[{{ $i }}][cantidad_enviada]" min="0" max="{{ (int)$v->stock_listas }}"
                                            value="{{ old("detalles.$i.cantidad_enviada", 0) }}"
                                            onfocus="this.select()"
                                            onclick="this.select()"
                                            placeholder="0"
                                            class="saltena-qty-input w-full rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200 text-sm font-black text-center px-2 py-1.5 focus:ring-2 focus:ring-amber-500 focus:outline-none transition">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="px-4 py-8 text-center text-slate-400 dark:text-slate-600 text-xs">
                                        No hay salteñas horneadas disponibles para despachar.
                                        <a href="{{ route('productos.index', ['tab' => 'variantes']) }}"
                                            class="text-amber-500 hover:underline ml-1">Crear variante</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(!$variantes->isEmpty())
                            <tfoot>
                                <tr class="bg-amber-50 dark:bg-amber-950/40 border-t-2 border-amber-300 dark:border-amber-700/60">
                                    <td class="px-4 py-3.5 text-left font-black uppercase text-amber-900 dark:text-amber-300 text-xs">
                                        <div class="flex items-center gap-2">
                                            <i class="fa-solid fa-calculator text-amber-500 text-sm"></i>
                                            <span>TOTAL:</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <div class="inline-flex items-baseline justify-center gap-1 px-3.5 py-1.5 rounded-xl bg-amber-500 text-slate-950 shadow-sm font-black">
                                            <span id="totalSaltenasBadge" class="text-base">0</span>
                                            <span class="text-[10px] uppercase font-bold">uds</span>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                <p class="text-[10px] text-slate-400 dark:text-slate-600 mt-1.5 flex items-center gap-1">
                    <i class="fa-solid fa-circle-info"></i>
                    Las variantes con cantidad 0 no se guardarán. Debes enviar al menos una con cantidad ≥ 1.
                </p>
            </div>

            {{-- Observaciones --}}
            <div>
                <label class="block text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 mb-1.5">
                    Observaciones (opcional)
                </label>
                <textarea name="observaciones" rows="2" maxlength="1000"
                    placeholder="Ej: Incluye 10 unidades especiales para evento..."
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200 text-sm px-3 py-2.5 focus:ring-2 focus:ring-amber-500 focus:outline-none transition resize-none uppercase">{{ old('observaciones') }}</textarea>
            </div>

            {{-- Acciones --}}
            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('despachos.index') }}"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-xs font-black uppercase transition">
                    Cancelar
                </a>
                <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase shadow-md shadow-amber-500/20 transition-all flex items-center gap-2">
                    <i class="fa-solid fa-truck-fast"></i> Registrar Despacho
                </button>
            </div>
            </div>
        </form>
        </div>
        @include('partials.carritos-tabs', ['active' => 'despachos'])
    </div>

    {{-- Script reactivo para calcular en tiempo real el total acumulado de salteñas --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function recalcularTotalDespacho() {
                let total = 0;
                document.querySelectorAll('.saltena-qty-input').forEach(function (input) {
                    const cant = parseInt(input.value) || 0;
                    total += cant;
                });

                const badge = document.getElementById('totalSaltenasBadge');
                if (badge) badge.textContent = total;
            }

            document.querySelectorAll('.saltena-qty-input').forEach(function (input) {
                input.addEventListener('invalid', function () {
                    const disponible = Number(input.max || 0);
                    input.setCustomValidity(`Solo hay ${disponible} salteñas disponibles.`);
                });
                input.addEventListener('input', function () { input.setCustomValidity(''); });
                input.addEventListener('input', recalcularTotalDespacho);
                input.addEventListener('change', recalcularTotalDespacho);
                input.addEventListener('keyup', recalcularTotalDespacho);
            });

            // Cálculo inicial
            recalcularTotalDespacho();
        });
    </script>
@endsection
