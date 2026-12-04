@extends('layouts.app')

@section('title', 'PRODUCTOS & RECETAS — SALTEÑAS')

@section('content')
    <div class="space-y-6" x-data="productosManager({
        activeTab: '{{ $tab }}',
        insumos: {{ json_encode($insumosJson) }},
        preparaciones: {{ json_encode($preparacionesJson) }},
        variantes: {{ json_encode($variantesJson) }}
    })" @variante-editing-changed.window="editingVarianteId = $event.detail">

        <!-- Header Page & Título (Simplificado) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-amber-500"></i> PRODUCTOS & RECETAS
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-bold uppercase mt-0.5">
                    CATÁLOGO DE INSUMOS, MASAS, JIGOTES Y SALTEÑAS CON COSTEO EN TIEMPO REAL
                </p>
            </div>
        </div>

        <!-- KPI Cards: Métricas de Costeo & Rentabilidad -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 rounded-xl shadow-sm">
                <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest block mb-1">
                    🪙 COSTO PROM. / SALTEÑA
                </span>
                <span class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    BS. {{ number_format($costoPromedio, 2) }}
                </span>
                <span class="text-[10px] font-bold text-slate-400 block mt-1 uppercase">
                    BASADO EN ÚLTIMAS COMPRAS
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 rounded-xl shadow-sm">
                <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest block mb-1">
                    📈 MARGEN BRUTO PROM.
                </span>
                <span class="text-xl sm:text-2xl font-black {{ $margenPromedio >= 50 ? 'text-emerald-600 dark:text-emerald-400' : ($margenPromedio >= 30 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }} tracking-tight">
                    {{ number_format($margenPromedio, 1) }}%
                </span>
                <span class="text-[10px] font-bold text-slate-400 block mt-1 uppercase">
                    GANANCIA SOBRE P. VENTA
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 rounded-xl shadow-sm">
                <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest block mb-1">
                    🏆 MÁS RENTABLE
                </span>
                <span class="text-sm sm:text-base font-black text-indigo-600 dark:text-indigo-400 tracking-tight truncate block">
                    {{ $varianteMasRentable ? strtoupper($varianteMasRentable->nombre) : 'SIN RECETA' }}
                </span>
                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 block mt-1 uppercase">
                    {{ $varianteMasRentable ? $varianteMasRentable->margenPorcentaje() . '% DE MARGEN' : 'DEFINIR RECETAS' }}
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 rounded-xl shadow-sm">
                <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest block mb-1">
                    🛒 INSUMOS COTIZADOS
                </span>
                <span class="text-xl sm:text-2xl font-black text-amber-600 dark:text-amber-400 tracking-tight">
                    {{ $insumosConPrecio }} / {{ $insumos->count() }}
                </span>
                <span class="text-[10px] font-bold text-slate-400 block mt-1 uppercase">
                    CON PRECIO DE COMPRA
                </span>
            </div>
        </div>

        <!-- Navegación por Pestañas (Nombres Cortos y Optimizados para Celular) -->
        <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-3 overflow-x-auto">
            <button type="button" @click="activeTab = 'insumos'; history.replaceState(null, '', '?tab=insumos')"
                :class="activeTab === 'insumos' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-4 py-2 rounded-lg text-xs uppercase tracking-wider transition-all flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span>INSUMOS</span>
            </button>

            <button type="button" @click="activeTab = 'preparaciones'; history.replaceState(null, '', '?tab=preparaciones')"
                :class="activeTab === 'preparaciones' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-4 py-2 rounded-lg text-xs uppercase tracking-wider transition-all flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-bowl-rice"></i>
                <span>MASA O JIGOTE</span>
            </button>

            <button type="button" @click="activeTab = 'variantes'; history.replaceState(null, '', '?tab=variantes')"
                :class="activeTab === 'variantes' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-4 py-2 rounded-lg text-xs uppercase tracking-wider transition-all flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-cookie"></i>
                <span>SALTEÑAS</span>
            </button>

            <button type="button" @click="activeTab = 'costeo'; history.replaceState(null, '', '?tab=costeo')"
                :class="activeTab === 'costeo' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-4 py-2 rounded-lg text-xs uppercase tracking-wider transition-all flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-chart-line"></i>
                <span>RENTABILIDAD</span>
            </button>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 1: INSUMOS / MATERIA PRIMA         -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'insumos'" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Formulario Insumos (Col 5) -->
                <div class="lg:col-span-5">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 space-y-4 shadow-sm">
                        <h2 class="text-xs font-black text-slate-900 dark:text-amber-400 uppercase tracking-wider flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                            <i class="fa-solid fa-plus-circle text-amber-500"></i> NUEVO INSUMO / MATERIA PRIMA
                        </h2>

                        <form action="{{ route('insumos.store') }}" method="POST" class="space-y-4">
                            <input type="hidden" name="tab" value="insumos">
                            @csrf
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                    NOMBRE DEL INSUMO <span class="text-amber-500">*</span>
                                </label>
                                <input type="text" name="nombre" required placeholder="EJ. HARINA DE TRIGO, QUESO, POLLO"
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-amber-500 focus:outline-none uppercase">
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                    UNIDAD DE MEDIDA BASE <span class="text-amber-500">*</span>
                                </label>
                                <select name="unidad_medida" required
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 focus:border-amber-500 focus:outline-none uppercase">
                                    <option value="">SELECCIONAR UNIDAD...</option>
                                    <optgroup label="⚖️ PESO">
                                        <option value="kg">KG — KILOGRAMO</option>
                                        <option value="g">G — GRAMO</option>
                                        <option value="quintal">QUINTAL (46 KG)</option>
                                        <option value="libra">LIBRA (500 G)</option>
                                    </optgroup>
                                    <optgroup label="🧪 VOLUMEN">
                                        <option value="litro">LITRO</option>
                                        <option value="ml">ML — MILILITRO</option>
                                    </optgroup>
                                    <optgroup label="📦 CANTIDAD">
                                        <option value="unidad">UNIDAD</option>
                                        <option value="docena">DOCENA (12 UDS.)</option>
                                        <option value="paquete">PAQUETE</option>
                                        <option value="lata">LATA</option>
                                        <option value="bolsa">BOLSA</option>
                                    </optgroup>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                    STOCK INICIAL EN ALMACÉN (OPCIONAL)
                                </label>
                                <input type="number" step="any" min="0" name="stock_actual" placeholder="0.00"
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-amber-500 focus:outline-none uppercase">
                            </div>

                            <button type="submit"
                                class="w-full py-2.5 px-4 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-2">
                                <i class="fa-solid fa-save"></i> GUARDAR INSUMO
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Lista Insumos: Disponibles primero, agotados debajo (Col 7) -->
                <div class="lg:col-span-7" x-data="{ editingInsumoId: null }">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                        <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <h2 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-boxes-stacked text-amber-500"></i> CATÁLOGO DE INSUMOS
                            </h2>
                            <span class="text-[10px] font-bold text-slate-400 uppercase">{{ $insumos->count() }} REGISTRADOS</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase text-slate-500 dark:text-slate-400">
                                        <th class="py-2.5 px-4">INSUMO</th>
                                        <th class="py-2.5 px-3 text-center">UNIDAD</th>
                                        <th class="py-2.5 px-3 text-right">ÚLTIMO PRECIO</th>
                                        <th class="py-2.5 px-3 text-right">STOCK ALMACÉN</th>
                                        <th class="py-2.5 px-4 text-center">ACCIONES</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($insumos as $ins)
                                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 {{ (float)$ins->stock_actual <= 0 ? 'opacity-75 bg-slate-50/40 dark:bg-slate-950/40' : '' }}">
                                            <td class="py-3 px-4 font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                                                @if((float)$ins->stock_actual > 0)
                                                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Disponible en Almacén"></span>
                                                @else
                                                    <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0" title="Agotado / Sin Stock"></span>
                                                @endif
                                                <span>{{ $ins->nombre }}</span>
                                            </td>
                                            <td class="py-3 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-black text-slate-600 dark:text-slate-400 uppercase">
                                                    {{ $ins->unidad_medida }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-right font-black">
                                                @if($ins->ultimo_precio > 0)
                                                    <span class="text-amber-600 dark:text-amber-400">
                                                        Bs. {{ number_format($ins->ultimo_precio, 2) }}
                                                    </span>
                                                @else
                                                    <span class="text-[10px] text-slate-400 italic">SIN COMPRA</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 text-right font-bold">
                                                @if((float)$ins->stock_actual > 0)
                                                    <span class="text-emerald-600 dark:text-emerald-400 font-black">
                                                        {{ number_format((float)$ins->stock_actual, 3) }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-400 font-bold text-[10px] uppercase">
                                                        0.000 (AGOTADO)
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <button type="button" @click="editingInsumoId = (editingInsumoId === {{ $ins->id }} ? null : {{ $ins->id }})"
                                                        class="p-1.5 rounded hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 hover:text-amber-500 transition-all text-xs">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>
                                                    <form action="{{ route('insumos.destroy', $ins->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Seguro que deseas eliminar este insumo?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="p-1.5 rounded hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 transition-all text-xs">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Fila de Edición de Insumo -->
                                        <tr x-show="editingInsumoId === {{ $ins->id }}" class="bg-amber-50/40 dark:bg-amber-950/20" x-cloak>
                                            <td colspan="5" class="p-4">
                                                <form action="{{ route('insumos.update', $ins->id) }}" method="POST" class="space-y-3">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="tab" value="insumos">
                                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">NOMBRE INSUMO</label>
                                                            <input type="text" name="nombre" value="{{ $ins->nombre }}" required
                                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-amber-500 focus:outline-none">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">UNIDAD MEDIDA</label>
                                                            <select name="unidad_medida" required
                                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-1.5 text-xs font-bold text-amber-600 dark:text-amber-400 uppercase focus:border-amber-500 focus:outline-none">
                                                                <option value="kg" {{ strtolower($ins->unidad_medida) === 'kg' ? 'selected' : '' }}>KG — KILOGRAMO</option>
                                                                <option value="g" {{ strtolower($ins->unidad_medida) === 'g' ? 'selected' : '' }}>G — GRAMO</option>
                                                                <option value="quintal" {{ strtolower($ins->unidad_medida) === 'quintal' ? 'selected' : '' }}>QUINTAL (46 KG)</option>
                                                                <option value="libra" {{ strtolower($ins->unidad_medida) === 'libra' ? 'selected' : '' }}>LIBRA (500 G)</option>
                                                                <option value="litro" {{ strtolower($ins->unidad_medida) === 'litro' ? 'selected' : '' }}>LITRO</option>
                                                                <option value="ml" {{ strtolower($ins->unidad_medida) === 'ml' ? 'selected' : '' }}>ML — MILILITRO</option>
                                                                <option value="unidad" {{ strtolower($ins->unidad_medida) === 'unidad' ? 'selected' : '' }}>UNIDAD</option>
                                                                <option value="docena" {{ strtolower($ins->unidad_medida) === 'docena' ? 'selected' : '' }}>DOCENA</option>
                                                                <option value="paquete" {{ strtolower($ins->unidad_medida) === 'paquete' ? 'selected' : '' }}>PAQUETE</option>
                                                                <option value="lata" {{ strtolower($ins->unidad_medida) === 'lata' ? 'selected' : '' }}>LATA</option>
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">STOCK ALMACÉN</label>
                                                            <input type="number" step="any" min="0" name="stock_actual" value="{{ (float)$ins->stock_actual }}" required
                                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-amber-500 focus:outline-none">
                                                        </div>
                                                    </div>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="button" @click="editingInsumoId = null"
                                                            class="px-3 py-1.5 rounded-lg bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold uppercase">
                                                            CANCELAR
                                                        </button>
                                                        <button type="submit"
                                                            class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase shadow-sm flex items-center gap-1.5">
                                                            <i class="fa-solid fa-save"></i> GUARDAR CAMBIOS
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-8 text-center text-slate-400 font-bold uppercase">
                                                NO HAY INSUMOS REGISTRADOS AÚN.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 2: MASA O JIGOTE                   -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'preparaciones'" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Formulario Preparaciones / Masa o Jigote (Col 5) -->
                <div class="lg:col-span-5">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 space-y-4 shadow-sm">
                        <h2 class="text-xs font-black text-slate-900 dark:text-rose-400 uppercase tracking-wider flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                            <i class="fa-solid fa-bowl-rice text-rose-500"></i> NUEVA RECETA (MASA O JIGOTE)
                        </h2>

                        @if($insumos->isEmpty())
                            <div class="p-4 rounded-xl bg-amber-50 dark:bg-rose-500/10 border border-amber-200 dark:border-rose-500/30 text-amber-800 dark:text-rose-400 text-xs font-bold space-y-2 uppercase">
                                <p>PRIMERO REGISTRA INSUMOS (EJ. HARINA, MANTECA, AGUA, CARNES) EN LA PESTAÑA DE INSUMOS.</p>
                                <button type="button" @click="activeTab = 'insumos'"
                                    class="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 font-black text-xs uppercase shadow">+ IR A INSUMOS</button>
                            </div>
                        @else
                            <form action="{{ route('preparaciones.store') }}" method="POST" class="space-y-4" x-data="preparacionForm()">
                                <input type="hidden" name="tab" value="preparaciones">
                                @csrf

                                <!-- Selector de Tipo (Masa vs Jigote) -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    <div class="sm:col-span-1">
                                        <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                            TIPO <span class="text-amber-500">*</span>
                                        </label>
                                        <select name="tipo_preparacion" x-model="tipoPreparacion" required
                                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-2 text-xs font-black text-rose-600 dark:text-rose-400 uppercase focus:border-rose-500 focus:outline-none">
                                            <option value="masa">🥟 MASA (TAPAS)</option>
                                            <option value="jigote">🥣 JIGOTE (RELLENO)</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-1">
                                        <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                            NOMBRE <span class="text-amber-500">*</span>
                                        </label>
                                        <input type="text" name="nombre" required placeholder="EJ. JAMÓN Y QUESO"
                                            @focus="$event.target.select()" @click="$event.target.select()"
                                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-rose-500 focus:outline-none uppercase">
                                    </div>
                                    <div class="sm:col-span-1">
                                        <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                            <span x-text="tipoPreparacion === 'jigote' ? 'RINDE (PORCIONES)' : 'RINDE (TAPAS)'"></span> <span class="text-amber-500">*</span>
                                        </label>
                                        <input type="number" step="any" min="1" name="rinde_cantidad" x-model.number="rinde" required placeholder="EJ. 30"
                                            @focus="$event.target.select()" @click="$event.target.select()"
                                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 focus:border-rose-500 focus:outline-none uppercase">
                                    </div>
                                </div>

                                <!-- Insumos de la Receta con Selector de Unidades (Gramos, Kilos, etc.) -->
                                <div class="space-y-3 bg-slate-50 dark:bg-slate-950 p-3 rounded-lg border border-slate-200 dark:border-slate-800">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-[11px] font-bold uppercase text-rose-600 dark:text-rose-400">
                                            INSUMOS DE ESTA RECETA
                                        </label>
                                        <button type="button" @click="addRow()"
                                            class="text-[10px] font-black text-rose-600 dark:text-rose-400 hover:underline uppercase flex items-center gap-1">
                                            <i class="fa-solid fa-plus-circle"></i> + AGREGAR INSUMO
                                        </button>
                                    </div>

                                    <template x-for="(row, idx) in rows" :key="idx">
                                        <div class="grid grid-cols-12 gap-1.5 items-center bg-white dark:bg-slate-900 p-2 rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm">
                                            <!-- Selector de Insumo -->
                                            <div class="col-span-5">
                                                <select :name="`insumos[${idx}][insumo_id]`" x-model="row.insumo_id" @change="updateRow(idx)" required
                                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1.5 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-rose-500 focus:outline-none">
                                                    <option value="" class="uppercase">SELECCIONAR...</option>
                                                    <template x-for="ins in insumosList" :key="ins.id">
                                                        <option :value="ins.id" x-text="`${ins.nombre.toUpperCase()} (${ins.unidad_medida.toUpperCase()})`"></option>
                                                    </template>
                                                </select>
                                            </div>

                                            <!-- Cantidad Usada -->
                                            <div class="col-span-3">
                                                <input type="number" step="any" min="0.0001" :name="`insumos[${idx}][cantidad_usada]`"
                                                    x-model.number="row.cantidad_usada" required placeholder="CANT."
                                                    @focus="$event.target.select()" @click="$event.target.select()"
                                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1.5 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-rose-500 focus:outline-none">
                                            </div>

                                            <!-- Selector de Unidad (Permite Gramos o Kilos sin obligar a solo Kg) -->
                                            <div class="col-span-3">
                                                <template x-if="row.baseUnidad === 'kg' || row.baseUnidad === 'g'">
                                                    <select :name="`insumos[${idx}][unidad_ingresada]`" x-model="row.unidad_ingresada"
                                                        class="w-full bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 rounded px-1.5 py-1.5 text-[10px] font-black text-rose-700 dark:text-rose-300 uppercase focus:outline-none">
                                                        <option value="g">G (GRAMOS)</option>
                                                        <option value="kg">KG (KILOS)</option>
                                                    </select>
                                                </template>
                                                <template x-if="row.baseUnidad === 'litro' || row.baseUnidad === 'l' || row.baseUnidad === 'ml'">
                                                    <select :name="`insumos[${idx}][unidad_ingresada]`" x-model="row.unidad_ingresada"
                                                        class="w-full bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 rounded px-1.5 py-1.5 text-[10px] font-black text-rose-700 dark:text-rose-300 uppercase focus:outline-none">
                                                        <option value="ml">ML</option>
                                                        <option value="litro">LITRO</option>
                                                    </select>
                                                </template>
                                                <template x-if="row.baseUnidad && row.baseUnidad !== 'kg' && row.baseUnidad !== 'g' && row.baseUnidad !== 'litro' && row.baseUnidad !== 'l' && row.baseUnidad !== 'ml'">
                                                    <div>
                                                        <span class="text-[9px] font-black px-1.5 py-1 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 uppercase block text-center truncate"
                                                            x-text="row.baseUnidad"></span>
                                                        <input type="hidden" :name="`insumos[${idx}][unidad_ingresada]`" :value="row.baseUnidad">
                                                    </div>
                                                </template>
                                            </div>

                                            <!-- Botón Eliminar Fila -->
                                            <div class="col-span-1 text-right">
                                                <button type="button" @click="removeRow(idx)" x-show="rows.length > 1"
                                                    class="text-slate-400 hover:text-rose-500 text-xs p-1">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <!-- Tarjeta de Costeo Dinámico en Vivo de la Preparación -->
                                <div class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/60 flex items-center justify-between text-xs">
                                    <div>
                                        <span class="text-[10px] font-black text-rose-700 dark:text-rose-400 uppercase block">
                                            COSTO TOTAL RECETA:
                                        </span>
                                        <span class="text-sm font-black text-slate-900 dark:text-white" x-text="`BS. ${calcularTotalLote().toFixed(2)}`"></span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-[10px] font-black text-rose-700 dark:text-rose-400 uppercase block">
                                            <span x-text="tipoPreparacion === 'jigote' ? 'COSTO / PORCIÓN RELLENO:' : 'COSTO / TAPA MASA:'"></span>
                                        </span>
                                        <span class="text-base font-black text-rose-600 dark:text-rose-400" x-text="`BS. ${calcularCostoUnitario().toFixed(3)}`"></span>
                                    </div>
                                </div>

                                <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-save"></i> GUARDAR RECETA DE <span x-text="tipoPreparacion === 'jigote' ? 'JIGOTE' : 'MASA'"></span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <!-- Lista Preparaciones Definidas con Costeo Dinámico (Col 7) -->
                <div class="lg:col-span-7" x-data="{ expandedPrep: null }">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                        <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                            <h2 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-list text-rose-500"></i> RECETAS DE MASAS Y JIGOTES
                            </h2>
                            <span class="text-[10px] font-bold text-slate-400 uppercase">{{ $preparaciones->count() }} DEFINIDAS</span>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($preparaciones as $prep)
                                @php
                                    $costoUnitario = $prep->costoEnFecha();
                                    $costoLote = $prep->costoTotalLote();
                                    $desglose = $prep->desgloseCostos();
                                    $esMasa = strtolower($prep->tipo_preparacion) === 'masa' || str_contains(strtolower($prep->nombre), 'masa') || str_contains(strtolower($prep->nombre), 'tapa');
                                @endphp
                                <div class="p-4 space-y-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="font-black text-slate-900 dark:text-white text-sm flex items-center gap-2 uppercase">
                                                {{ $esMasa ? '🥟' : '🥣' }} {{ strtoupper($prep->nombre) }}
                                                <span class="text-[9px] px-2 py-0.5 rounded uppercase font-black {{ $esMasa ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-400' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-400' }}">
                                                    {{ $esMasa ? 'MASA / TAPAS' : 'JIGOTE / RELLENO' }}
                                                </span>
                                            </span>
                                            <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase">
                                                Rinde receta base: {{ $prep->rinde_cantidad }} {{ $esMasa ? 'tapas' : 'porciones' }} • Total lote: Bs. {{ number_format($costoLote, 2) }}
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <div class="text-right">
                                                <span class="text-[10px] font-black text-slate-400 block uppercase">COSTO UNITARIO</span>
                                                <span class="text-sm font-black text-rose-600 dark:text-rose-400 uppercase">
                                                    BS. {{ number_format($costoUnitario, 3) }}
                                                </span>
                                            </div>

                                            <button type="button" @click="expandedPrep = (expandedPrep === {{ $prep->id }} ? null : {{ $prep->id }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 text-[10px] font-black uppercase transition-all flex items-center gap-1">
                                                <i class="fa-solid" :class="expandedPrep === {{ $prep->id }} ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                                <span>RECETA</span>
                                            </button>

                                            <form action="{{ route('preparaciones.destroy', $prep->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Eliminar esta preparación?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded text-slate-400 hover:text-rose-600 transition-all text-xs" title="Eliminar Preparación">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- Desglose de Insumos y Costos Desplegable -->
                                    <div x-show="expandedPrep === {{ $prep->id }}" x-cloak
                                        class="p-3 bg-slate-50 dark:bg-slate-950/80 rounded-lg border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                        <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest block">
                                            DESGLOSE DE INSUMOS & COSTO BASE:
                                        </span>
                                        <div class="overflow-x-auto">
                                            <table class="w-full text-left text-[11px]">
                                                <thead>
                                                    <tr class="text-slate-400 uppercase border-b border-slate-200 dark:border-slate-800 text-[9px] font-black">
                                                        <th class="py-1">INSUMO</th>
                                                        <th class="py-1 text-right">CANTIDAD</th>
                                                        <th class="py-1 text-right">ÚLTIMO PRECIO</th>
                                                        <th class="py-1 text-right">SUBTOTAL</th>
                                                        <th class="py-1 text-right">APORTE / SALTEÑA</th>
                                                        <th class="py-1 text-right">%</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-200/50 dark:divide-slate-800/50">
                                                    @foreach($desglose as $item)
                                                        <tr>
                                                            <td class="py-1.5 font-bold text-slate-800 dark:text-slate-200 uppercase">
                                                                {{ $item['nombre'] }}
                                                            </td>
                                                            <td class="py-1.5 text-right font-medium">
                                                                {{ $item['cantidad_lote'] >= 1 ? $item['cantidad_lote'] : ($item['cantidad_lote'] * 1000) . ' G' }} {{ $item['cantidad_lote'] >= 1 ? strtoupper($item['unidad']) : '' }}
                                                            </td>
                                                            <td class="py-1.5 text-right font-medium">
                                                                Bs. {{ number_format($item['precio_compra'], 2) }}
                                                            </td>
                                                            <td class="py-1.5 text-right font-black text-slate-900 dark:text-white">
                                                                Bs. {{ number_format($item['subtotal_lote'], 2) }}
                                                            </td>
                                                            <td class="py-1.5 text-right font-black text-rose-600 dark:text-rose-400">
                                                                Bs. {{ number_format($item['costo_por_saltena'], 3) }}
                                                            </td>
                                                            <td class="py-1.5 text-right font-bold text-slate-400">
                                                                {{ $item['porcentaje_lote'] }}%
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-8 text-center text-slate-400 font-bold uppercase text-xs">
                                    NO HAY RECETAS DE MASAS O JIGOTES CREADAS AÚN.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 3: SALTEÑAS & RECETAS              -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'variantes'" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Formulario Dinámico de Variante (Crear / Editar) (Col 5) -->
                <div class="lg:col-span-5"
                    x-data="varianteForm({
                        storeUrl: '{{ route('variantes.store') }}',
                        updateBaseUrl: '{{ url('/variantes') }}'
                    })"
                    @editar-variante.window="cargarEdicion($event.detail)">
                    <div id="cardFormVariante"
                        :class="editingId ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200 dark:border-slate-800'"
                        class="bg-white dark:bg-slate-900 border rounded-xl p-5 space-y-4 shadow-sm transition-all">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                            <h2 class="text-xs font-black text-slate-900 dark:text-amber-400 uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid text-amber-500" :class="editingId ? 'fa-pen-to-square' : 'fa-cookie'"></i>
                                <span x-text="editingId ? 'EDITANDO SALTEÑA' : 'NUEVA VARIANTE DE SALTEÑA'"></span>
                            </h2>
                            <button type="button" x-show="editingId" x-cloak @click="cancelarEdicion()"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-[10px] font-black uppercase flex items-center gap-1 transition-all">
                                <i class="fa-solid fa-xmark"></i> CANCELAR
                            </button>
                        </div>

                        <!-- Banner informativo de modo edición -->
                        <div x-show="editingId" x-cloak
                            class="px-3 py-2 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-[11px] font-bold text-amber-800 dark:text-amber-300 uppercase flex items-center gap-2">
                            <i class="fa-solid fa-circle-info text-amber-500"></i>
                            <span>MODIFICANDO <strong x-text="nombreOriginal"></strong> — CAMBIA NOMBRE, PRECIO O INGREDIENTES Y GUARDA.</span>
                        </div>

                        <!-- Alerta reactiva de guardado/error -->
                        <div x-show="alertMessage" x-cloak
                            :class="alertType === 'error'
                                ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800'
                                : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800'"
                            class="p-3 rounded-lg text-xs font-bold uppercase border flex items-center gap-2">
                            <i class="fa-solid text-base" :class="alertType === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'"></i>
                            <span x-text="alertMessage"></span>
                        </div>

                        <form id="formCrearVariante"
                            :action="editingId ? `${updateBaseUrl}/${editingId}` : storeUrl"
                            method="POST"
                            @submit.prevent="submitForm($event)"
                            class="space-y-4">
                            <input type="hidden" name="tab" value="variantes">
                            <input type="hidden" name="sync_componentes" value="1">
                            @csrf
                            <template x-if="editingId">
                                <input type="hidden" name="_method" value="PUT">
                            </template>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                        NOMBRE SALTEÑA <span class="text-amber-500">*</span>
                                    </label>
                                    <input type="text" name="nombre" x-model="nombre" required placeholder="EJ. SALTEÑA DE CARNE"
                                        @focus="$event.target.select()" @click="$event.target.select()"
                                        class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-amber-500 focus:outline-none uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                        PRECIO VENTA (BS.) <span class="text-amber-500">*</span>
                                    </label>
                                    <input type="number" step="any" min="0.5" name="precio_venta" x-model.number="precioVenta" required placeholder="EJ. 8.00"
                                        @focus="$event.target.select()" @click="$event.target.select()"
                                        class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 focus:border-amber-500 focus:outline-none uppercase">
                                </div>
                            </div>

                            <!-- Constructor Dinámico de Componentes de Receta -->
                            <div class="space-y-3 bg-slate-50 dark:bg-slate-950 p-3 rounded-lg border border-slate-200 dark:border-slate-800">
                                <div class="flex items-center justify-between">
                                    <label class="block text-[11px] font-bold uppercase text-amber-600 dark:text-amber-400">
                                        COMPONENTES DE RECETA (MASA + INSUMOS)
                                    </label>
                                    <button type="button" @click="addComponente()"
                                        class="text-[10px] font-black text-amber-600 dark:text-amber-400 hover:underline uppercase flex items-center gap-1">
                                        <i class="fa-solid fa-plus-circle"></i> + AGREGAR
                                    </button>
                                </div>

                                <div x-show="componentes.length === 0" x-cloak
                                    class="p-3 rounded-lg bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 text-center text-[11px] font-bold text-slate-400 uppercase">
                                    SIN COMPONENTES — HAZ CLIC EN "+ AGREGAR" PARA AÑADIR MASA, JIGOTE O INSUMOS.
                                </div>

                                <template x-for="(comp, idx) in componentes" :key="comp._uid">
                                    <div class="p-2.5 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 space-y-2 shadow-sm">
                                        <div class="grid grid-cols-12 gap-2 items-center">
                                            <!-- Tipo: Preparación vs Insumo -->
                                            <div class="col-span-4">
                                                <select :name="`componentes[${idx}][tipo_componente]`" x-model="comp.tipo_componente" @change="onTipoChange(idx)"
                                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] font-bold text-slate-800 dark:text-slate-200 uppercase">
                                                    <option value="preparacion">🥣 MASA/JIGOTE</option>
                                                    <option value="insumo">📦 INSUMO DIRECTO</option>
                                                </select>
                                            </div>

                                            <!-- Selector de Elemento -->
                                            <div class="col-span-8">
                                                <!-- Si es preparación -->
                                                <template x-if="comp.tipo_componente === 'preparacion'">
                                                    <select :name="`componentes[${idx}][preparacion_id]`" x-model="comp.preparacion_id" @change="onElementChange(idx)"
                                                        class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] font-bold text-slate-900 dark:text-white uppercase">
                                                        <option value="">SELECCIONAR MASA O JIGOTE...</option>
                                                        <template x-for="p in preparacionesList" :key="p.id">
                                                            <option :value="String(p.id)"
                                                                :selected="String(p.id) === String(comp.preparacion_id)"
                                                                x-text="`${p.nombre.toUpperCase()} (BS. ${p.costo_unitario.toFixed(3)})`"></option>
                                                        </template>
                                                    </select>
                                                </template>

                                                <!-- Si es insumo -->
                                                <template x-if="comp.tipo_componente === 'insumo'">
                                                    <select :name="`componentes[${idx}][insumo_id]`" x-model="comp.insumo_id" @change="onElementChange(idx)"
                                                        class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] font-bold text-slate-900 dark:text-white uppercase">
                                                        <option value="">SELECCIONAR INSUMO...</option>
                                                        <template x-for="ins in insumosList" :key="ins.id">
                                                            <option :value="String(ins.id)"
                                                                :selected="String(ins.id) === String(comp.insumo_id)"
                                                                x-text="`${ins.nombre.toUpperCase()} (BS. ${ins.ultimo_precio.toFixed(2)}/${ins.unidad_medida})`"></option>
                                                        </template>
                                                    </select>
                                                </template>
                                            </div>
                                        </div>

                                        <!-- Cantidad, Unidad y Costo -->
                                        <div class="grid grid-cols-12 gap-1.5 items-center pt-1 border-t border-slate-100 dark:border-slate-800">
                                            <div class="col-span-4 flex items-center gap-1">
                                                <label class="text-[9px] font-black text-slate-400 uppercase shrink-0">CANT:</label>
                                                <input type="number" step="any" min="0.0001" :name="`componentes[${idx}][cantidad_usada]`"
                                                    x-model.number="comp.cantidad_usada" @input="updateCompCost(idx)" placeholder="1"
                                                    @focus="$event.target.select()" @click="$event.target.select()"
                                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-xs font-bold text-slate-900 dark:text-white uppercase">
                                            </div>

                                            <!-- Selector de Unidad (G/KG, ML/LITRO o fija) -->
                                            <div class="col-span-3">
                                                <template x-if="comp.tipo_componente === 'insumo' && (comp.baseUnidad === 'kg' || comp.baseUnidad === 'g')">
                                                    <select :name="`componentes[${idx}][unidad_ingresada]`" x-model="comp.unidad_ingresada" @change="updateCompCost(idx)"
                                                        class="w-full bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 rounded px-1 py-1 text-[10px] font-black text-amber-700 dark:text-amber-300 uppercase focus:outline-none">
                                                        <option value="g" :selected="comp.unidad_ingresada === 'g'">G (GR.)</option>
                                                        <option value="kg" :selected="comp.unidad_ingresada === 'kg'">KG</option>
                                                    </select>
                                                </template>
                                                <template x-if="comp.tipo_componente === 'insumo' && (comp.baseUnidad === 'litro' || comp.baseUnidad === 'l' || comp.baseUnidad === 'ml')">
                                                    <select :name="`componentes[${idx}][unidad_ingresada]`" x-model="comp.unidad_ingresada" @change="updateCompCost(idx)"
                                                        class="w-full bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 rounded px-1 py-1 text-[10px] font-black text-amber-700 dark:text-amber-300 uppercase focus:outline-none">
                                                        <option value="ml" :selected="comp.unidad_ingresada === 'ml'">ML</option>
                                                        <option value="litro" :selected="comp.unidad_ingresada === 'litro'">LITRO</option>
                                                    </select>
                                                </template>
                                                <template x-if="comp.tipo_componente === 'insumo' && comp.baseUnidad && !['kg','g','litro','l','ml'].includes(comp.baseUnidad)">
                                                    <div>
                                                        <span class="text-[9px] font-black px-1.5 py-1 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 uppercase block text-center truncate"
                                                            x-text="comp.baseUnidad"></span>
                                                        <input type="hidden" :name="`componentes[${idx}][unidad_ingresada]`" :value="comp.baseUnidad">
                                                    </div>
                                                </template>
                                                <template x-if="comp.tipo_componente === 'preparacion'">
                                                    <span class="text-[9px] font-black px-1.5 py-1 rounded bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 uppercase block text-center truncate">
                                                        PORC./TAPA
                                                    </span>
                                                </template>
                                            </div>

                                            <div class="col-span-4 text-right">
                                                <span class="text-xs font-black text-amber-600 dark:text-amber-400 uppercase"
                                                    x-text="`BS. ${(comp.subtotal || 0).toFixed(3)}`"></span>
                                            </div>
                                            <div class="col-span-1 text-right">
                                                <button type="button" @click="removeComponente(idx)"
                                                    title="Quitar componente"
                                                    class="text-slate-400 hover:text-rose-500 text-xs p-1">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Tarjeta de Rentabilidad en Vivo de la Salteña -->
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-[10px] font-bold text-slate-500 uppercase">PRECIO VENTA AL PÚBLICO:</span>
                                    <span class="font-black text-slate-900 dark:text-white" x-text="`BS. ${(precioVenta || 0).toFixed(2)}`"></span>
                                </div>
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-[10px] font-bold text-rose-500 uppercase">COSTO ESTIMADO PRODUCCIÓN:</span>
                                    <span class="font-black text-rose-600 dark:text-rose-400" x-text="`BS. ${calcularCostoTotal().toFixed(2)}`"></span>
                                </div>
                                <div class="pt-2 border-t border-slate-200 dark:border-slate-800 flex justify-between items-center">
                                    <div>
                                        <span class="text-[10px] font-black text-slate-400 uppercase block">MARGEN BRUTO</span>
                                        <span class="text-sm font-black text-slate-900 dark:text-white" x-text="`BS. ${calcularMargenBruto().toFixed(2)}`"></span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-[10px] font-black text-slate-400 uppercase block">RENTABILIDAD</span>
                                        <span class="text-sm font-black px-2 py-0.5 rounded uppercase"
                                            :class="calcularMargenPorcentaje() >= 50 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300' : (calcularMargenPorcentaje() >= 30 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-300')"
                                            x-text="`${calcularMargenPorcentaje().toFixed(1)}%`">
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="submit" :disabled="saving"
                                    class="flex-1 py-2.5 px-4 rounded-lg bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid" :class="saving ? 'fa-circle-notch fa-spin' : 'fa-save'"></i>
                                    <span x-text="saving ? 'GUARDANDO...' : (editingId ? 'GUARDAR CAMBIOS' : 'GUARDAR VARIANTE DE SALTEÑA')"></span>
                                </button>
                                <button type="button" x-show="editingId" x-cloak @click="cancelarEdicion()"
                                    class="py-2.5 px-3 rounded-lg bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-black text-xs uppercase transition-all">
                                    CANCELAR
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Lista Variantes Definidas con Semáforo de Rentabilidad (Col 7) -->
                <div class="lg:col-span-7" x-data="{ expandedVar: null }">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                        <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                            <h2 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-cookie-bite text-amber-500"></i> VARIANTES & ANÁLISIS DE COSTEO
                            </h2>
                            <span class="text-[10px] font-bold text-slate-400 uppercase">{{ $variantes->count() }} REGISTRADAS</span>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($variantes as $var)
                                @php
                                    $costoProd = $var->costo_produccion;
                                    $margen = $var->margenBruto();
                                    $porcMargen = $var->margenPorcentaje();
                                    $estado = $var->estadoMargen();
                                    $desglose = $var->desgloseCostos();
                                @endphp
                                <div class="p-4 space-y-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-all"
                                    :class="editingVarianteId === {{ $var->id }} ? 'bg-amber-50/70 dark:bg-amber-950/20 ring-1 ring-inset ring-amber-400/60' : ''">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-black text-slate-900 dark:text-white text-sm uppercase">
                                                    🥟 {{ strtoupper($var->nombre) }}
                                                </span>
                                                @if(!$var->activo)
                                                    <span class="text-[9px] px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 font-bold uppercase">INACTIVO</span>
                                                @endif
                                                <span x-show="editingVarianteId === {{ $var->id }}" x-cloak
                                                    class="text-[9px] px-2 py-0.5 rounded bg-amber-500 text-slate-950 font-black uppercase">
                                                    EDITANDO
                                                </span>
                                            </div>
                                            <span class="text-xs font-black text-slate-700 dark:text-slate-300 block mt-0.5">
                                                PRECIO VENTA: <span class="text-amber-600 dark:text-amber-400">BS. {{ number_format($var->precio_venta, 2) }}</span>
                                            </span>
                                        </div>

                                        <!-- Indicadores de Costo, Margen y Acciones -->
                                        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                            <div class="text-right">
                                                <span class="text-[9px] font-black text-slate-400 block uppercase">COSTO PRODUCCIÓN</span>
                                                <span class="text-xs font-black text-rose-600 dark:text-rose-400 uppercase">
                                                    BS. {{ number_format($costoProd, 2) }}
                                                </span>
                                            </div>

                                            <div class="text-right">
                                                <span class="text-[9px] font-black text-slate-400 block uppercase">MARGEN NETO</span>
                                                <span class="text-xs font-black px-2 py-0.5 rounded uppercase inline-block {{ $estado === 'excelente' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : ($estado === 'aceptable' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' : ($estado === 'sin_receta' ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300')) }}">
                                                    Bs. {{ number_format($margen, 2) }} ({{ $porcMargen }}%)
                                                </span>
                                            </div>

                                            <!-- Editar Variante (Nombre, Precio, Insumos/Receta) -->
                                            <button type="button" @click="$dispatch('editar-variante', {{ $var->id }})"
                                                :class="editingVarianteId === {{ $var->id }} ? 'bg-amber-500 text-slate-950 shadow-sm' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 hover:bg-amber-100 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-800'"
                                                class="px-2.5 py-1.5 rounded-lg text-[10px] font-black uppercase transition-all flex items-center gap-1"
                                                title="Editar nombre, precio o receta">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                                <span>EDITAR</span>
                                            </button>

                                            <button type="button" @click="expandedVar = (expandedVar === {{ $var->id }} ? null : {{ $var->id }})"
                                                class="px-2 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 text-[10px] font-black uppercase transition-all flex items-center gap-1">
                                                <i class="fa-solid" :class="expandedVar === {{ $var->id }} ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                                <span>COSTOS</span>
                                            </button>

                                            <!-- Toggle Activo / Inactivo -->
                                            <form action="{{ route('variantes.toggle', $var->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="p-1.5 rounded text-slate-400 hover:text-amber-500 transition-all text-xs" title="Activar/Desactivar">
                                                    <i class="fa-solid {{ $var->activo ? 'fa-eye text-emerald-500' : 'fa-eye-slash text-slate-400' }}"></i>
                                                </button>
                                            </form>

                                            <!-- Eliminar -->
                                            <form action="{{ route('variantes.destroy', $var->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Seguro que deseas eliminar esta variante de salteña?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded text-slate-400 hover:text-rose-600 transition-all text-xs" title="Eliminar Variante">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- Desglose Desplegable de Costos por Ingrediente -->
                                    <div x-show="expandedVar === {{ $var->id }}" x-cloak
                                        class="p-3 bg-slate-50 dark:bg-slate-950/80 rounded-lg border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                        <div class="flex justify-between items-center">
                                            <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest">
                                                DESGLOSE DE INGREDIENTES & APORTE AL COSTO:
                                            </span>
                                            <span class="text-[10px] font-black text-slate-700 dark:text-slate-300 uppercase">
                                                TOTAL: BS. {{ number_format($costoProd, 2) }} / SALTEÑA
                                            </span>
                                        </div>

                                        @if(empty($desglose))
                                            <span class="text-[11px] text-slate-400 italic uppercase block">
                                                ESTA VARIANTE NO TIENE COMPONENTES ASIGNADOS EN SU RECETA.
                                            </span>
                                        @else
                                            <div class="overflow-x-auto">
                                                <table class="w-full text-left text-[11px]">
                                                    <thead>
                                                        <tr class="text-slate-400 uppercase border-b border-slate-200 dark:border-slate-800 text-[9px] font-black">
                                                            <th class="py-1">COMPONENTE</th>
                                                            <th class="py-1">TIPO</th>
                                                            <th class="py-1 text-right">CANTIDAD</th>
                                                            <th class="py-1 text-right">PRECIO BASE</th>
                                                            <th class="py-1 text-right">APORTE A 1 SALTEÑA</th>
                                                            <th class="py-1 text-right">% COSTO</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-200/50 dark:divide-slate-800/50">
                                                        @foreach($desglose as $item)
                                                            @php
                                                                $uLower = strtolower($item['unidad'] ?? '');
                                                                $cantMostrar = $item['cantidad'];
                                                                $unidadMostrar = strtoupper($item['unidad'] ?? '');
                                                                if ($uLower === 'kg' && $cantMostrar < 1) {
                                                                    $cantMostrar = round($cantMostrar * 1000, 2);
                                                                    $unidadMostrar = 'G';
                                                                } elseif (in_array($uLower, ['litro', 'l']) && $cantMostrar < 1) {
                                                                    $cantMostrar = round($cantMostrar * 1000, 2);
                                                                    $unidadMostrar = 'ML';
                                                                }
                                                            @endphp
                                                            <tr>
                                                                <td class="py-1.5 font-bold text-slate-800 dark:text-slate-200 uppercase">
                                                                    {{ $item['nombre'] }}
                                                                </td>
                                                                <td class="py-1.5">
                                                                    <span class="text-[9px] font-black px-1.5 py-0.5 rounded uppercase {{ $item['tipo'] === 'preparacion' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400' }}">
                                                                        {{ $item['tipo'] === 'preparacion' ? 'MASA/JIGOTE' : 'INSUMO' }}
                                                                    </span>
                                                                </td>
                                                                <td class="py-1.5 text-right font-medium">
                                                                    {{ $cantMostrar }} {{ $unidadMostrar }}
                                                                </td>
                                                                <td class="py-1.5 text-right font-medium">
                                                                    Bs. {{ number_format($item['precio_unitario'], 2) }}
                                                                </td>
                                                                <td class="py-1.5 text-right font-black text-rose-600 dark:text-rose-400">
                                                                    Bs. {{ number_format($item['costo_aporte'], 3) }}
                                                                </td>
                                                                <td class="py-1.5 text-right font-bold text-slate-400">
                                                                    {{ $item['porcentaje'] }}%
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-8 text-center text-slate-400 font-bold uppercase text-xs">
                                    NO HAY VARIANTES DE SALTEÑA DEFINIDAS AÚN.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 4: RENTABILIDAD & COSTOS           -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'costeo'" class="space-y-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                            <i class="fa-solid fa-scale-balanced text-amber-500"></i> MATRIZ GENERAL DE RENTABILIDAD
                        </h2>
                        <p class="text-xs text-slate-400 uppercase mt-0.5">
                            ANÁLISIS COMPARATIVO DE PRECIO DE VENTA VS COSTO DE PRODUCCIÓN
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase text-slate-500 dark:text-slate-400">
                                <th class="py-3 px-4">VARIANTE DE SALTEÑA</th>
                                <th class="py-3 px-3 text-right">PRECIO VENTA</th>
                                <th class="py-3 px-3 text-right">COSTO PRODUCCIÓN</th>
                                <th class="py-3 px-3 text-right">GANANCIA NETA</th>
                                <th class="py-3 px-3 text-right">% MARGEN</th>
                                <th class="py-3 px-4 text-center">SEMÁFORO / ESTADO</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($variantes as $v)
                                @php
                                    $costo = $v->costo_produccion;
                                    $ganancia = $v->margenBruto();
                                    $porcentaje = $v->margenPorcentaje();
                                    $estado = $v->estadoMargen();
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                    <td class="py-3.5 px-4 font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                                        <span>🥟 {{ strtoupper($v->nombre) }}</span>
                                        @if(!$v->activo)
                                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-400 font-bold uppercase">INACTIVO</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 text-right font-black text-amber-600 dark:text-amber-400">
                                        Bs. {{ number_format($v->precio_venta, 2) }}
                                    </td>
                                    <td class="py-3.5 px-3 text-right font-black text-rose-600 dark:text-rose-400">
                                        Bs. {{ number_format($costo, 2) }}
                                    </td>
                                    <td class="py-3.5 px-3 text-right font-black text-emerald-600 dark:text-emerald-400">
                                        Bs. {{ number_format($ganancia, 2) }}
                                    </td>
                                    <td class="py-3.5 px-3 text-right font-black text-slate-900 dark:text-white">
                                        {{ $porcentaje }}%
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($estado === 'excelente')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                🟢 ALTA RENTABILIDAD (>50%)
                                            </span>
                                        @elseif($estado === 'aceptable')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                                🟡 RENTABILIDAD MEDIA (30-50%)
                                            </span>
                                        @elseif($estado === 'sin_receta')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                ⚪ SIN RECETA ASIGNADA
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 animate-pulse">
                                                🔴 MARGEN BAJO O PÉRDIDA
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-400 font-bold uppercase">
                                        NO HAY SALTEÑAS REGISTRADAS PARA MOSTRAR LA MATRIZ DE RENTABILIDAD.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
@endsection

@section('scripts')
    <script>
        function productosManager(config) {
            return {
                activeTab: config.activeTab || 'insumos',
                insumosList: config.insumos || [],
                preparacionesList: config.preparaciones || [],
                variantesList: config.variantes || [],
                editingVarianteId: null,
            };
        }

        function preparacionForm() {
            return {
                tipoPreparacion: 'masa',
                rinde: 100,
                rows: [
                    { insumo_id: '', cantidad_usada: 1, baseUnidad: '', unidad_ingresada: '', ultimo_precio: 0 }
                ],
                addRow() {
                    this.rows.push({ insumo_id: '', cantidad_usada: 1, baseUnidad: '', unidad_ingresada: '', ultimo_precio: 0 });
                },
                removeRow(idx) {
                    if (this.rows.length > 1) {
                        this.rows.splice(idx, 1);
                    }
                },
                updateRow(idx) {
                    const row = this.rows[idx];
                    const ins = this.insumosList.find(i => i.id == row.insumo_id);
                    if (ins) {
                        const u = (ins.unidad_medida || 'unidad').toLowerCase();
                        row.baseUnidad = u;
                        row.unidad_ingresada = (u === 'kg') ? 'g' : u; // Por defecto gramos para peso si es kg
                        row.ultimo_precio = parseFloat(ins.ultimo_precio) || 0;
                    } else {
                        row.baseUnidad = '';
                        row.unidad_ingresada = '';
                        row.ultimo_precio = 0;
                    }
                },
                calcularSubtotalRow(row) {
                    const cant = parseFloat(row.cantidad_usada) || 0;
                    const precio = parseFloat(row.ultimo_precio) || 0;
                    if (row.unidad_ingresada === 'g' && row.baseUnidad === 'kg') {
                        return (cant / 1000) * precio;
                    }
                    if (row.unidad_ingresada === 'ml' && (row.baseUnidad === 'litro' || row.baseUnidad === 'l')) {
                        return (cant / 1000) * precio;
                    }
                    return cant * precio;
                },
                calcularTotalLote() {
                    let total = 0;
                    this.rows.forEach(r => {
                        total += this.calcularSubtotalRow(r);
                    });
                    return total;
                },
                calcularCostoUnitario() {
                    const r = parseFloat(this.rinde) || 1;
                    return r > 0 ? (this.calcularTotalLote() / r) : 0;
                }
            };
        }

        function varianteForm(urls) {
            let uidSeq = 1;
            const nextUid = () => 'vc_' + (uidSeq++);

            return {
                storeUrl: (urls && urls.storeUrl) || '',
                updateBaseUrl: (urls && urls.updateBaseUrl) || '',
                editingId: null,
                nombreOriginal: '',
                nombre: '',
                precioVenta: 8.00,
                saving: false,
                alertType: '',
                alertMessage: '',
                componentes: [
                    { _uid: nextUid(), tipo_componente: 'preparacion', preparacion_id: '', insumo_id: '', cantidad_usada: 1, baseUnidad: 'porcion', unidad_ingresada: 'porcion', subtotal: 0 },
                    { _uid: nextUid(), tipo_componente: 'insumo', preparacion_id: '', insumo_id: '', cantidad_usada: 1, baseUnidad: '', unidad_ingresada: '', subtotal: 0 }
                ],
                addComponente() {
                    this.componentes.push({
                        _uid: nextUid(),
                        tipo_componente: 'insumo',
                        preparacion_id: '',
                        insumo_id: '',
                        cantidad_usada: 1,
                        baseUnidad: '',
                        unidad_ingresada: '',
                        subtotal: 0
                    });
                },
                removeComponente(idx) {
                    this.componentes.splice(idx, 1);
                },
                onTipoChange(idx) {
                    const comp = this.componentes[idx];
                    comp.preparacion_id = '';
                    comp.insumo_id = '';
                    comp.baseUnidad = comp.tipo_componente === 'preparacion' ? 'porcion' : '';
                    comp.unidad_ingresada = comp.tipo_componente === 'preparacion' ? 'porcion' : '';
                    comp.subtotal = 0;
                },
                onElementChange(idx) {
                    const comp = this.componentes[idx];
                    if (comp.tipo_componente === 'insumo') {
                        const ins = this.insumosList.find(i => String(i.id) === String(comp.insumo_id));
                        if (ins) {
                            const u = (ins.unidad_medida || 'unidad').toLowerCase();
                            comp.baseUnidad = u;
                            comp.unidad_ingresada = (u === 'kg') ? 'g' : ((u === 'litro' || u === 'l') ? 'ml' : u);
                        } else {
                            comp.baseUnidad = '';
                            comp.unidad_ingresada = '';
                        }
                    } else {
                        comp.baseUnidad = 'porcion';
                        comp.unidad_ingresada = 'porcion';
                    }
                    this.updateCompCost(idx);
                },
                updateCompCost(idx) {
                    const comp = this.componentes[idx];
                    if (!comp) return;
                    const cant = parseFloat(comp.cantidad_usada) || 0;
                    let subtotal = 0;

                    if (comp.tipo_componente === 'preparacion') {
                        const prep = this.preparacionesList.find(p => String(p.id) === String(comp.preparacion_id));
                        if (prep) {
                            subtotal = cant * (parseFloat(prep.costo_unitario) || 0);
                        }
                    } else if (comp.tipo_componente === 'insumo') {
                        const ins = this.insumosList.find(i => String(i.id) === String(comp.insumo_id));
                        if (ins) {
                            const unitCost = parseFloat(ins.ultimo_precio) || 0;
                            let cantEnBase = cant;
                            if (comp.baseUnidad === 'kg' && comp.unidad_ingresada === 'g') {
                                cantEnBase = cant / 1000;
                            } else if (comp.baseUnidad === 'g' && comp.unidad_ingresada === 'kg') {
                                cantEnBase = cant * 1000;
                            } else if ((comp.baseUnidad === 'litro' || comp.baseUnidad === 'l') && comp.unidad_ingresada === 'ml') {
                                cantEnBase = cant / 1000;
                            } else if (comp.baseUnidad === 'ml' && (comp.unidad_ingresada === 'litro' || comp.unidad_ingresada === 'l')) {
                                cantEnBase = cant * 1000;
                            }
                            subtotal = cantEnBase * unitCost;
                        }
                    }

                    comp.subtotal = subtotal;
                },
                cargarEdicion(varianteId) {
                    const v = this.variantesList.find(item => String(item.id) === String(varianteId));
                    if (!v) return;

                    this.editingId = v.id;
                    this.nombreOriginal = v.nombre;
                    this.nombre = v.nombre;
                    this.precioVenta = parseFloat(v.precio_venta) || 0;
                    this.alertMessage = '';
                    this.alertType = '';

                    const nuevosComps = (v.componentes || []).map(c => {
                        const tipo = c.tipo_componente || 'insumo';
                        const cantBase = parseFloat(c.cantidad_usada) || 0;

                        if (tipo === 'preparacion') {
                            return {
                                _uid: nextUid(),
                                tipo_componente: 'preparacion',
                                preparacion_id: c.preparacion_id ? String(c.preparacion_id) : '',
                                insumo_id: '',
                                cantidad_usada: cantBase || 1,
                                baseUnidad: 'porcion',
                                unidad_ingresada: 'porcion',
                                subtotal: 0
                            };
                        }

                        const ins = this.insumosList.find(i => String(i.id) === String(c.insumo_id));
                        const baseUnidad = ins ? (ins.unidad_medida || 'unidad').toLowerCase() : '';
                        let unidadIngresada = baseUnidad;
                        let cantMostrar = cantBase;

                        if (baseUnidad === 'kg' && cantBase > 0 && cantBase < 1) {
                            unidadIngresada = 'g';
                            cantMostrar = Math.round(cantBase * 1000 * 100) / 100;
                        } else if ((baseUnidad === 'litro' || baseUnidad === 'l') && cantBase > 0 && cantBase < 1) {
                            unidadIngresada = 'ml';
                            cantMostrar = Math.round(cantBase * 1000 * 100) / 100;
                        }

                        return {
                            _uid: nextUid(),
                            tipo_componente: 'insumo',
                            preparacion_id: '',
                            insumo_id: c.insumo_id ? String(c.insumo_id) : '',
                            cantidad_usada: cantMostrar,
                            baseUnidad: baseUnidad,
                            unidad_ingresada: unidadIngresada,
                            subtotal: 0
                        };
                    });

                    this.componentes = nuevosComps;
                    this.componentes.forEach((_, idx) => this.updateCompCost(idx));

                    window.dispatchEvent(new CustomEvent('variante-editing-changed', { detail: v.id }));

                    this.$nextTick(() => {
                        const card = document.getElementById('cardFormVariante');
                        if (card) {
                            card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    });
                },
                cancelarEdicion() {
                    this.editingId = null;
                    this.nombreOriginal = '';
                    this.nombre = '';
                    this.precioVenta = 8.00;
                    this.alertMessage = '';
                    this.alertType = '';
                    this.componentes = [
                        { _uid: nextUid(), tipo_componente: 'preparacion', preparacion_id: '', insumo_id: '', cantidad_usada: 1, baseUnidad: 'porcion', unidad_ingresada: 'porcion', subtotal: 0 },
                        { _uid: nextUid(), tipo_componente: 'insumo', preparacion_id: '', insumo_id: '', cantidad_usada: 1, baseUnidad: '', unidad_ingresada: '', subtotal: 0 }
                    ];
                    window.dispatchEvent(new CustomEvent('variante-editing-changed', { detail: null }));
                },
                calcularCostoTotal() {
                    let total = 0;
                    this.componentes.forEach(c => {
                        total += (parseFloat(c.subtotal) || 0);
                    });
                    return total;
                },
                calcularMargenBruto() {
                    const pv = parseFloat(this.precioVenta) || 0;
                    return pv - this.calcularCostoTotal();
                },
                calcularMargenPorcentaje() {
                    const pv = parseFloat(this.precioVenta) || 0;
                    if (pv <= 0) return 0;
                    return (this.calcularMargenBruto() / pv) * 100;
                },
                submitForm(event) {
                    const form = event.target;
                    this.saving = true;
                    this.alertMessage = '';
                    this.alertType = '';

                    const formData = new FormData(form);
                    const targetUrl = this.editingId ? `${this.updateBaseUrl}/${this.editingId}` : this.storeUrl;

                    fetch(targetUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(async response => {
                        let data = null;
                        try {
                            data = await response.json();
                        } catch (err) {}

                        if (response.ok && data && data.success) {
                            this.alertType = 'success';
                            this.alertMessage = data.message || 'Variante de Salteña guardada correctamente.';
                            setTimeout(() => {
                                window.location.href = '?tab=variantes';
                            }, 650);
                        } else {
                            this.alertType = 'error';
                            this.alertMessage = (data && data.error) ? data.error : 'Error al guardar la variante.';
                            this.saving = false;
                        }
                    })
                    .catch(err => {
                        this.alertType = 'error';
                        this.alertMessage = 'Error de conexión: ' + err.message;
                        this.saving = false;
                    });
                }
            };
        }
    </script>
@endsection
