@extends('layouts.app')

@section('title', 'INSUMOS — CAJA | SALTEÑAS')

@section('content')
    <div class="space-y-6" x-data="insumosCrud({
        storeUrl: '{{ route('insumos.store') }}',
        updateBaseUrl: '{{ url('/insumos') }}',
        insumos: {{ json_encode($insumosJson) }}
    })" @keydown.escape.window="closeAllModals()">

        @include('partials.caja-tabs', ['active' => 'insumos'])

        <!-- Encabezado y Botones CRUD Tradicional -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-amber-500"></i> INSUMOS & ALMACÉN
                </h1>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase mt-0.5">
                    STOCK, RENDIMIENTO DE PELADO Y SALIDAS (CASA VS. DAÑADO)
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="showMovimientos = !showMovimientos"
                    :class="showMovimientos ? 'bg-slate-800 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                    class="px-3 py-2.5 rounded-xl font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>MOVIMIENTOS</span>
                </button>
                <button type="button" @click="openPelar()"
                    class="px-3 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-seedling"></i>
                    <span>PELAR</span>
                </button>
                <button type="button" @click="openCreate()"
                    class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-plus"></i>
                    <span>AGREGAR</span>
                </button>
            </div>
        </div>

        <!-- Panel Desplegable: MOVIMIENTOS (Consumo en Casa vs. Dañado / Podrido vs. Pelado) -->
        <div x-show="showMovimientos" x-cloak class="space-y-4">
            <!-- 2 Tarjetas Mensuales Claramente Separadas -->
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-white dark:bg-slate-900 border-2 border-indigo-200 dark:border-indigo-900/60 p-4 rounded-xl shadow-sm">
                    <span class="text-[10px] font-black text-indigo-600 dark:text-indigo-400 uppercase tracking-wider block">
                        🏠 CONSUMO EN CASA (MES)
                    </span>
                    <span class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight block mt-0.5">
                        Bs. {{ number_format($totalConsumoCasaMes, 2) }}
                    </span>
                    <span class="text-[9px] font-bold text-slate-400 uppercase block mt-0.5">
                        RETIRO PROPIO · NO ES PÉRDIDA
                    </span>
                </div>

                <div class="bg-white dark:bg-slate-900 border-2 border-rose-200 dark:border-rose-900/60 p-4 rounded-xl shadow-sm">
                    <span class="text-[10px] font-black text-rose-600 dark:text-rose-400 uppercase tracking-wider block">
                        🗑️ DAÑADO / PODRIDO (MES)
                    </span>
                    <span class="text-xl sm:text-2xl font-black text-rose-600 dark:text-rose-400 tracking-tight block mt-0.5">
                        Bs. {{ number_format($totalDanadoMes, 2) }}
                    </span>
                    <span class="text-[9px] font-bold text-slate-400 uppercase block mt-0.5">
                        MERMA REAL DE ALMACÉN
                    </span>
                </div>
            </div>

            <!-- Tabla de Movimientos Filtrable -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-black text-slate-900 dark:text-white uppercase">HISTORIAL DE SALIDAS Y PELADOS</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="filtroMov = 'todos'" :class="filtroMov === 'todos' ? 'bg-slate-800 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase">TODOS</button>
                        <button type="button" @click="filtroMov = 'consumo_casa'" :class="filtroMov === 'consumo_casa' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300'" class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase">🏠 CASA</button>
                        <button type="button" @click="filtroMov = 'danado'" :class="filtroMov === 'danado' ? 'bg-rose-600 text-white' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300'" class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase">🗑️ DAÑADO</button>
                        <button type="button" @click="filtroMov = 'pelado'" :class="filtroMov === 'pelado' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300'" class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase">🫛 PELADO</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 text-[9px] font-black uppercase text-slate-400">
                                <th class="py-2 px-3">FECHA</th>
                                <th class="py-2 px-3">TIPO</th>
                                <th class="py-2 px-3">DETALLE</th>
                                <th class="py-2 px-3 text-right">VALOR EST.</th>
                                <th class="py-2 px-2 text-center"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($movimientos as $m)
                                <tr x-show="filtroMov === 'todos' || filtroMov === '{{ $m->tipo }}'" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                    <td class="py-2.5 px-3 font-bold text-slate-500 whitespace-nowrap">{{ $m->fecha->format('d/m/Y') }}</td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        @if($m->tipo === 'consumo_casa')
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-indigo-100 text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300">🏠 CONSUMO CASA</span>
                                        @elseif($m->tipo === 'danado')
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">🗑️ DAÑADO / PODRIDO</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">🫛 PELADO</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3">
                                        @if($m->tipo === 'pelado')
                                            <span class="font-black text-slate-900 dark:text-white uppercase">
                                                {{ $m->insumo->nombre ?? '—' }} (-{{ (float)$m->cantidad }} {{ $m->insumo->unidad_medida ?? '' }})
                                                → {{ $m->insumoDestino->nombre ?? '—' }} (+{{ (float)$m->cantidad_destino }} {{ $m->insumoDestino->unidad_medida ?? '' }})
                                            </span>
                                        @else
                                            <span class="font-black text-slate-900 dark:text-white uppercase">
                                                {{ $m->insumo->nombre ?? '—' }} (-{{ (float)$m->cantidad }} {{ $m->insumo->unidad_medida ?? '' }})
                                            </span>
                                        @endif
                                        @if($m->observacion)
                                            <span class="block text-[10px] font-semibold text-slate-400 uppercase">{{ $m->observacion }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-black whitespace-nowrap {{ $m->tipo === 'danado' ? 'text-rose-600 dark:text-rose-400' : ($m->tipo === 'consumo_casa' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-600 dark:text-slate-300') }}">
                                        Bs. {{ number_format((float)$m->costo_estimado, 2) }}
                                    </td>
                                    <td class="py-2.5 px-2 text-center">
                                        <form action="{{ route('insumos.movimiento.destroy', $m->id) }}" method="POST" class="inline"
                                            onsubmit="return confirm('¿Anular este movimiento y devolver el stock?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 text-xs" title="Anular y restaurar stock">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-slate-400 font-bold uppercase text-xs">
                                        SIN MOVIMIENTOS REGISTRADOS TODAVÍA.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Buscador rápido + Tabla a ancho completo -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
            <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <span class="text-[11px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                    {{ $insumos->where('stock_actual', '>', 0)->count() }} DISPONIBLES · {{ $insumos->count() }} TOTAL
                </span>
                <div class="relative w-full sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" x-model="search" placeholder="BUSCAR INSUMO..."
                        class="w-full pl-8 pr-3 py-1.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-amber-500 focus:outline-none">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase text-slate-500 dark:text-slate-400">
                            <th class="py-2.5 px-4">INSUMO</th>
                            <th class="py-2.5 px-3 text-center">UNIDAD</th>
                            <th class="py-2.5 px-3 text-right">COSTO</th>
                            <th class="py-2.5 px-3 text-right">STOCK</th>
                            <th class="py-2.5 px-4 text-center">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($insumos as $ins)
                            @php
                                $rend = (float)($ins->rendimiento_porcentaje ?? 100);
                            @endphp
                            <tr x-show="!search || '{{ strtolower($ins->nombre) }}'.includes(search.toLowerCase())"
                                class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 {{ (float)$ins->stock_actual <= 0 ? 'opacity-70 bg-slate-50/40 dark:bg-slate-950/40' : '' }}">
                                <td class="py-3 px-4 font-black text-slate-900 dark:text-white uppercase">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if((float)$ins->stock_actual > 0)
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Disponible"></span>
                                        @else
                                            <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0" title="Agotado"></span>
                                        @endif
                                        <span>{{ $ins->nombre }}</span>
                                        @if($rend < 100)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-[9px] font-black">
                                                {{ rtrim(rtrim(number_format($rend, 2), '0'), '.') }}% ÚTIL
                                            </span>
                                        @endif
                                    </div>
                                    @if($ins->unidades && $ins->unidades->isNotEmpty())
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @foreach($ins->unidades as $un)
                                                @php
                                                    $fb = (float)$un->factor_base;
                                                    $uBase = strtolower($ins->unidad_medida);
                                                    $pesoMap = ['kg' => 1.0, 'g' => 0.001, 'libra' => 0.5, 'cuartilla' => 2.875, 'arroba' => 11.5, 'quintal' => 46.0];
                                                    if (isset($pesoMap[$uBase]) && ($fb * $pesoMap[$uBase]) < 1) {
                                                        $eqTxt = rtrim(rtrim(number_format($fb * $pesoMap[$uBase] * 1000, 2, '.', ''), '0'), '.') . ' g';
                                                    } elseif (isset($pesoMap[$uBase]) && $uBase !== 'kg') {
                                                        $eqTxt = rtrim(rtrim(number_format($fb * $pesoMap[$uBase], 3, '.', ''), '0'), '.') . ' kg';
                                                    } elseif ($uBase === 'litro' && $fb < 1) {
                                                        $eqTxt = rtrim(rtrim(number_format($fb * 1000, 2, '.', ''), '0'), '.') . ' ml';
                                                    } else {
                                                        $eqTxt = rtrim(rtrim(number_format($fb, 4, '.', ''), '0'), '.') . ' ' . $uBase;
                                                    }
                                                @endphp
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase {{ $un->tipo === 'cocina' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300' }}">
                                                    1 {{ $un->nombre }} = {{ $eqTxt }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @php
                                        $uRaw = strtolower(trim($ins->unidad_medida));
                                        $uShort = match($uRaw) {
                                            'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kg',
                                            'gramo', 'gramos', 'gr' => 'g',
                                            'litro', 'litros', 'l' => 'lt',
                                            'mililitro', 'mililitros' => 'ml',
                                            default => $uRaw,
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-black text-slate-600 dark:text-slate-400 uppercase">
                                        {{ $uShort }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-black">
                                    @if($ins->ultimo_precio > 0)
                                        @php
                                            $pDec = $ins->ultimo_precio < 1 ? 4 : 2;
                                            $pNetoDec = $ins->precio_neto < 1 ? 4 : 2;
                                        @endphp
                                        <span class="text-amber-600 dark:text-amber-400 block">
                                            Bs. {{ rtrim(rtrim(number_format($ins->ultimo_precio, $pDec), '0'), '.') }}
                                        </span>
                                        @if($rend < 100)
                                            <span class="text-[9px] font-bold text-rose-500 block">
                                                Bs. {{ rtrim(rtrim(number_format($ins->precio_neto, $pNetoDec), '0'), '.') }} limpio
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">SIN COMPRA</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-bold">
                                    @if((float)$ins->stock_actual > 0)
                                        <span class="text-emerald-600 dark:text-emerald-400 font-black">
                                            {{ $ins->formatStock() }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 font-bold text-[10px] uppercase">0</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <!-- Botón Salida (Casa vs Dañado) -->
                                        <button type="button" @click="openSalida({{ $ins->id }})"
                                            class="px-2 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-100 dark:hover:bg-indigo-950/60 text-slate-600 dark:text-slate-300 hover:text-indigo-700 dark:hover:text-indigo-300 text-[10px] font-black uppercase transition-all"
                                            title="Registrar salida (Consumo en Casa o Dañado/Podrido)">
                                            SALIDA
                                        </button>

                                        <!-- Editar (Lápiz) -->
                                        <button type="button"
                                            @click="openEdit({
                                                id: {{ $ins->id }},
                                                nombre: @js($ins->nombre),
                                                unidad_medida: @js(strtolower($ins->unidad_medida)),
                                                stock_actual: {{ (float)$ins->stock_actual }},
                                                rendimiento_porcentaje: {{ $rend }},
                                                unidades: @js($ins->unidades->map(fn($u) => ['nombre' => $u->nombre, 'tipo' => $u->tipo ?? 'empaque', 'factor_base' => (float)$u->factor_base])->values())
                                            })"
                                            class="p-2 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-950/40 text-slate-500 hover:text-amber-600 transition-all text-xs"
                                            title="Editar Insumo y Rendimiento">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>

                                        <!-- Eliminar (Basurero) -->
                                        <form action="{{ route('insumos.destroy', $ins->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Eliminar este insumo?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 transition-all text-xs" title="Eliminar Insumo">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400 font-bold uppercase text-xs">
                                    NO HAY INSUMOS REGISTRADOS AÚN. TOCA "+ AGREGAR".
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 1: CREAR / EDITAR INSUMO + MINICALCULADORA DUAL (%)      -->
        <!-- ============================================================== -->
        <div x-show="modalOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="modalOpen = false"
                class="w-full max-w-md max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-amber-400 uppercase flex items-center gap-2">
                        <i class="fa-solid text-amber-500" :class="editingId ? 'fa-pen' : 'fa-plus-circle'"></i>
                        <span x-text="editingId ? 'EDITAR INSUMO' : 'NUEVO INSUMO'"></span>
                    </h2>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <form :action="editingId ? `${updateBaseUrl}/${editingId}` : storeUrl" method="POST" class="p-5 overflow-y-auto space-y-4">
                    @csrf
                    <template x-if="editingId">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                            NOMBRE DEL INSUMO <span class="text-amber-500">*</span>
                        </label>
                        <input type="text" name="nombre" x-model="form.nombre" required placeholder="EJ. PAPA, ARVEJA, HARINA"
                            @focus="$event.target.select()" @click="$event.target.select()"
                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-amber-500 focus:outline-none uppercase">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                UNIDAD <span class="text-amber-500">*</span>
                            </label>
                            <select name="unidad_medida" x-model="form.unidad_medida" required
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 uppercase focus:border-amber-500 focus:outline-none">
                                <option value="kg">KG</option>
                                <option value="g">G</option>
                                <option value="libra">LIBRA (500 G)</option>
                                <option value="cuartilla">CUARTILLA (2.875 KG)</option>
                                <option value="arroba">ARROBA (11.5 KG)</option>
                                <option value="quintal">QUINTAL (46 KG)</option>
                                <option value="litro">LT</option>
                                <option value="ml">ML</option>
                                <option value="unidad">UNIDAD</option>
                                <option value="caldito">CALDITO</option>
                                <option value="cajita">CAJITA</option>
                                <option value="sobre">SOBRE</option>
                                <option value="bolsa">BOLSA</option>
                                <option value="caja">CAJA</option>
                                <option value="docena">DOCENA (12)</option>
                                <option value="maple">MAPLE (30)</option>
                                <option value="paquete">PAQUETE</option>
                                <option value="lata">LATA</option>
                                <option value="cucharilla">CUCHARILLA</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                STOCK ALMACÉN
                            </label>
                            <input type="number" step="any" min="0" name="stock_actual" x-model="form.stock_actual"
                                @focus="$event.target.select()" @click="$event.target.select()"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-amber-500 focus:outline-none">
                        </div>
                    </div>

                    <!-- RENDIMIENTO ÚTIL (%) EDITABLE EN TODOS LOS INSUMOS + MINICALCULADORA DUAL -->
                    <div class="p-3.5 rounded-xl bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/60 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-[11px] font-black uppercase text-amber-800 dark:text-amber-300">
                                RENDIMIENTO ÚTIL (%)
                            </label>
                            <button type="button" @click="showCalc = !showCalc"
                                class="px-2 py-1 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 text-amber-800 dark:text-amber-300 text-[10px] font-black uppercase flex items-center gap-1">
                                <i class="fa-solid fa-calculator"></i>
                                <span x-text="showCalc ? 'OCULTAR CALC.' : 'CALCULAR %'"></span>
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="number" step="0.01" min="1" max="100" name="rendimiento_porcentaje" x-model.number="form.rendimiento_porcentaje"
                                @focus="$event.target.select()" @click="$event.target.select()"
                                class="w-28 bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-800 rounded-lg px-3 py-1.5 text-sm font-black text-amber-700 dark:text-amber-300 text-center">
                            <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase">
                                % ÚTIL (<span x-text="(100 - (parseFloat(form.rendimiento_porcentaje) || 100)).toFixed(1)"></span>% MERMA)
                            </span>
                        </div>

                        <!-- Minicalculadora Dual (Limpio + Cáscara | Bruto -> Limpio) -->
                        <div x-show="showCalc" x-cloak class="pt-2.5 border-t border-amber-200/70 dark:border-amber-800/60 space-y-2.5">
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button" @click="calcModo = 'limpio_cascara'"
                                    :class="calcModo === 'limpio_cascara' ? 'bg-amber-500 text-slate-950 font-black' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 font-bold'"
                                    class="py-1.5 px-2 rounded-lg text-[10px] uppercase border border-amber-300/60 dark:border-amber-800">
                                    LIMPIO + CÁSCARA
                                </button>
                                <button type="button" @click="calcModo = 'bruto_limpio'"
                                    :class="calcModo === 'bruto_limpio' ? 'bg-amber-500 text-slate-950 font-black' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 font-bold'"
                                    class="py-1.5 px-2 rounded-lg text-[10px] uppercase border border-amber-300/60 dark:border-amber-800">
                                    BRUTO → LIMPIO
                                </button>
                            </div>

                            <!-- Modo 1: Limpio + Cáscara (ej. 3 kg + 600 g) -->
                            <div x-show="calcModo === 'limpio_cascara'" class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[9px] font-black uppercase text-slate-500 mb-1">PESO LIMPIO</label>
                                    <div class="flex gap-1">
                                        <input type="number" step="any" min="0" x-model.number="calcLimpio" placeholder="3"
                                            @focus="$event.target.select()" @click="$event.target.select()"
                                            class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-xs font-bold text-slate-900 dark:text-white">
                                        <select x-model="calcLimpioUnit" class="bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded px-1 text-[10px] font-black">
                                            <option value="kg">KG</option>
                                            <option value="g">G</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[9px] font-black uppercase text-slate-500 mb-1">CÁSCARA / SOBRANTE</label>
                                    <div class="flex gap-1">
                                        <input type="number" step="any" min="0" x-model.number="calcCascara" placeholder="600"
                                            @focus="$event.target.select()" @click="$event.target.select()"
                                            class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-xs font-bold text-slate-900 dark:text-white">
                                        <select x-model="calcCascaraUnit" class="bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded px-1 text-[10px] font-black">
                                            <option value="g">G</option>
                                            <option value="kg">KG</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Modo 2: Bruto -> Limpio (ej. 1.327 kg -> 645 g) -->
                            <div x-show="calcModo === 'bruto_limpio'" class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[9px] font-black uppercase text-slate-500 mb-1">PESO BRUTO</label>
                                    <div class="flex gap-1">
                                        <input type="number" step="any" min="0" x-model.number="calcBruto" placeholder="1.327"
                                            @focus="$event.target.select()" @click="$event.target.select()"
                                            class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-xs font-bold text-slate-900 dark:text-white">
                                        <select x-model="calcBrutoUnit" class="bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded px-1 text-[10px] font-black">
                                            <option value="kg">KG</option>
                                            <option value="g">G</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[9px] font-black uppercase text-slate-500 mb-1">PESO LIMPIO</label>
                                    <div class="flex gap-1">
                                        <input type="number" step="any" min="0" x-model.number="calcLimpio2" placeholder="645"
                                            @focus="$event.target.select()" @click="$event.target.select()"
                                            class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-xs font-bold text-slate-900 dark:text-white">
                                        <select x-model="calcLimpio2Unit" class="bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded px-1 text-[10px] font-black">
                                            <option value="g">G</option>
                                            <option value="kg">KG</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <span class="text-[11px] font-black text-amber-800 dark:text-amber-300 uppercase">
                                    RESULTADO: <span x-text="calcularPorcentajePreview() ? calcularPorcentajePreview() + '%' : '—'"></span>
                                </span>
                                <button type="button" @click="aplicarPorcentaje()" :disabled="!calcularPorcentajePreview()"
                                    class="px-3 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 disabled:opacity-40 text-slate-950 font-black text-[10px] uppercase">
                                    APLICAR %
                                </button>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="sync_unidades" value="1">

                    <!-- PRESENTACIONES / EQUIVALENCIAS PERSONALIZADAS (empaques y medidas de cocina) -->
                    <div class="p-3.5 rounded-xl bg-cyan-50/50 dark:bg-cyan-950/20 border border-cyan-200 dark:border-cyan-900/60 space-y-2.5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <label class="text-[11px] font-black uppercase text-cyan-800 dark:text-cyan-300">
                                PRESENTACIONES / EQUIVALENCIAS
                            </label>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="showPesoCalc = !showPesoCalc"
                                    class="px-2 py-1 rounded-lg bg-indigo-500/15 hover:bg-indigo-500/25 text-indigo-700 dark:text-indigo-300 text-[9px] font-black uppercase flex items-center gap-1">
                                    <i class="fa-solid fa-scale-balanced"></i>
                                    <span>PESAR VARIAS</span>
                                </button>
                                <button type="button" @click="addUnidad()"
                                    class="px-2 py-1 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-[9px] font-black uppercase flex items-center gap-1">
                                    <i class="fa-solid fa-plus"></i> AGREGAR
                                </button>
                            </div>
                        </div>

                        <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400">
                            Ej. Caldos (base <span class="uppercase" x-text="form.unidad_medida"></span>): <strong>cajita = 2</strong>, <strong>paquete = 48</strong> · Gelatina: <strong>sobre = 15 g</strong> · Pimienta: <strong>cucharilla = 2 g</strong>.
                        </p>

                        <!-- Minicalculadora para pesar varias cucharillas/sobres -->
                        <div x-show="showPesoCalc" x-cloak class="p-2.5 rounded-lg bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 space-y-2">
                            <div class="grid grid-cols-12 gap-1.5 items-end">
                                <div class="col-span-4">
                                    <label class="block text-[9px] font-black uppercase text-indigo-700 dark:text-indigo-300 mb-0.5">NOMBRE</label>
                                    <input type="text" x-model="pesoCalc.nombre" list="datalist-presentaciones" placeholder="cucharilla"
                                        class="w-full bg-white dark:bg-slate-900 border border-indigo-300 dark:border-indigo-700 rounded px-2 py-1 text-[11px] font-bold uppercase text-slate-900 dark:text-white">
                                </div>
                                <div class="col-span-3">
                                    <label class="block text-[9px] font-black uppercase text-indigo-700 dark:text-indigo-300 mb-0.5">CANT.</label>
                                    <input type="number" step="any" min="1" x-model.number="pesoCalc.cantidad" placeholder="10"
                                        class="w-full bg-white dark:bg-slate-900 border border-indigo-300 dark:border-indigo-700 rounded px-2 py-1 text-[11px] font-bold text-slate-900 dark:text-white">
                                </div>
                                <div class="col-span-3">
                                    <label class="block text-[9px] font-black uppercase text-indigo-700 dark:text-indigo-300 mb-0.5">PESO TOTAL</label>
                                    <input type="number" step="any" min="0.001" x-model.number="pesoCalc.pesoTotal" placeholder="25"
                                        class="w-full bg-white dark:bg-slate-900 border border-indigo-300 dark:border-indigo-700 rounded px-2 py-1 text-[11px] font-bold text-slate-900 dark:text-white">
                                </div>
                                <div class="col-span-2">
                                    <select x-model="pesoCalc.unidad" class="w-full bg-white dark:bg-slate-900 border border-indigo-300 dark:border-indigo-700 rounded px-1 py-1 text-[10px] font-black uppercase text-slate-900 dark:text-white">
                                        <option value="g">G</option>
                                        <option value="kg">KG</option>
                                        <option value="ml">ML</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="font-black text-indigo-700 dark:text-indigo-300 uppercase"
                                    x-text="pesoCalcPromedio() > 0 ? `1 ${pesoCalc.nombre || 'unidad'} = ${pesoCalcPromedio()} ${pesoCalc.unidad}` : 'Ingresa cantidad y peso total'"></span>
                                <button type="button" @click="aplicarPesoCalc()" :disabled="pesoCalcPromedio() <= 0"
                                    class="px-2.5 py-1 rounded bg-indigo-600 hover:bg-indigo-500 disabled:opacity-40 text-white font-black uppercase text-[9px]">
                                    USAR
                                </button>
                            </div>
                        </div>

                        <datalist id="datalist-presentaciones">
                            <option value="paquete">
                            <option value="caja">
                            <option value="cajita">
                            <option value="sobre">
                            <option value="bolsa">
                            <option value="cucharilla">
                            <option value="cuchara">
                            <option value="taza">
                            <option value="lata">
                            <option value="frasco">
                            <option value="botella">
                        </datalist>

                        <div x-show="form.unidades.length === 0" class="text-[10px] font-bold text-slate-400 uppercase text-center py-1">
                            Sin equivalencias extra (usa solo <span x-text="form.unidad_medida"></span>).
                        </div>

                        <div class="space-y-1.5">
                            <template x-for="(u, uIdx) in form.unidades" :key="u._uid">
                                <div class="bg-white dark:bg-slate-900 p-2 rounded-lg border border-cyan-200/80 dark:border-cyan-900/60 space-y-1.5">
                                    <div class="grid grid-cols-12 gap-1.5 items-center">
                                        <div class="col-span-5">
                                            <input type="text" list="datalist-presentaciones" :name="`unidades[${uIdx}][nombre]`" x-model="u.nombre" required placeholder="cajita / sobre"
                                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] font-black uppercase text-slate-900 dark:text-white">
                                        </div>
                                        <div class="col-span-3">
                                            <select :name="`unidades[${uIdx}][tipo]`" x-model="u.tipo"
                                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-1 py-1 text-[10px] font-bold uppercase text-slate-700 dark:text-slate-300">
                                                <option value="empaque">EMPAQUE</option>
                                                <option value="cocina">COCINA</option>
                                            </select>
                                        </div>
                                        <div class="col-span-3">
                                            <select :name="`unidades[${uIdx}][equiv_unidad]`" x-model="u.equiv_unidad"
                                                class="w-full bg-cyan-50 dark:bg-cyan-950/60 border border-cyan-300 dark:border-cyan-800 rounded px-1 py-1 text-[10px] font-black uppercase text-cyan-800 dark:text-cyan-300">
                                                <template x-for="opt in equivUnitOptions()" :key="opt">
                                                    <option :value="opt" x-text="opt.toUpperCase()"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="col-span-1 text-right">
                                            <button type="button" @click="removeUnidad(uIdx)" class="text-slate-400 hover:text-rose-500 text-xs">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-500">
                                        <span>1 <span class="uppercase text-slate-800 dark:text-slate-200" x-text="u.nombre || '...'"></span> =</span>
                                        <input type="number" step="any" min="0.000001" :name="`unidades[${uIdx}][equiv_valor]`" x-model="u.equiv_valor" required placeholder="Ej. 2 o 15"
                                            class="w-24 bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-0.5 text-[11px] font-black text-cyan-700 dark:text-cyan-300">
                                        <span class="uppercase font-black text-cyan-700 dark:text-cyan-300" x-text="u.equiv_unidad"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                            CANCELAR
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-save"></i>
                            <span x-text="editingId ? 'GUARDAR CAMBIOS' : 'CREAR INSUMO'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 2: 🫛 PELAR LOTE (BRUTO → LIMPIO PARA REFRI, EJ. ARVEJA) -->
        <!-- ============================================================== -->
        <div x-show="pelarOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="pelarOpen = false"
                class="w-full max-w-lg max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-emerald-400 uppercase flex items-center gap-2">
                        <i class="fa-solid fa-seedling text-emerald-500"></i> PELAR / LIMPIAR LOTE
                    </h2>
                    <button type="button" @click="pelarOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <form action="{{ route('insumos.pelar') }}" method="POST" class="p-5 overflow-y-auto space-y-4">
                    @csrf

                    <!-- 1. Insumo en Bruto -->
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                        <label class="block text-[10px] font-black uppercase text-slate-600 dark:text-slate-300">
                            1. INSUMO EN BRUTO QUE PELASTE <span class="text-amber-500">*</span>
                        </label>
                        <select name="insumo_bruto_id" x-model="pelar.brutoId" @change="onPelarBrutoChange()" required
                            class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase">
                            <option value="">SELECCIONAR...</option>
                            <template x-for="i in insumosList" :key="i.id">
                                <option :value="String(i.id)" x-text="`${i.nombre.toUpperCase()} (STOCK: ${i.stock_actual.toFixed(2)} ${i.unidad_medida.toUpperCase()})`"></option>
                            </template>
                        </select>
                        <div class="grid grid-cols-12 gap-2">
                            <div class="col-span-8">
                                <input type="number" step="any" min="0.0001" name="cantidad_bruta" x-model.number="pelar.cantBruta" required placeholder="EJ. 1.327"
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs font-black text-slate-900 dark:text-white">
                            </div>
                            <div class="col-span-4">
                                <select name="unidad_bruta" x-model="pelar.unidadBruta"
                                    class="w-full bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 rounded-lg px-2 py-1.5 text-xs font-black text-amber-700 dark:text-amber-300 uppercase">
                                    <template x-for="opt in pelarBrutoUnitOptions()" :key="opt">
                                        <option :value="opt" x-text="opt.toUpperCase()"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Insumo Limpio Destino -->
                    <div class="p-3 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/50 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-[10px] font-black uppercase text-emerald-700 dark:text-emerald-400">
                                2. INSUMO LIMPIO (PARA REFRI) <span class="text-amber-500">*</span>
                            </label>
                            <div class="flex gap-1">
                                <button type="button" @click="pelar.destinoModo = 'existente'"
                                    :class="pelar.destinoModo === 'existente' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300'"
                                    class="px-2 py-0.5 rounded text-[9px] font-black uppercase border border-emerald-300 dark:border-emerald-800">EXISTENTE</button>
                                <button type="button" @click="pelar.destinoModo = 'nuevo'"
                                    :class="pelar.destinoModo === 'nuevo' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300'"
                                    class="px-2 py-0.5 rounded text-[9px] font-black uppercase border border-emerald-300 dark:border-emerald-800">+ CREAR NUEVO</button>
                            </div>
                        </div>
                        <input type="hidden" name="destino_modo" :value="pelar.destinoModo">

                        <template x-if="pelar.destinoModo === 'existente'">
                            <select name="insumo_destino_id" x-model="pelar.destinoId" required
                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase">
                                <option value="">SELECCIONAR INSUMO LIMPIO...</option>
                                <template x-for="i in insumosList.filter(x => String(x.id) !== String(pelar.brutoId))" :key="i.id">
                                    <option :value="String(i.id)" x-text="`${i.nombre.toUpperCase()} (${i.unidad_medida.toUpperCase()})`"></option>
                                </template>
                            </select>
                        </template>

                        <template x-if="pelar.destinoModo === 'nuevo'">
                            <input type="text" name="nuevo_destino_nombre" x-model="pelar.nuevoDestinoNombre" required placeholder="EJ. ARVEJA PELADA"
                                class="w-full bg-white dark:bg-slate-900 border border-emerald-300 dark:border-emerald-800 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase">
                        </template>

                        <div class="grid grid-cols-12 gap-2">
                            <div class="col-span-8">
                                <input type="number" step="any" min="0.0001" name="cantidad_limpia" x-model.number="pelar.cantLimpia" required placeholder="EJ. 645"
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs font-black text-emerald-700 dark:text-emerald-400">
                            </div>
                            <div class="col-span-4">
                                <select name="unidad_limpia" x-model="pelar.unidadLimpia"
                                    class="w-full bg-emerald-100/70 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 rounded-lg px-2 py-1.5 text-xs font-black text-emerald-800 dark:text-emerald-300 uppercase">
                                    <option value="g">G</option>
                                    <option value="kg">KG</option>
                                    <option value="ml">ML</option>
                                    <option value="litro">LITRO</option>
                                    <option value="unidad">UNID.</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Preview de Rendimiento y Costo Real Automático -->
                    <div x-show="pelarPreview().rendimiento > 0" x-cloak
                        class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs">
                        <div>
                            <span class="text-[9px] font-black text-slate-400 uppercase block">RENDIMIENTO REAL</span>
                            <span class="font-black text-emerald-600 dark:text-emerald-400" x-text="`${pelarPreview().rendimiento.toFixed(1)}% ÚTIL`"></span>
                        </div>
                        <div class="text-right">
                            <span class="text-[9px] font-black text-slate-400 uppercase block">NUEVO COSTO LIMPIO</span>
                            <span class="font-black text-amber-600 dark:text-amber-400"
                                x-text="pelarPreview().costoLimpio > 0 ? `BS. ${pelarPreview().costoLimpio.toFixed(2)} / ${pelarPreview().unidad}` : 'SIN COSTO BASE'"></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="pelarOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                            CANCELAR
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs uppercase shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-check"></i> REGISTRAR PELADO
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 3: SALIDA DE INSUMO (🏠 CONSUMO CASA vs 🗑️ DAÑADO)       -->
        <!-- ============================================================== -->
        <div x-show="salidaOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="salidaOpen = false"
                class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                        <i class="fa-solid fa-arrow-right-from-bracket text-indigo-500"></i>
                        <span>SALIDA: <span x-text="salida.insumoNombre" class="text-amber-500"></span></span>
                    </h2>
                    <button type="button" @click="salidaOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <form action="{{ route('insumos.salida') }}" method="POST" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="insumo_id" :value="salida.insumoId">
                    <input type="hidden" name="tipo" :value="salida.tipo">

                    <!-- Selector Visual Claro: CASA vs DAÑADO -->
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-2">¿POR QUÉ SALE ESTE INSUMO?</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <button type="button" @click="salida.tipo = 'consumo_casa'"
                                :class="salida.tipo === 'consumo_casa'
                                    ? 'bg-indigo-600 text-white border-indigo-600 shadow-md ring-2 ring-indigo-500/30'
                                    : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                                class="p-3 rounded-xl border-2 text-left transition-all">
                                <span class="text-base block">🏠</span>
                                <span class="text-xs font-black uppercase block mt-1">CONSUMO EN CASA</span>
                                <span class="text-[9px] font-bold opacity-80 block uppercase">Almuerzo / retiro propio</span>
                            </button>

                            <button type="button" @click="salida.tipo = 'danado'"
                                :class="salida.tipo === 'danado'
                                    ? 'bg-rose-600 text-white border-rose-600 shadow-md ring-2 ring-rose-500/30'
                                    : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                                class="p-3 rounded-xl border-2 text-left transition-all">
                                <span class="text-base block">🗑️</span>
                                <span class="text-xs font-black uppercase block mt-1">DAÑADO / PODRIDO</span>
                                <span class="text-[9px] font-bold opacity-80 block uppercase">Merma real / desperdicio</span>
                            </button>
                        </div>
                    </div>

                    <!-- Cantidad + Unidad -->
                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-7">
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">CANTIDAD *</label>
                            <input type="number" step="any" min="0.0001" name="cantidad" x-model.number="salida.cantidad" required
                                @focus="$event.target.select()" @click="$event.target.select()"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm font-black text-slate-900 dark:text-white">
                        </div>
                        <div class="col-span-5">
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">UNIDAD</label>
                            <select name="unidad_ingresada" x-model="salida.unidadIngresada"
                                class="w-full bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 rounded-lg px-2 py-2 text-xs font-black text-amber-700 dark:text-amber-300 uppercase">
                                <template x-for="opt in salidaUnitOptions()" :key="opt">
                                    <option :value="opt" x-text="opt.toUpperCase()"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">NOTA (OPCIONAL)</label>
                        <input type="text" name="observacion" x-model="salida.observacion"
                            :placeholder="salida.tipo === 'consumo_casa' ? 'EJ. ALMUERZO EN CASA' : 'EJ. PAPAS PODRIDAS DEL QUINTAL'"
                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase">
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs">
                        <span class="text-[10px] font-black text-slate-500 uppercase">VALOR ESTIMADO:</span>
                        <span class="font-black" :class="salida.tipo === 'danado' ? 'text-rose-600 dark:text-rose-400' : 'text-indigo-600 dark:text-indigo-400'"
                            x-text="`BS. ${calcularCostoSalida().toFixed(2)}`"></span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="salidaOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                            CANCELAR
                        </button>
                        <button type="submit"
                            :class="salida.tipo === 'danado' ? 'bg-rose-600 hover:bg-rose-500 text-white' : 'bg-indigo-600 hover:bg-indigo-500 text-white'"
                            class="px-5 py-2 rounded-xl font-black text-xs uppercase shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-check"></i> CONFIRMAR SALIDA
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function insumosCrud(config) {
            const toKg = (val, unit) => {
                const n = parseFloat(val) || 0;
                return unit === 'g' || unit === 'ml' ? (n / 1000) : n;
            };

            return {
                storeUrl: config.storeUrl,
                updateBaseUrl: config.updateBaseUrl,
                insumosList: config.insumos || [],
                search: '',
                showMovimientos: false,
                filtroMov: 'todos',

                // Modal 1: Crear / Editar + Minicalculadora Dual
                modalOpen: false,
                editingId: null,
                showCalc: false,
                calcModo: 'limpio_cascara',
                calcLimpio: '',
                calcLimpioUnit: 'kg',
                calcCascara: '',
                calcCascaraUnit: 'g',
                calcBruto: '',
                calcBrutoUnit: 'kg',
                calcLimpio2: '',
                calcLimpio2Unit: 'g',
                form: {
                    nombre: '',
                    unidad_medida: 'kg',
                    stock_actual: 0,
                    rendimiento_porcentaje: 100,
                    unidades: [],
                },
                showPesoCalc: false,
                pesoCalc: { nombre: 'cucharilla', cantidad: 10, pesoTotal: '', unidad: 'g' },
                _uSeq: 1,

                // Modal 2: Pelar Lote
                pelarOpen: false,
                pelar: {
                    brutoId: '',
                    cantBruta: '',
                    unidadBruta: 'kg',
                    destinoModo: 'existente',
                    destinoId: '',
                    nuevoDestinoNombre: '',
                    cantLimpia: '',
                    unidadLimpia: 'g',
                },

                // Modal 3: Salida (Casa vs Dañado)
                salidaOpen: false,
                salida: {
                    insumoId: '',
                    insumoNombre: '',
                    baseUnidad: 'kg',
                    unidadIngresada: 'g',
                    unidades: [],
                    ultimoPrecio: 0,
                    tipo: 'consumo_casa',
                    cantidad: '',
                    observacion: '',
                },

                openCreate() {
                    this.editingId = null;
                    this.showCalc = false;
                    this.showPesoCalc = false;
                    this.form = { nombre: '', unidad_medida: 'kg', stock_actual: 0, rendimiento_porcentaje: 100, unidades: [] };
                    this.modalOpen = true;
                },
                openEdit(ins) {
                    this.editingId = ins.id;
                    this.showCalc = false;
                    this.showPesoCalc = false;
                    const uRaw = (ins.unidad_medida || 'kg').toLowerCase().trim();
                    const uNorm = ['kilo', 'kilos', 'kilogramo', 'kilogramos'].includes(uRaw) ? 'kg'
                        : (['gramo', 'gramos', 'gr'].includes(uRaw) ? 'g'
                        : (['litros', 'lt', 'l'].includes(uRaw) ? 'litro' : uRaw));
                    const pesoKg = { kg: 1, g: 0.001, libra: 0.5, cuartilla: 2.875, arroba: 11.5, quintal: 46 };
                    const unidadesFmt = (ins.unidades || []).map(u => {
                        const fb = parseFloat(u.factor_base) || 0;
                        let eqVal = fb;
                        let eqUnit = uNorm;
                        if (pesoKg[uNorm]) {
                            const kgVal = fb * pesoKg[uNorm];
                            if (kgVal > 0 && kgVal < 1) {
                                eqUnit = 'g';
                                eqVal = Math.round(kgVal * 1000 * 1000) / 1000;
                            } else {
                                eqUnit = 'kg';
                                eqVal = Math.round(kgVal * 10000) / 10000;
                            }
                        } else if (uNorm === 'litro' && fb > 0 && fb < 1) {
                            eqUnit = 'ml';
                            eqVal = Math.round(fb * 1000 * 100) / 100;
                        }
                        return {
                            _uid: 'u_' + (this._uSeq++),
                            nombre: u.nombre || '',
                            tipo: u.tipo || 'empaque',
                            equiv_valor: eqVal,
                            equiv_unidad: eqUnit,
                        };
                    });
                    this.form = {
                        nombre: ins.nombre,
                        unidad_medida: uNorm,
                        stock_actual: ins.stock_actual || 0,
                        rendimiento_porcentaje: ins.rendimiento_porcentaje || 100,
                        unidades: unidadesFmt,
                    };
                    this.modalOpen = true;
                },
                equivUnitOptions() {
                    const u = (this.form.unidad_medida || '').toLowerCase();
                    if (['kg', 'g', 'libra', 'cuartilla', 'arroba', 'quintal'].includes(u)) {
                        return Array.from(new Set(['g', 'kg', u]));
                    }
                    if (['litro', 'ml'].includes(u)) {
                        return ['ml', 'litro'];
                    }
                    if (['unidad', 'docena', 'maple'].includes(u)) {
                        return Array.from(new Set(['unidad', 'docena', 'maple', u]));
                    }
                    return [u || 'unidad'];
                },
                addUnidad(preset = null) {
                    const opts = this.equivUnitOptions();
                    const defaultEq = opts.includes('g') ? 'g' : (opts.includes('ml') ? 'ml' : opts[0]);
                    this.form.unidades.push({
                        _uid: 'u_' + (this._uSeq++),
                        nombre: preset ? preset.nombre : '',
                        tipo: preset ? preset.tipo : 'empaque',
                        equiv_valor: preset ? preset.equiv_valor : '',
                        equiv_unidad: preset ? preset.equiv_unidad : defaultEq,
                    });
                },
                removeUnidad(idx) {
                    this.form.unidades.splice(idx, 1);
                },
                pesoCalcPromedio() {
                    const c = parseFloat(this.pesoCalc.cantidad) || 0;
                    const p = parseFloat(this.pesoCalc.pesoTotal) || 0;
                    if (c <= 0 || p <= 0) return 0;
                    return Math.round((p / c) * 1000) / 1000;
                },
                aplicarPesoCalc() {
                    const prom = this.pesoCalcPromedio();
                    if (prom <= 0) return;
                    const nom = (this.pesoCalc.nombre || 'cucharilla').trim().toLowerCase();
                    const existing = this.form.unidades.find(x => (x.nombre || '').toLowerCase() === nom);
                    if (existing) {
                        existing.equiv_valor = prom;
                        existing.equiv_unidad = this.pesoCalc.unidad;
                        existing.tipo = 'cocina';
                    } else {
                        this.addUnidad({ nombre: nom, tipo: 'cocina', equiv_valor: prom, equiv_unidad: this.pesoCalc.unidad });
                    }
                    this.showPesoCalc = false;
                },
                calcularPorcentajePreview() {
                    if (this.calcModo === 'limpio_cascara') {
                        const limpio = toKg(this.calcLimpio, this.calcLimpioUnit);
                        const cascara = toKg(this.calcCascara, this.calcCascaraUnit);
                        const total = limpio + cascara;
                        if (limpio <= 0 || total <= 0) return null;
                        return Math.min(100, Math.max(1, Math.round((limpio / total) * 10000) / 100));
                    } else {
                        const bruto = toKg(this.calcBruto, this.calcBrutoUnit);
                        const limpio = toKg(this.calcLimpio2, this.calcLimpio2Unit);
                        if (bruto <= 0 || limpio <= 0 || limpio > bruto) return null;
                        return Math.min(100, Math.max(1, Math.round((limpio / bruto) * 10000) / 100));
                    }
                },
                aplicarPorcentaje() {
                    const pct = this.calcularPorcentajePreview();
                    if (pct) {
                        this.form.rendimiento_porcentaje = pct;
                        this.showCalc = false;
                    }
                },

                openPelar() {
                    this.pelar = {
                        brutoId: '',
                        cantBruta: '',
                        unidadBruta: 'kg',
                        destinoModo: 'existente',
                        destinoId: '',
                        nuevoDestinoNombre: '',
                        cantLimpia: '',
                        unidadLimpia: 'g',
                    };
                    this.pelarOpen = true;
                },
                pelarBrutoUnitOptions() {
                    const b = this.insumosList.find(i => String(i.id) === String(this.pelar.brutoId));
                    const opts = [];
                    const add = (u) => { if (u && !opts.includes(u)) opts.push(u); };
                    const u = b ? (b.unidad_medida || 'kg').toLowerCase() : 'kg';
                    if (['kg', 'g', 'libra', 'cuartilla', 'arroba', 'quintal'].includes(u)) {
                        add(u); add('kg'); add('g'); add('libra'); add('cuartilla'); add('arroba'); add('quintal');
                    } else if (['litro', 'ml'].includes(u)) {
                        add(u); add('litro'); add('ml');
                    } else {
                        add(u);
                    }
                    (b?.unidades || []).forEach(cu => add((cu.nombre || '').toLowerCase()));
                    return opts;
                },
                onPelarBrutoChange() {
                    const b = this.insumosList.find(i => String(i.id) === String(this.pelar.brutoId));
                    if (b) {
                        const u = (b.unidad_medida || 'kg').toLowerCase();
                        this.pelar.unidadBruta = u;
                        this.pelar.unidadLimpia = ['kg', 'libra', 'cuartilla', 'arroba', 'quintal'].includes(u) ? 'g' : (u === 'litro' ? 'ml' : u);
                        if (!this.pelar.nuevoDestinoNombre) {
                            this.pelar.nuevoDestinoNombre = `${b.nombre.toUpperCase()} PELADA`;
                        }
                    }
                },
                pelarPreview() {
                    const b = this.insumosList.find(i => String(i.id) === String(this.pelar.brutoId));
                    const cB = toKg(this.pelar.cantBruta, this.pelar.unidadBruta);
                    const cL = toKg(this.pelar.cantLimpia, this.pelar.unidadLimpia);
                    if (!b || cB <= 0 || cL <= 0) return { rendimiento: 0, costoLimpio: 0, unidad: 'KG' };
                    const pesoKg = { kg: 1, g: 0.001, libra: 0.5, cuartilla: 2.875, arroba: 11.5, quintal: 46 };
                    const baseU = (b.unidad_medida || 'kg').toLowerCase();
                    let cantBrutaBase = parseFloat(this.pelar.cantBruta) || 0;
                    const found = (b.unidades || []).find(cu => (cu.nombre || '').toLowerCase() === (this.pelar.unidadBruta || '').toLowerCase());
                    if (found && found.factor_base > 0) {
                        cantBrutaBase = cantBrutaBase * found.factor_base;
                    } else if (pesoKg[baseU] && pesoKg[this.pelar.unidadBruta]) {
                        cantBrutaBase = cantBrutaBase * (pesoKg[this.pelar.unidadBruta] / pesoKg[baseU]);
                    }
                    let cantLimpiaBase = parseFloat(this.pelar.cantLimpia) || 0;
                    if (pesoKg[baseU] && pesoKg[this.pelar.unidadLimpia]) {
                        cantLimpiaBase = cantLimpiaBase * (pesoKg[this.pelar.unidadLimpia] / pesoKg[baseU]);
                    }
                    if (cantBrutaBase <= 0 || cantLimpiaBase <= 0) return { rendimiento: 0, costoLimpio: 0, unidad: baseU.toUpperCase() };
                    const rend = Math.min(100, (cantLimpiaBase / cantBrutaBase) * 100);
                    const costoTotal = cantBrutaBase * (parseFloat(b.ultimo_precio) || 0);
                    const costoLimpio = costoTotal > 0 ? (costoTotal / cantLimpiaBase) : 0;
                    return { rendimiento: rend, costoLimpio: costoLimpio, unidad: baseU.toUpperCase() };
                },

                openSalida(insumoId) {
                    const ins = this.insumosList.find(i => String(i.id) === String(insumoId));
                    if (!ins) return;
                    const u = (ins.unidad_medida || 'unidad').toLowerCase();
                    this.salida = {
                        insumoId: ins.id,
                        insumoNombre: ins.nombre.toUpperCase(),
                        baseUnidad: u,
                        unidadIngresada: ['kg', 'libra', 'cuartilla', 'arroba', 'quintal'].includes(u) ? 'g' : ((u === 'litro' || u === 'l') ? 'ml' : u),
                        unidades: ins.unidades || [],
                        ultimoPrecio: parseFloat(ins.ultimo_precio) || 0,
                        tipo: 'consumo_casa',
                        cantidad: '',
                        observacion: '',
                    };
                    this.salidaOpen = true;
                },
                salidaUnitOptions() {
                    const u = (this.salida.baseUnidad || 'unidad').toLowerCase();
                    const opts = [];
                    const add = (x) => { if (x && !opts.includes(x)) opts.push(x); };
                    if (['kg', 'g', 'libra', 'cuartilla', 'arroba', 'quintal'].includes(u)) {
                        add('g'); add('kg'); add(u);
                    } else if (['litro', 'l', 'ml'].includes(u)) {
                        add('ml'); add('litro');
                    } else if (['unidad', 'docena', 'maple'].includes(u)) {
                        add('unidad'); add('docena'); add('maple'); add(u);
                    } else {
                        add(u);
                    }
                    (this.salida.unidades || []).forEach(cu => add((cu.nombre || '').toLowerCase()));
                    return opts;
                },
                calcularCostoSalida() {
                    const cant = parseFloat(this.salida.cantidad) || 0;
                    if (cant <= 0 || this.salida.ultimoPrecio <= 0) return 0;
                    const base = (this.salida.baseUnidad || '').toLowerCase();
                    const ing = (this.salida.unidadIngresada || '').toLowerCase();
                    let cantBase = cant;
                    const custom = (this.salida.unidades || []).find(cu => (cu.nombre || '').toLowerCase() === ing);
                    const pesoKg = { kg: 1, g: 0.001, libra: 0.5, cuartilla: 2.875, arroba: 11.5, quintal: 46 };
                    const volLt = { litro: 1, l: 1, ml: 0.001 };
                    const contU = { unidad: 1, docena: 12, maple: 30 };
                    if (ing !== base && custom && custom.factor_base > 0) cantBase = cant * custom.factor_base;
                    else if (pesoKg[base] && pesoKg[ing]) cantBase = cant * (pesoKg[ing] / pesoKg[base]);
                    else if (volLt[base] && volLt[ing]) cantBase = cant * (volLt[ing] / volLt[base]);
                    else if (contU[base] && contU[ing]) cantBase = cant * (contU[ing] / contU[base]);
                    return cantBase * this.salida.ultimoPrecio;
                },

                closeAllModals() {
                    this.modalOpen = false;
                    this.pelarOpen = false;
                    this.salidaOpen = false;
                }
            };
        }
    </script>
@endsection
