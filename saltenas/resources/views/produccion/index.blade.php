@extends('layouts.app')

@section('title', 'COCINA — SALTEÑAS')

@section('content')
    <div class="space-y-6" x-data="cocinaManager({
        activeTab: '{{ $tab }}',
        preparaciones: {{ json_encode($preparacionesJson) }},
        gramajes: {{ json_encode($gramajesTapa->map(fn($g)=>['id'=>$g->id,'gramos'=>(float)$g->gramos])->values()) }},
        variantes: {{ json_encode($variantesJson) }}
    })">

        <!-- 3 KPI Cards Compactas: Masas, Jigotes y Salteñas Crudas (Armadas) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm">
                <span class="text-[9px] sm:text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">
                    🥟 MASAS
                </span>
                <span class="text-lg sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    {{ number_format((float)$totalTapasStock, 0) }}
                </span>
                <span class="text-[9px] sm:text-[10px] font-bold text-slate-400 block uppercase">
                    DISPONIBLES
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm">
                <span class="text-[9px] sm:text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">
                    🥣 JIGOTES
                </span>
                <span class="text-lg sm:text-2xl font-black text-rose-600 dark:text-rose-400 tracking-tight">
                    ~{{ number_format((float)$totalJigoteStock, 0) }}
                </span>
                <span class="text-[9px] sm:text-[10px] font-bold text-slate-400 block uppercase">
                    DISPONIBLES
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm">
                <span class="text-[9px] sm:text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">
                    ❄️ CRUDAS
                </span>
                <span class="text-lg sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight">
                    {{ number_format((float)$totalSaltenasArmadas, 0) }}
                </span>
                <span class="text-[9px] sm:text-[10px] font-bold text-slate-400 block uppercase">
                    ARMADAS
                </span>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-900/50 p-3 sm:p-4 rounded-xl shadow-sm">
                <span class="text-[9px] sm:text-[10px] font-black text-slate-500 uppercase tracking-wider block mb-1">HORNEADAS</span>
                <span class="text-lg sm:text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ number_format((float)$totalSaltenasListas, 0) }}</span>
                <span class="text-[9px] sm:text-[10px] font-bold text-slate-400 block uppercase">HORNEADAS</span>
            </div>
        </div>

        <!-- 3 Pestañas Fijas para Móvil -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
            <button type="button" @click="activeTab = 'tandas'; history.replaceState(null, '', '?tab=tandas')"
                :class="activeTab === 'tandas' ? 'bg-rose-600 text-white font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center">
                <i class="fa-solid fa-bowl-rice"></i>
                <span>1. PREPARAR</span>
            </button>

            <button type="button" @click="activeTab = 'armado'; history.replaceState(null, '', '?tab=armado')"
                :class="activeTab === 'armado' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center">
                <i class="fa-solid fa-cookie"></i>
                <span>2. ARMAR</span>
            </button>

            <button type="button" @click="activeTab = 'hornear'; history.replaceState(null, '', '?tab=hornear')"
                :class="activeTab === 'hornear' ? 'bg-emerald-600 text-white font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-2 sm:px-4 py-2.5 rounded-xl text-[10px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center">
                <i class="fa-solid fa-fire"></i><span>3. HORNEAR</span>
            </button>

            <button type="button" @click="activeTab = 'historial'; history.replaceState(null, '', '?tab=historial')"
                :class="activeTab === 'historial' ? 'bg-slate-800 text-white font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>HISTORIAL</span>
            </button>
        </div>

        <!-- ============================================================== -->
        <!-- PESTAÑA 1: 1. PREPARAR (SIN FORMULARIO ABIERTO)                -->
        <!-- ============================================================== -->
        <div x-show="activeTab === 'tandas'" x-cloak class="space-y-4" x-data="{ adjustingId: null, nuevoStock: '', stockAjuste: {}, gramajeOpen: {{ $errors->any() && old('_modal') === 'gramaje' ? 'true' : 'false' }} }">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                        <i class="fa-solid fa-bowl-rice text-rose-500"></i> MASAS Y JIGOTES DISPONIBLES
                    </h1>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase">
                        LISTOS PARA ARMAR SALTEÑAS
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 items-stretch">
                    <button type="button" @click="gramajeOpen = true" class="px-3 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-black text-[10px] uppercase">Agregar gramaje</button>
                    <button type="button" @click="$dispatch('abrir-modal-preparar')"
                        class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-1.5 shrink-0">
                        <i class="fa-solid fa-plus"></i> PREPARAR
                    </button>
                </div>
            </div>

            <div x-show="gramajeOpen" x-cloak @keydown.escape.window="gramajeOpen = false" class="fixed inset-0 z-[10000] flex items-center justify-center p-3 bg-slate-950/75 backdrop-blur-sm">
                <div @click.away="gramajeOpen = false" class="w-full max-w-sm rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-5">
                    <form action="{{ route('produccion.gramajes.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="gramaje">
                        @if($errors->any() && old('_modal') === 'gramaje')<div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>@endif
                        <div class="flex items-center justify-between"><h2 class="text-sm font-black uppercase">Agregar gramaje de tapa</h2><button type="button" @click="gramajeOpen = false" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button></div>
                        <label class="block text-xs font-bold uppercase text-slate-500">Tamaño en gramos<input type="number" name="gramos" min="1" max="200" step="1" required value="{{ old('gramos') }}" placeholder="50" class="mt-1 w-full rounded-lg border bg-slate-50 dark:bg-slate-950 px-3 py-2 font-bold"></label>
                        <div class="flex justify-end gap-2"><button type="button" @click="gramajeOpen = false" class="rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold uppercase text-slate-600">Cancelar</button><button class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-black uppercase text-slate-950">Agregar</button></div>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Bloque A: MASAS DISPONIBLES -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-4 py-3 bg-amber-50/70 dark:bg-amber-950/20 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h2 class="text-xs font-black text-amber-800 dark:text-amber-400 uppercase tracking-wider flex items-center gap-2">
                            🥟 MASAS DISPONIBLES
                        </h2>
                        <span class="text-[10px] font-black text-slate-500 uppercase">{{ number_format((float)$totalTapasStock, 0) }} UDS.</span>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($masas as $prep)
                            <div class="p-4 space-y-2 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-black text-slate-900 dark:text-white text-sm uppercase block">
                                            {{ strtoupper($prep->nombre) }}
                                        </span>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase">
                                            RECETA BASE: {{ (float)$prep->rinde_cantidad }} · COSTO: BS. {{ number_format($prep->costoEnFecha(), 3) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="flex flex-wrap justify-end gap-x-2 text-xs font-black text-emerald-600 dark:text-emerald-400">
                                            @foreach($gramajesTapa as $gramaje)
                                                @php($stockTapa = $prep->tapasStock->firstWhere('gramaje_id', $gramaje->id))
                                                <span>{{ (float)$gramaje->gramos }} g: {{ number_format((float)($stockTapa->stock ?? 0), 0) }}</span>
                                            @endforeach
                                        </div>
                                        <button type="button"
                                            @click="adjustingId = (adjustingId === {{ $prep->id }} ? null : {{ $prep->id }}); stockAjuste = {{ json_encode($prep->tapasStock->mapWithKeys(fn($st)=>[$st->gramaje_id=>(float)$st->stock])) }}"
                                            class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-amber-500 transition-all text-xs"
                                            title="Ajustar stock manualmente">
                                            <i class="fa-solid fa-sliders"></i>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="adjustingId === {{ $prep->id }}" x-cloak @keydown.escape.window="adjustingId = null" class="fixed inset-0 z-[10000] flex items-center justify-center p-3 bg-slate-950/75 backdrop-blur-sm">
                                    <div @click.away="adjustingId = null" class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-5">
                                    <form action="{{ route('produccion.ajuste', $prep->id) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <div class="flex items-center justify-between"><h2 class="text-sm font-black uppercase">Ajustar tapas: {{ $prep->nombre }}</h2><button type="button" @click="adjustingId = null" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button></div>
                                        <div class="flex flex-wrap items-center gap-2">
                                        @foreach($gramajesTapa as $gramaje)
                                            <label class="text-[10px]">{{ (float)$gramaje->gramos }} g <input type="number" step="1" min="0" name="stock[{{ $gramaje->id }}]" x-model.number="stockAjuste[{{ $gramaje->id }}]" required class="w-16 bg-white border rounded px-1 py-1 text-xs"></label>
                                        @endforeach

                                        </div>
                                        <div class="flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 font-black text-xs uppercase">Guardar ajuste</button></div>
                                    </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 font-bold uppercase text-xs">
                                NO HAY MASAS CREADAS EN RECETAS.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Bloque B: JIGOTES DISPONIBLES -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-4 py-3 bg-rose-50/70 dark:bg-rose-950/20 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h2 class="text-xs font-black text-rose-700 dark:text-rose-400 uppercase tracking-wider flex items-center gap-2">
                            🥣 JIGOTES DISPONIBLES
                        </h2>
                        <span class="text-[10px] font-black text-slate-500 uppercase">~{{ number_format((float)$totalJigoteStock, 0) }} UDS.</span>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($jigotes as $prep)
                            <div class="p-4 space-y-2 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-black text-slate-900 dark:text-white text-sm uppercase block">
                                            {{ strtoupper($prep->nombre) }}
                                        </span>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase">
                                            RECETA BASE: ~{{ (float)$prep->rinde_cantidad }} · COSTO: BS. {{ number_format($prep->costoEnFecha(), 3) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-base font-black {{ $prep->stock > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' }} mr-1">
                                            ~{{ number_format((float)$prep->stock, 0) }}
                                        </span>
                                        @if((float)$prep->stock > 0)
                                            <button type="button" @click="adjustingId = {{ $prep->id }}; nuevoStock = '0'" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-rose-100 dark:hover:bg-rose-950/50 text-slate-500 hover:text-rose-600 text-[10px] font-black uppercase" title="Abrir ajuste para poner el stock en cero">0</button>
                                        @endif
                                        <button type="button"
                                            @click="adjustingId = (adjustingId === {{ $prep->id }} ? null : {{ $prep->id }}); nuevoStock = '{{ (float)$prep->stock }}'"
                                            class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-amber-500 transition-all text-xs"
                                            title="Ajustar stock manualmente">
                                            <i class="fa-solid fa-sliders"></i>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="adjustingId === {{ $prep->id }}" x-cloak @keydown.escape.window="adjustingId = null" class="fixed inset-0 z-[10000] flex items-center justify-center p-3 bg-slate-950/75 backdrop-blur-sm">
                                    <div @click.away="adjustingId = null" class="w-full max-w-sm rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-5">
                                    <form action="{{ route('produccion.ajuste', $prep->id) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <div class="flex items-center justify-between"><h2 class="text-sm font-black uppercase">Ajustar jigote: {{ $prep->nombre }}</h2><button type="button" @click="adjustingId = null" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button></div>
                                        <input type="number" step="any" min="0" name="nuevo_stock" x-model="nuevoStock" required
                                            @focus="$event.target.select()" @click="$event.target.select()"
                                            class="w-24 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-xs font-black text-slate-900 dark:text-white">
                                        <div class="flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 font-black text-xs uppercase">Guardar ajuste</button></div>
                                    </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 font-bold uppercase text-xs">
                                NO HAY JIGOTES CREADOS EN RECETAS.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- PESTAÑA 2: 2. ARMAR — SALTEÑAS CRUDAS (SIN FORMULARIO ABIERTO) -->
        <!-- ============================================================== -->
        <div x-show="activeTab === 'armado'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                        <i class="fa-solid fa-cookie text-amber-500"></i> SALTEÑAS CRUDAS (ARMADAS)
                    </h1>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase">
                        EN REFRIGERADOR — LISTAS PARA HORNEAR
                    </p>
                </div>
                <button type="button" @click="$dispatch('abrir-modal-armar')"
                    class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-plus"></i> ARMAR
                </button>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($variantes as $v)
                        <div class="p-4 flex items-center justify-between gap-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <div>
                                <span class="font-black text-slate-900 dark:text-white text-sm uppercase flex items-center gap-2">
                                    🥟 {{ strtoupper($v->nombre) }}
                                </span>
                                <span class="text-[10px] font-bold text-slate-400 uppercase block mt-0.5">
                                    PRECIO: BS. {{ number_format($v->precio_venta, 2) }}
                                </span>
                            </div>

                            <div class="text-right">
                                <span class="text-[9px] font-black text-slate-400 uppercase block">CRUDAS DISPONIBLES</span>
                                <span class="text-lg font-black {{ $v->stock_armadas > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                    {{ number_format((float)$v->stock_armadas, 0) }} <span class="text-xs">UDS.</span>
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 font-bold uppercase text-xs">
                            NO HAY SALTEÑAS REGISTRADAS EN RECETAS.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- PESTAÑA 3: HISTORIAL CON ANULACIÓN DE ERRORES                  -->
        <!-- ============================================================== -->
        <div x-show="activeTab === 'hornear'" x-cloak class="space-y-5">
            <div x-data="{ horneadoOpen: {{ $errors->any() && old('_modal') === 'hornear' ? 'true' : 'false' }}, varianteId: '{{ old('variante_id') }}', cantidadEntrada: {{ (int)old('cantidad_entrada', 0) }}, buenas: {{ (int)old('cantidad_buenas', 0) }}, malas: {{ (int)old('cantidad_malas', 0) }}, stocks: @js($variantes->mapWithKeys(fn($v) => [(string)$v->id => (int)$v->stock_armadas])) }" @keydown.escape.window="horneadoOpen = false">
            <section class="bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-900/50 rounded-xl p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-black uppercase mb-1"><i class="fa-solid fa-fire text-emerald-500 mr-2"></i>Registrar horneado</h2>
                        <p class="text-xs text-slate-500">Las buenas pasan a stock de horneadas; las malas se descuentan y las que vuelven siguen crudas.</p>
                    </div>
                    <button type="button" @click="horneadoOpen = true" class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-black uppercase text-white">Registrar</button>
                </div>
            </section>
                <div x-show="horneadoOpen" x-cloak class="fixed inset-0 z-[10000] flex items-center justify-center p-3 bg-slate-950/75 backdrop-blur-sm">
                    <div @click.away="horneadoOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl">
                <form action="{{ route('produccion.horneado.store') }}" method="POST" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="hornear">
                    <input type="hidden" name="fecha" value="{{ \Carbon\Carbon::now('America/La_Paz')->format('Y-m-d') }}">
                    <div class="flex items-center justify-between"><h2 class="text-sm font-black uppercase"><i class="fa-solid fa-fire text-emerald-500 mr-2"></i>Registrar horneado</h2><button type="button" @click="horneadoOpen = false" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button></div>
                    @if($errors->any() && old('_modal') === 'hornear')<div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>@endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                    <label class="text-[10px] uppercase font-black text-slate-500 lg:col-span-2">Saltena
                        <select name="variante_id" x-model="varianteId" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-xs font-bold">
                            <option value="">Seleccionar...</option>
                            @foreach($variantes as $v)<option value="{{ $v->id }}">{{ $v->nombre }} - {{ number_format((float)$v->stock_armadas,0) }} crudas</option>@endforeach
                        </select>
                    </label>
                    <label class="text-[10px] uppercase font-black text-slate-500">Entraron
                        <input type="number" name="cantidad_entrada" min="1" step="1" x-model.number="cantidadEntrada" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-sm font-black">
                    </label>
                    <label class="text-[10px] uppercase font-black text-emerald-600">Buenas
                        <input type="number" name="cantidad_buenas" min="0" step="1" x-model.number="buenas" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-sm font-black">
                    </label>
                    <label class="text-[10px] uppercase font-black text-rose-600">Malas
                        <input type="number" name="cantidad_malas" min="0" step="1" x-model.number="malas" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-sm font-black">
                    </label>
                    <label class="text-[10px] uppercase font-black text-slate-500 lg:col-span-2">Observacion
                        <input type="text" name="observaciones" maxlength="500" class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-xs">
                    </label>
                    </div>
                    <p class="text-[10px] font-bold text-slate-500">La diferencia entre entraron, buenas y malas queda registrada como devuelta cruda.</p>
                    <p x-show="varianteId && cantidadEntrada > (stocks[varianteId] || 0)" x-cloak role="alert" class="text-xs font-bold text-rose-600">No alcanza el stock crudo. Disponible: <span x-text="stocks[varianteId] || 0"></span>.</p>
                    <p x-show="buenas + malas > cantidadEntrada" x-cloak role="alert" class="text-xs font-bold text-rose-600">Buenas y malas no pueden superar lo que entró al horno.</p>
                    <div class="flex justify-end gap-2"><button type="button" @click="horneadoOpen = false" class="rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold uppercase text-slate-600">Cancelar</button><button type="submit" :disabled="(varianteId && cantidadEntrada > (stocks[varianteId] || 0)) || buenas + malas > cantidadEntrada" :class="(varianteId && cantidadEntrada > (stocks[varianteId] || 0)) || buenas + malas > cantidadEntrada ? 'opacity-50 cursor-not-allowed' : ''" class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-black uppercase text-white">Registrar horneado</button></div>
                </form>
                    </div>
                </div>
            </div>
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 text-xs font-black uppercase">Ultimos horneados</div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($historialHorneados as $horneado)
                        <div class="p-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div><span class="font-black uppercase">{{ $horneado->variante->nombre ?? 'Saltena' }}</span><span class="block text-[10px] text-slate-500">{{ $horneado->fecha->format('d/m/Y') }} - entraron {{ $horneado->cantidad_entrada }} - {{ $horneado->observaciones }}</span></div>
                            <div class="flex gap-3 font-black"><span class="text-emerald-600">{{ $horneado->cantidad_buenas }} buenas</span><span class="text-rose-600">{{ $horneado->cantidad_malas }} malas</span><span class="text-amber-600">{{ $horneado->cantidad_regresadas_crudas }} crudas</span></div>
                            <form action="{{ route('produccion.horneado.destroy',$horneado->id) }}" method="POST" onsubmit="return confirm('Anular este horneado y devolver las unidades a crudas?')">@csrf @method('DELETE')<button class="text-slate-400 hover:text-rose-600" title="Anular horneado"><i class="fa-solid fa-trash-can"></i></button></form>
                        </div>
                    @empty<div class="p-5 text-center text-xs font-bold uppercase text-slate-400">Sin horneados registrados.</div>@endforelse
                </div>
            </section>
        </div>

        <div x-show="activeTab === 'historial'" x-cloak class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Historial de Preparaciones -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-bowl-rice text-rose-500"></i> ÚLTIMAS PREPARACIONES
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-[9px] font-black text-slate-400 uppercase">
                                <tr>
                                    <th class="py-2 px-3">FECHA</th>
                                    <th class="py-2 px-3">PREPARACIÓN</th>
                                    <th class="py-2 px-3 text-right">PRODUCIDO</th>
                                    <th class="py-2 px-2 text-center"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($historialTandas as $ht)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                        <td class="py-2.5 px-3 font-bold text-slate-500 whitespace-nowrap">{{ $ht->fecha->format('d/m/Y') }}</td>
                                        <td class="py-2.5 px-3">
                                            <span class="font-black text-slate-900 dark:text-white uppercase block">{{ $ht->preparacion->nombre ?? '—' }}</span>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase">
                                                {{ rtrim(rtrim(number_format((float)$ht->tandas, 2), '0'), '.') }}× RECETA
                                                @if($ht->observaciones) · {{ $ht->observaciones }} @endif
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-black text-rose-600 dark:text-rose-400 whitespace-nowrap">
                                            @if(strtolower($ht->preparacion->tipo ?? 'masa') === 'masa')
                                                @foreach($ht->tapas as $salida)
                                                    @if(!$loop->first) / @endif +{{ number_format((float)$salida->cantidad, 0) }} de {{ (float)$salida->gramaje->gramos }} g
                                                @endforeach
                                            @else
                                                +{{ number_format((float)$ht->cantidad_producida, 0) }}
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-2 text-center">
                                            <form action="{{ route('produccion.tanda.destroy', $ht->id) }}" method="POST" class="inline"
                                                onsubmit="return confirm('¿Anular esta preparación? Se devolverán los insumos al almacén y se revertirá el stock.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 text-xs" title="Anular y devolver stock">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="p-6 text-center text-slate-400 font-bold uppercase text-xs">SIN PREPARACIONES REGISTRADAS.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Historial de Armados -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-cookie text-amber-500"></i> ÚLTIMOS ARMADOS (CRUDAS)
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-[9px] font-black text-slate-400 uppercase">
                                <tr>
                                    <th class="py-2 px-3">FECHA</th>
                                    <th class="py-2 px-3">SALTEÑA Y COMPONENTES</th>
                                    <th class="py-2 px-3 text-right">ARMADAS</th>
                                    <th class="py-2 px-2 text-center"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($historialArmados as $ha)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                        <td class="py-2.5 px-3 font-bold text-slate-500 whitespace-nowrap">{{ $ha->fecha->format('d/m/Y') }}</td>
                                        <td class="py-2.5 px-3">
                                            <span class="font-black text-slate-900 dark:text-white uppercase block">{{ $ha->variante->nombre ?? '—' }}</span>
                                            <div class="text-[9px] font-bold text-slate-400 uppercase space-y-0.5 mt-0.5">
                                                @if($ha->tapaPreparacion)
                                                    <span class="block">
                                                        🥟 {{ $ha->tapaPreparacion->nombre }}: {{ number_format((float)$ha->tapas_usadas, 0) }}
                                                        @if((float)$ha->merma_tapas > 0)
                                                            <span class="text-rose-500">(MERMA: {{ number_format((float)$ha->merma_tapas, 0) }})</span>
                                                        @endif
                                                    </span>
                                                @endif
                                                @if($ha->jigotePreparacion)
                                                    <span class="block text-rose-500">🥣 {{ $ha->jigotePreparacion->nombre }}: ~{{ number_format((float)$ha->jigote_porciones_usadas, 0) }}</span>
                                                @endif
                                                @if(!empty($ha->insumos_descontados_json))
                                                    <span class="block text-amber-600 dark:text-amber-400">
                                                        📦 {{ collect($ha->insumos_descontados_json)->pluck('nombre')->implode(', ') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-black text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                            +{{ number_format((float)$ha->cantidad_armada, 0) }}
                                        </td>
                                        <td class="py-2.5 px-2 text-center">
                                            <form action="{{ route('produccion.armado.destroy', $ha->id) }}" method="POST" class="inline"
                                                onsubmit="return confirm('¿Anular este armado? Se devolverán masa, jigote e insumos y se restarán las salteñas armadas.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 rounded hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 text-xs" title="Anular y devolver stock">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="p-6 text-center text-slate-400 font-bold uppercase text-xs">SIN ARMADOS REGISTRADOS.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 1: + PREPARAR (MASA O JIGOTE)                            -->
        <!-- ============================================================== -->
        <div x-data="prepararModal()"
            x-init="@if($errors->any() && old('_modal') === 'preparar') open(); selectedPrepId = '{{ old('preparacion_id') }}'; multiplicador = {{ (float)old('tandas', 1) }}; tapasSalida = @js(old('tapas', [])); cantidadProducida = {{ (float)old('cantidad_producida', 30) }}; onPrepChange(); @endif"
            @abrir-modal-preparar.window="open()"
            @keydown.escape.window="close()"
            x-show="isOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="close()"
                class="w-full max-w-lg max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-rose-400 uppercase flex items-center gap-2">
                        <i class="fa-solid fa-bowl-rice text-rose-500"></i> REGISTRAR PREPARACIÓN
                    </h2>
                    <button type="button" @click="close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-4">
                    @if($preparaciones->isEmpty())
                        <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs font-bold uppercase space-y-2">
                            <p>AÚN NO TIENES RECETAS DE MASAS O JIGOTES.</p>
                            <a href="{{ route('productos.index', ['tab' => 'preparaciones']) }}"
                                class="inline-block px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 font-black text-xs uppercase">+ CREAR EN RECETAS</a>
                        </div>
                    @else
                        <form action="{{ route('produccion.tanda.store') }}" method="POST" class="space-y-4">
                            @csrf
                            <input type="hidden" name="_modal" value="preparar">
                            @if($errors->any() && old('_modal') === 'preparar')<div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>@endif
                            <input type="hidden" name="fecha" value="{{ \Carbon\Carbon::now('America/La_Paz')->format('Y-m-d') }}">

                            <!-- Fecha Hoy -->
                            <div class="flex items-center justify-between bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-black text-slate-700 dark:text-slate-200 uppercase">
                                <span><i class="fa-solid fa-calendar-day text-rose-500 mr-1.5"></i> FECHA</span>
                                <span>{{ \Carbon\Carbon::now('America/La_Paz')->format('d/m/Y') }} (HOY)</span>
                            </div>

                            <!-- Selector agrupado en MASAS y JIGOTES -->
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                    RECETA (MASA O JIGOTE) <span class="text-amber-500">*</span>
                                </label>
                                <select name="preparacion_id" x-model="selectedPrepId" @change="onPrepChange()" required
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-rose-500 focus:outline-none">
                                    <option value="">SELECCIONAR...</option>
                                    @if($masas->isNotEmpty())
                                        <optgroup label="🥟 MASAS">
                                            @foreach($masas as $m)
                                                <option value="{{ $m->id }}">{{ strtoupper($m->nombre) }} (BASE: {{ (float)$m->rinde_cantidad }})</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if($jigotes->isNotEmpty())
                                        <optgroup label="🥣 JIGOTES">
                                            @foreach($jigotes as $j)
                                                <option value="{{ $j->id }}">{{ strtoupper($j->nombre) }} (BASE: ~{{ (float)$j->rinde_cantidad }})</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>

                            <!-- Proporción de receta (½, 1×, 2×, 3× o libre) + Cantidad Producida -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                    <label class="block text-[10px] font-black uppercase text-slate-500">PROPORCIÓN DE RECETA</label>
                                    <div class="grid grid-cols-4 gap-1">
                                        <button type="button" @click="setMultiplicador(0.5)" :class="multiplicador == 0.5 ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700'" class="py-1 rounded text-[11px] font-black">½</button>
                                        <button type="button" @click="setMultiplicador(1)" :class="multiplicador == 1 ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700'" class="py-1 rounded text-[11px] font-black">1×</button>
                                        <button type="button" @click="setMultiplicador(2)" :class="multiplicador == 2 ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700'" class="py-1 rounded text-[11px] font-black">2×</button>
                                        <button type="button" @click="setMultiplicador(3)" :class="multiplicador == 3 ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700'" class="py-1 rounded text-[11px] font-black">3×</button>
                                    </div>
                                    <input type="number" step="any" min="0.1" name="tandas" x-model.number="multiplicador" @input="recalcularSugerido()" required
                                        @focus="$event.target.select()" @click="$event.target.select()"
                                        class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900 dark:text-white text-center">
                                </div>

                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2 flex flex-col justify-between">
                                    <label class="block text-[10px] font-black uppercase text-slate-600 dark:text-slate-300">
                                        CANTIDAD PRODUCIDA <span class="text-amber-500">*</span>
                                    </label>
                                    <template x-if="prepSeleccionada()?.tipo === 'masa'"><div class="space-y-2"><p class="text-[10px] text-slate-500" x-text="`Rendimiento orientativo: ${Math.round((prepSeleccionada()?.rinde_cantidad || 0) * multiplicador)} tapas de 45 g. Registra el resultado real por tamano.`"></p><div class="grid grid-cols-2 gap-2"><template x-for="g in gramajesTapa" :key="g.id"><label class="text-[10px] font-black"><span x-text="`TAPAS ${g.gramos} g`"></span><input type="number" step="1" min="0" :name="`tapas[${g.id}]`" x-model.number="tapasSalida[g.id]" class="w-full"></label></template></div></div></template>
                                    <template x-if="prepSeleccionada()?.tipo !== 'masa'"><input type="number" step="any" min="0.5" name="cantidad_producida" x-model.number="cantidadProducida" required
                                        @focus="$event.target.select()" @click="$event.target.select()"
                                        class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-lg font-black text-rose-600 dark:text-rose-400 text-center focus:border-rose-500 focus:outline-none">
                                    </template>
                                </div>
                            </div>

                            <!-- Insumos que se descontarán del almacén -->
                            <div x-show="currentReceta.length > 0" x-cloak class="space-y-1.5">
                                <span class="text-[10px] font-black text-slate-500 uppercase block">
                                    📉 INSUMOS A DESCONTAR DE ALMACÉN:
                                </span>
                                <div class="rounded-lg border border-slate-200 dark:border-slate-800 overflow-hidden">
                                    <table class="w-full text-left text-[11px]">
                                        <thead class="bg-slate-50 dark:bg-slate-950 text-[9px] font-black text-slate-400 uppercase border-b border-slate-200 dark:border-slate-800">
                                            <tr>
                                                <th class="py-1.5 px-2.5">INSUMO</th>
                                                <th class="py-1.5 px-2.5 text-right">DESCUENTA</th>
                                                <th class="py-1.5 px-2.5 text-right">ALMACÉN</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            <template x-for="r in currentReceta" :key="r.insumo_id">
                                                <tr>
                                                    <td class="py-1.5 px-2.5 font-bold text-slate-800 dark:text-slate-200 uppercase">
                                                        <span x-text="r.insumo_nombre"></span>
                                                        <span x-show="r.modo_calculo === 'monto_bs'" x-cloak
                                                            class="block text-[9px] font-bold text-indigo-600 dark:text-indigo-400"
                                                            x-text="`Bs. ${((r.monto_fijo_bs || 0) * (multiplicador || 1)).toFixed(2)} (valor fijo)`"></span>
                                                        <span x-show="r.modo_calculo !== 'monto_bs' && r.unidad_ingresada && r.unidad_ingresada !== r.unidad" x-cloak
                                                            class="block text-[9px] font-bold text-cyan-600 dark:text-cyan-400"
                                                            x-text="`${Math.round((r.cantidad_ingresada || 0) * (multiplicador || 1) * 1000) / 1000} ${r.unidad_ingresada}`"></span>
                                                        <span x-show="r.modo_calculo !== 'monto_bs' && (r.rendimiento_porcentaje || 100) < 100" x-cloak
                                                            class="block text-[9px] font-bold text-amber-600 dark:text-amber-400"
                                                            x-text="`${formatCant(r.cantidad_base * (multiplicador || 1), r.unidad)} neto (${r.rendimiento_porcentaje}% útil)`"></span>
                                                    </td>
                                                    <td class="py-1.5 px-2.5 text-right font-black text-rose-600 dark:text-rose-400"
                                                        x-text="r.modo_calculo === 'monto_bs' && (r.cantidad_bruta_base || 0) <= 0 ? 'SIN PRECIO' : formatCant((r.cantidad_bruta_base || r.cantidad_base) * (multiplicador || 1), r.unidad)"></td>
                                                    <td class="py-1.5 px-2.5 text-right font-bold"
                                                        :class="r.stock_disponible < ((r.cantidad_bruta_base || r.cantidad_base) * (multiplicador || 1)) ? 'text-rose-500' : 'text-slate-400'"
                                                        x-text="formatCant(r.stock_disponible, r.unidad)"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">NOTA (OPCIONAL)</label>
                                <input type="text" name="observaciones" placeholder="EJ. MASA PARA TURNO MAÑANA"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-800 dark:text-white uppercase">
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="close()" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                                    CANCELAR
                                </button>
                                <div x-show="insumosFaltantes().length > 0" x-cloak class="w-full rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 p-3 text-[11px] font-bold text-rose-700 dark:text-rose-300" role="alert">
                                    <span x-text="mensajeFaltantes()"></span>
                                </div>
                                <button type="submit" :disabled="formBloqueado()" :class="formBloqueado() ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs uppercase shadow-sm flex items-center gap-1.5">
                                    <i class="fa-solid fa-check"></i> CONFIRMAR PREPARACIÓN
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL 2: + ARMAR SALTEÑAS CRUDAS                               -->
        <!-- ============================================================== -->
        <div x-data="armarModal()"
            x-init="@if($errors->any() && old('_modal') === 'armar') open(); selectedVarId = '{{ old('variante_id') }}'; cantidadArmada = {{ (float)old('cantidad_armada', 30) }}; onVarianteChange(); tapasUsadas = {{ (float)old('tapas_usadas', 30) }}; jigoteUsado = {{ (float)old('jigote_porciones_usadas', 30) }}; insumosMarcados = @js(array_map('strval', (array)old('insumos_directos', []))); terminarOlla = {{ old('terminar_olla') ? 'true' : 'false' }}; @endif"
            @abrir-modal-armar.window="open()"
            @keydown.escape.window="close()"
            x-show="isOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="close()"
                class="w-full max-w-lg max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-amber-400 uppercase flex items-center gap-2">
                        <i class="fa-solid fa-cookie text-amber-500"></i> ARMAR SALTEÑAS (CRUDAS)
                    </h2>
                    <button type="button" @click="close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-4">
                    <form action="{{ route('produccion.armado.store') }}" method="POST" class="space-y-4" @submit="if (armadoBloqueado()) $event.preventDefault()">
                        @csrf
                        <input type="hidden" name="_modal" value="armar">
                        @if($errors->any() && old('_modal') === 'armar')<div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>@endif
                        <input type="hidden" name="fecha" value="{{ \Carbon\Carbon::now('America/La_Paz')->format('Y-m-d') }}">

                        <!-- Fecha Hoy -->
                        <div class="flex items-center justify-between bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-black text-slate-700 dark:text-slate-200 uppercase">
                            <span><i class="fa-solid fa-calendar-day text-amber-500 mr-1.5"></i> FECHA</span>
                            <span>{{ \Carbon\Carbon::now('America/La_Paz')->format('d/m/Y') }} (HOY)</span>
                        </div>

                        <!-- Salteña y Cantidad Armada -->
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-7">
                                <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                    SALTEÑA <span class="text-amber-500">*</span>
                                </label>
                                <select name="variante_id" x-model="selectedVarId" @change="onVarianteChange()" required
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-amber-500 focus:outline-none">
                                    <option value="">SELECCIONAR...</option>
                                    <template x-for="v in variantesList" :key="v.id">
                                        <option :value="String(v.id)" x-text="`${v.nombre.toUpperCase()} (${v.stock_armadas})`"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="col-span-5">
                                <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                    CANTIDAD <span class="text-amber-500">*</span>
                                </label>
                                <input type="number" step="1" min="1" name="cantidad_armada" x-model.number="cantidadArmada" @input="syncCantidades()" required
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm font-black text-amber-600 dark:text-amber-400 text-center focus:border-amber-500 focus:outline-none">
                            </div>
                        </div>

                        <!-- 1. MASA (SOLO MASAS) -->
                        <div class="p-3 rounded-xl bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/50 space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-[11px] font-black uppercase text-amber-700 dark:text-amber-400">
                                    🥟 1. MASA UTILIZADA
                                </label>
                                <span x-show="selectedTapaId && tapasUsadas > cantidadArmada" x-cloak
                                    class="text-[9px] font-black px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 uppercase">
                                    MERMA: <span x-text="tapasUsadas - cantidadArmada"></span>
                                </span>
                            </div>
                            <input type="hidden" name="tapa_preparacion_id" :value="selectedTapaId">
                            <div class="rounded-lg bg-white dark:bg-slate-900 border p-2 text-xs font-bold" x-text="resumenMasa()"></div>
                            <input type="number" step="1" min="0" name="tapas_usadas" x-model.number="tapasUsadas" placeholder="Tapas usadas (incluye merma)"
                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-1.5 text-xs font-black text-center">
                            <p x-show="excedeStockMasa()" x-cloak class="text-[10px] font-bold text-rose-600 uppercase">
                                ⚠️ Estás descontando más masa de la registrada (<span x-text="stockMasaSeleccionada()"></span> disponibles).
                            </p>
                        </div>

                        <!-- 2. JIGOTE (SOLO JIGOTES) -->
                        <div class="p-3 rounded-xl bg-rose-50/50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/50 space-y-2">
                            <label class="block text-[11px] font-black uppercase text-rose-700 dark:text-rose-400">
                                🥣 2. JIGOTE UTILIZADO
                            </label>
                            <input type="hidden" name="jigote_preparacion_id" :value="selectedJigoteId">
                            <div class="rounded-lg bg-white dark:bg-slate-900 border p-2 text-xs font-bold" x-text="resumenJigote()"></div>
                            <div class="grid grid-cols-12 gap-2">
                                <div class="col-span-8 text-[10px] text-slate-500 uppercase" x-show="selectedJigoteId">Porciones segun receta por cantidad armada</div>
                                <div class="col-span-4">
                                    <input type="number" step="any" min="0" name="jigote_porciones_usadas" x-model.number="jigoteUsado" placeholder="Cant."
                                        @focus="$event.target.select()" @click="$event.target.select()"
                                        class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-1.5 text-xs font-black text-slate-900 dark:text-white text-center">
                                </div>
                            </div>
                            <label x-show="selectedJigoteId" x-cloak class="flex items-center gap-2 text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase cursor-pointer">
                                <input type="checkbox" name="terminar_olla" value="1" x-model="terminarOlla" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                <span>SE ACABÓ LA OLLA (DEJAR STOCK DE ESTE JIGOTE EN 0)</span>
                            </label>
                        </div>

                        <!-- 3. INSUMOS DIRECTOS OPCIONALES (EJ. HUEVO, ACEITUNA, PASA) -->
                        <div x-show="insumosDirectosActuales().length > 0" x-cloak
                            class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                            <span class="text-[10px] font-black uppercase text-slate-600 dark:text-slate-300 block">
                                📦 3. INSUMOS DIRECTOS AL ARMAR (DESMARCA SI NO SE USARON)
                            </span>
                            <div class="space-y-1.5">
                                <template x-for="ins in insumosDirectosActuales()" :key="ins.insumo_id">
                                    <label class="flex items-center justify-between gap-2 p-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs cursor-pointer">
                                        <span class="flex items-center gap-2 font-bold text-slate-800 dark:text-slate-200 uppercase">
                                            <input type="checkbox" name="insumos_directos[]" :value="String(ins.insumo_id)" x-model="insumosMarcados"
                                                class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                                            <span x-text="ins.nombre"></span>
                                        </span>
                                        <span class="font-black text-amber-600 dark:text-amber-400"
                                            x-text="formatCant((ins.cantidad_bruta_por_saltena || ins.cantidad_por_saltena) * (cantidadArmada || 0), ins.unidad)"></span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">NOTA (OPCIONAL)</label>
                            <input type="text" name="observaciones" placeholder="EJ. BANDEJA 1 Y 2"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-800 dark:text-white uppercase">
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="close()" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                                CANCELAR
                            </button>
                            <div x-show="insumosDirectosFaltantes().length > 0 || excedeStockMasa() || excedeStockJigote() || componentesArmadoFaltantes().length > 0" x-cloak class="w-full rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 p-3 text-[11px] font-bold text-rose-700 dark:text-rose-300" role="alert">
                                <span x-text="mensajeStockArmado()"></span>
                            </div>
                            <button type="submit" :disabled="armadoBloqueado()" :class="armadoBloqueado() ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase shadow-sm flex items-center gap-1.5">
                                <i class="fa-solid fa-check"></i> CONFIRMAR ARMADO
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
@endsection

@section('scripts')
    <script>
        function formatCantidadLegible(cant, unidad) {
            const val = parseFloat(cant) || 0;
            const u = (unidad || '').toLowerCase();
            const pesoKg = { kg: 1, g: 0.001, libra: 0.5, cuartilla: 2.875, arroba: 11.5, quintal: 46 };
            if (pesoKg[u] !== undefined) {
                const kg = val * pesoKg[u];
                if (kg > 0 && kg < 1) {
                    return `${Math.round(kg * 1000 * 100) / 100} G`;
                }
                return `${Math.round(kg * 1000) / 1000} KG`;
            }
            if ((u === 'litro' || u === 'l') && val > 0 && val < 1) {
                return `${Math.round(val * 1000 * 100) / 100} ML`;
            }
            const clean = Math.round(val * 10000) / 10000;
            return `${clean} ${u.toUpperCase()}`;
        }

        function cocinaManager(config) {
            return {
                activeTab: config.activeTab || 'tandas',
                preparacionesList: config.preparaciones || [],
                gramajesTapa: config.gramajes || [],
                variantesList: config.variantes || [],
                formatCant: formatCantidadLegible,
            };
        }

        function prepararModal() {
            return {
                isOpen: false,
                selectedPrepId: '',
                multiplicador: 1,
                cantidadProducida: 30,
                tapasSalida: {},
                currentReceta: [],
                open() {
                    this.selectedPrepId = '';
                    this.multiplicador = 1;
                    this.cantidadProducida = 30; this.tapasSalida = {};
                    this.currentReceta = [];
                    this.isOpen = true;
                },
                close() {
                    this.isOpen = false;
                },
                prepSeleccionada() { return this.preparacionesList.find(p => String(p.id) === String(this.selectedPrepId)); },
                onPrepChange() {
                    const prep = this.preparacionesList.find(p => String(p.id) === String(this.selectedPrepId));
                    if (prep) {
                        this.currentReceta = prep.receta || [];
                        this.recalcularSugerido();
                    } else {
                        this.currentReceta = [];
                    }
                },
                setMultiplicador(m) {
                    this.multiplicador = m;
                    this.recalcularSugerido();
                },
                recalcularSugerido() {
                    const prep = this.preparacionesList.find(p => String(p.id) === String(this.selectedPrepId));
                    if (prep) {
                        const base = parseFloat(prep.rinde_cantidad) || 0;
                        const mult = parseFloat(this.multiplicador) || 1;
                        this.cantidadProducida = Math.round(base * mult * 10) / 10;
                    }
                },
                insumosFaltantes() {
                    const mult = parseFloat(this.multiplicador) || 1;
                    return this.currentReceta.filter(r => ((parseFloat(r.cantidad_bruta_base ?? r.cantidad_base) || 0) * mult) > ((parseFloat(r.stock_disponible) || 0) + 0.000001));
                },
                mensajeFaltantes() {
                    return this.insumosFaltantes().map(r => `${r.insumo_nombre}: necesitas ${formatCantidadLegible((parseFloat(r.cantidad_bruta_base ?? r.cantidad_base) || 0) * (parseFloat(this.multiplicador) || 1), r.unidad)} y hay ${formatCantidadLegible(r.stock_disponible, r.unidad)}`).join(' · ');
                },
                formBloqueado() {
                    const prep = this.prepSeleccionada();
                    if (!prep || this.insumosFaltantes().length > 0) return true;
                    if (prep.tipo === 'masa') return Object.values(this.tapasSalida || {}).reduce((n, value) => n + (parseInt(value, 10) || 0), 0) < 1;
                    return (parseFloat(this.cantidadProducida) || 0) <= 0;
                }
            };
        }

        function armarModal() {
            return {
                isOpen: false,
                selectedVarId: '',
                cantidadArmada: 30,
                selectedTapaId: '',
                tapasUsadas: 30,
                selectedJigoteId: '',
                jigoteUsado: 30,
                terminarOlla: false,
                insumosMarcados: [],
                open() {
                    this.selectedVarId = '';
                    this.cantidadArmada = 30;
                    this.selectedTapaId = '';
                    this.tapasUsadas = 30;
                    this.selectedJigoteId = '';
                    this.jigoteUsado = 30;
                    this.terminarOlla = false;
                    this.insumosMarcados = [];
                    this.isOpen = true;
                },
                close() {
                    this.isOpen = false;
                },
                masasOnly() {
                    return this.preparacionesList.filter(p => p.tipo === 'masa');
                },
                jigotesOnly() {
                    return this.preparacionesList.filter(p => p.tipo === 'jigote');
                },
                insumosDirectosActuales() {
                    const v = this.variantesList.find(item => String(item.id) === String(this.selectedVarId));
                    return v ? (v.insumos_directos || []) : [];
                },
                onVarianteChange() {
                    const v = this.variantesList.find(item => String(item.id) === String(this.selectedVarId));
                    this.selectedTapaId = v?.tapa_preparacion_id ? String(v.tapa_preparacion_id) : '';
                    this.selectedJigoteId = v?.jigote_preparacion_id ? String(v.jigote_preparacion_id) : '';
                    this.insumosMarcados = this.insumosDirectosActuales().map(i => String(i.insumo_id));
                    this.syncCantidades();
                },
                masaSeleccionada() { return this.variantesList.find(v => String(v.id) === String(this.selectedVarId)); },
                resumenMasa() { const v=this.masaSeleccionada(); return v?.tapa_preparacion_id ? `${v.tapa_nombre} - tapa ${v.gramos_tapa} g - disponibles: ${v.stock_tapas_disponible}` : 'Esta variante no tiene masa vinculada en su receta.'; },
                resumenJigote() { const v=this.masaSeleccionada(); return v?.jigote_preparacion_id ? `${v.jigote_nombre} - disponibles: ${v.jigote_stock_disponible}` : 'Esta variante no tiene jigote vinculado en su receta.'; },
                syncCantidades() {
                    const cant = parseFloat(this.cantidadArmada) || 0; const v=this.masaSeleccionada();
                    this.tapasUsadas = cant * (parseFloat(v?.tapas_por_saltena) || 1);
                    this.jigoteUsado = cant * (parseFloat(v?.jigote_por_saltena) || 1);
                },
                stockMasaSeleccionada() {
                    const m = this.masasOnly().find(p => String(p.id) === String(this.selectedTapaId));
                    const v = this.masaSeleccionada(); return v ? (parseFloat(v.stock_tapas_disponible) || 0) : 0;
                },
                excedeStockMasa() {
                    if (!this.selectedTapaId) return false;
                    return (parseFloat(this.tapasUsadas) || 0) > this.stockMasaSeleccionada();
                },
                excedeStockJigote() {
                    const v = this.masaSeleccionada();
                    return !!v?.jigote_preparacion_id && !this.terminarOlla && (parseFloat(this.jigoteUsado) || 0) > (parseFloat(v.jigote_stock_disponible) || 0);
                },
                componentesArmadoFaltantes() {
                    const v = this.masaSeleccionada();
                    if (!v) return [];
                    const faltantes = [];
                    if (!v.tapa_preparacion_id) faltantes.push('masa');
                    if (!v.jigote_preparacion_id) faltantes.push('jigote');
                    return faltantes;
                },
                insumosDirectosFaltantes() {
                    const cantidad = parseFloat(this.cantidadArmada) || 0;
                    return this.insumosDirectosActuales().filter(ins => this.insumosMarcados.includes(String(ins.insumo_id)) && ((parseFloat(ins.cantidad_bruta_por_saltena || ins.cantidad_por_saltena) || 0) * cantidad) > ((parseFloat(ins.stock_disponible) || 0) + 0.000001));
                },
                mensajeStockArmado() {
                    const fallas = [];
                    if (this.excedeStockMasa()) fallas.push(`Faltan tapas de ${this.masaSeleccionada()?.gramos_tapa || ''} g: hay ${this.stockMasaSeleccionada()}.`);
                    if (this.excedeStockJigote()) fallas.push(`Faltan porciones de jigote: hay ${this.masaSeleccionada()?.jigote_stock_disponible || 0}.`);
                    if (this.componentesArmadoFaltantes().length) fallas.push(`La receta no tiene ${this.componentesArmadoFaltantes().join(' ni ')} vinculado.`);
                    this.insumosDirectosFaltantes().forEach(ins => fallas.push(`${ins.nombre}: necesitas ${formatCantidadLegible((parseFloat(ins.cantidad_bruta_por_saltena || ins.cantidad_por_saltena) || 0) * (parseFloat(this.cantidadArmada) || 0), ins.unidad)} y hay ${formatCantidadLegible(ins.stock_disponible, ins.unidad)}.`));
                    return fallas.join(' ');
                },
                armadoBloqueado() {
                    return !this.selectedVarId || (parseFloat(this.cantidadArmada) || 0) < 1 || this.componentesArmadoFaltantes().length > 0 || this.excedeStockMasa() || this.excedeStockJigote() || this.insumosDirectosFaltantes().length > 0;
                }
            };
        }
    </script>
@endsection
