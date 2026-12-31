@extends('layouts.app')

@section('title', 'COCINA — SALTEÑAS')

@section('content')
    <div class="space-y-6" x-data="cocinaManager({
        activeTab: '{{ $tab }}',
        preparaciones: {{ json_encode($preparacionesJson) }},
        gramajes: {{ json_encode($gramajesTapa->map(fn($g)=>['id'=>$g->id,'gramos'=>(float)$g->gramos])->values()) }},
        variantes: {{ json_encode($variantesJson) }}
    })">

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
                                            RINDE ESTIMADO: {{ (float)$prep->rinde_cantidad }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="flex flex-wrap justify-end gap-x-2 text-xs font-black text-emerald-600 dark:text-emerald-400">
                                            @foreach($gramajesTapa as $gramaje)
                                                @php($stockTapa = $prep->tapasStock->firstWhere('gramaje_id', $gramaje->id))
                                                @if((float)($stockTapa->stock ?? 0) > 0)
                                                    <span>{{ (float)$gramaje->gramos }} g: {{ number_format((float)$stockTapa->stock, 0) }}</span>
                                                @endif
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
                                            RINDE ESTIMADO: ~{{ (float)$prep->rinde_cantidad }}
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
                    @forelse($variantes->filter(fn($v) => (float)$v->stock_armadas > 0) as $v)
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
                            NO HAY SALTEÑAS CRUDAS DISPONIBLES.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- PESTAÑA 3: HISTORIAL CON ANULACIÓN DE ERRORES                  -->
        <!-- ============================================================== -->
        <div x-show="activeTab === 'hornear'" x-cloak class="space-y-5">
            <div x-data="horneadoModal(@js($variantes->filter(fn($v) => (float)$v->stock_armadas > 0)->map(fn($v) => ['id' => $v->id, 'nombre' => $v->nombre, 'stock' => (int)$v->stock_armadas])->values()), @js(old('items', [])), {{ $errors->any() && old('_modal') === 'hornear' ? 'true' : 'false' }})" @keydown.escape.window="horneadoOpen = false">
            <section class="bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-900/50 rounded-xl p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-black uppercase mb-1"><i class="fa-solid fa-fire text-emerald-500 mr-2"></i>Hornear salteñas</h2>
                        <p class="text-xs text-slate-500">Registra cuántas de cada tipo entraron, salieron buenas y salieron malas.</p>
                    </div>
                    <button type="button" @click="horneadoOpen = true" class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-black uppercase text-white">Hornear</button>
                </div>
            </section>
                <div x-show="horneadoOpen" x-cloak class="fixed inset-0 z-[10000] flex items-center justify-center p-3 bg-slate-950/75 backdrop-blur-sm">
                    <div @click.away="horneadoOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl">
                <form action="{{ route('produccion.horneado.store') }}" method="POST" class="p-5 space-y-4" @submit="if (formBloqueado()) $event.preventDefault()">
                    @csrf
                    <input type="hidden" name="_modal" value="hornear">
                    <input type="hidden" name="fecha" value="{{ \Carbon\Carbon::now('America/La_Paz')->format('Y-m-d') }}">
                    <div class="flex items-center justify-between"><h2 class="text-sm font-black uppercase"><i class="fa-solid fa-fire text-emerald-500 mr-2"></i>Hornear salteñas</h2><button type="button" @click="horneadoOpen = false" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button></div>
                    @if($errors->any() && old('_modal') === 'hornear')<div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>@endif
                    <div class="space-y-3">
                        <template x-for="(item, index) in items" :key="item.key">
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-black uppercase text-slate-500" x-text="`Tipo ${index + 1}`"></span>
                                    <button type="button" x-show="items.length > 1" @click="removeItem(index)" class="text-[10px] font-bold uppercase text-rose-600">Quitar</button>
                                </div>
                                <label class="block text-[10px] uppercase font-black text-slate-500">Salteña
                                    <select :name="`items[${index}][variante_id]`" x-model="item.variante_id" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-xs font-bold">
                                        <option value="">Seleccionar...</option>
                                        <template x-for="v in variantes" :key="v.id"><option :value="String(v.id)" :disabled="varianteEnUso(v.id, index)" x-text="`${v.nombre} - ${v.stock} crudas`"></option></template>
                                    </select>
                                </label>
                                <div class="grid grid-cols-3 gap-2">
                                    <label class="text-[10px] uppercase font-black text-slate-500">Entraron
                                        <input type="number" :name="`items[${index}][cantidad_entrada]`" min="1" step="1" x-model.number="item.cantidad_entrada" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-sm font-black">
                                    </label>
                                    <label class="text-[10px] uppercase font-black text-emerald-600">Buenas
                                        <input type="number" :name="`items[${index}][cantidad_buenas]`" min="0" step="1" x-model.number="item.cantidad_buenas" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-sm font-black">
                                    </label>
                                    <label class="text-[10px] uppercase font-black text-rose-600">Malas
                                        <input type="number" :name="`items[${index}][cantidad_malas]`" min="0" step="1" x-model.number="item.cantidad_malas" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-sm font-black">
                                    </label>
                                </div>
                                <p x-show="mensajeFila(item)" x-text="mensajeFila(item)" x-cloak role="alert" class="text-xs font-bold text-rose-600"></p>
                            </div>
                        </template>
                        <button type="button" @click="addItem()" class="rounded-lg border border-emerald-300 px-3 py-2 text-[10px] font-black uppercase text-emerald-700">+ Agregar otro tipo</button>
                    </div>
                    <label class="block text-[10px] uppercase font-black text-slate-500">Observación
                        <input type="text" name="observaciones" maxlength="500" class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-xs">
                    </label>
                    <div class="flex justify-end gap-2"><button type="button" @click="horneadoOpen = false" class="rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold uppercase text-slate-600">Cancelar</button><button type="submit" :disabled="formBloqueado()" :class="formBloqueado() ? 'opacity-50 cursor-not-allowed' : ''" class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-black uppercase text-white">Hornear</button></div>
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
                            <div class="flex gap-3 font-black"><span class="text-emerald-600">{{ $horneado->cantidad_buenas }} buenas</span><span class="text-rose-600">{{ $horneado->cantidad_malas }} malas</span></div>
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
            x-init="@if($errors->any() && old('_modal') === 'armar') open(@js(old('items', []))); @endif"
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
                        <div class="text-[10px] font-black uppercase text-slate-500">Agrega cada tipo y cuántas vas a armar.</div>
                        <div class="space-y-3">
                            <template x-for="(item, index) in items" :key="item.key">
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-black uppercase text-slate-500" x-text="`Tipo ${index + 1}`"></span>
                                        <button type="button" x-show="items.length > 1" @click="removeItem(index)" class="text-[10px] font-bold uppercase text-rose-600">Quitar</button>
                                    </div>
                                    <div class="grid grid-cols-12 gap-2">
                                        <label class="col-span-8 text-[10px] font-black uppercase text-slate-500">Salteña
                                            <select :name="`items[${index}][variante_id]`" x-model="item.variante_id" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-xs font-bold">
                                                <option value="">Seleccionar...</option>
                                                <template x-for="v in variantesList" :key="v.id"><option :value="String(v.id)" :disabled="varianteEnUso(v.id,index)" x-text="v.nombre"></option></template>
                                            </select>
                                        </label>
                                        <label class="col-span-4 text-[10px] font-black uppercase text-slate-500">Cantidad
                                            <input type="number" min="1" step="1" :name="`items[${index}][cantidad_armada]`" x-model.number="item.cantidad_armada" required class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-2 text-sm font-black text-center">
                                        </label>
                                    </div>
                                    <p class="text-[10px] text-slate-500" x-text="resumenFila(item)"></p>
                                </div>
                            </template>
                            <button type="button" @click="addItem()" class="rounded-lg border border-amber-300 px-3 py-2 text-[10px] font-black uppercase text-amber-700">+ Agregar otro tipo</button>
                        </div>
                        <div x-show="mensajeStockArmado()" x-cloak role="alert" class="rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 p-3 text-[11px] font-bold text-rose-700 dark:text-rose-300" x-text="mensajeStockArmado()"></div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500">Nota (opcional)
                            <input type="text" name="observaciones" placeholder="Ej. bandejas 1 y 2" class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs uppercase">
                        </label>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="close()" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">Cancelar</button>
                            <button type="submit" :disabled="armadoBloqueado()" :class="armadoBloqueado() ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase shadow-sm">Confirmar armado</button>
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
            const crearItem = (item = {}, index = 0) => ({
                key: `${Date.now()}-${Math.random()}-${index}`,
                variante_id: String(item.variante_id || ''),
                cantidad_armada: Number(item.cantidad_armada || 0),
            });
            return {
                isOpen: false,
                items: [crearItem()],
                open(items = null) {
                    this.items = Array.isArray(items) && items.length ? items.map((item, index) => crearItem(item, index)) : [crearItem()];
                    this.isOpen = true;
                },
                close() { this.isOpen = false; },
                addItem() { this.items.push(crearItem({}, this.items.length)); },
                removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); },
                variante(item) { return this.variantesList.find(v => String(v.id) === String(item.variante_id)); },
                varianteEnUso(id, index) {
                    return this.items.some((item, i) => i !== index && String(item.variante_id) === String(id));
                },
                necesidades() {
                    const tapas = {}, jigotes = {}, insumos = {}, faltantesReceta = [];
                    this.items.forEach((item, index) => {
                        const v = this.variante(item), cantidad = Number(item.cantidad_armada || 0);
                        if (!v || cantidad < 1) return;
                        if (!v.tapa_preparacion_id) faltantesReceta.push(`${v.nombre}: falta vincular la masa.`);
                        else {
                            const key = `${v.tapa_preparacion_id}:${v.gramos_tapa}`;
                            if (!tapas[key]) tapas[key] = { nombre: `${v.tapa_nombre} (${v.gramos_tapa} g)`, requerida: 0, disponible: Number(v.stock_tapas_disponible || 0) };
                            tapas[key].requerida += cantidad * Number(v.tapas_por_saltena || 1);
                        }
                        if (!v.jigote_preparacion_id) faltantesReceta.push(`${v.nombre}: falta vincular el jigote.`);
                        else {
                            const key = String(v.jigote_preparacion_id);
                            if (!jigotes[key]) jigotes[key] = { nombre: v.jigote_nombre, requerida: 0, disponible: Number(v.jigote_stock_disponible || 0) };
                            jigotes[key].requerida += cantidad * Number(v.jigote_por_saltena || 1);
                        }
                        (v.insumos_directos || []).forEach(ins => {
                            const key = String(ins.insumo_id);
                            if (!insumos[key]) insumos[key] = { nombre: ins.nombre, unidad: ins.unidad, requerida: 0, disponible: Number(ins.stock_disponible || 0) };
                            insumos[key].requerida += Number(ins.cantidad_bruta_por_saltena || ins.cantidad_por_saltena || 0) * cantidad;
                        });
                    });
                    return { tapas: Object.values(tapas), jigotes: Object.values(jigotes), insumos: Object.values(insumos), faltantesReceta };
                },
                resumenFila(item) {
                    const v = this.variante(item), cantidad = Number(item.cantidad_armada || 0);
                    if (!v) return 'Selecciona una salteña.';
                    if (!Number.isInteger(cantidad) || cantidad < 1) return 'Indica una cantidad entera mayor a cero.';
                    return `${v.nombre}: ${cantidad} tapas de ${v.gramos_tapa || '?'} g y ${cantidad * Number(v.jigote_por_saltena || 1)} porciones de ${v.jigote_nombre || 'jigote'}.`;
                },
                mensajeStockArmado() {
                    const n = this.necesidades(), mensajes = [...n.faltantesReceta];
                    n.tapas.filter(x => x.requerida > x.disponible + 0.000001).forEach(x => mensajes.push(`Tapas ${x.nombre}: necesitas ${x.requerida} y hay ${x.disponible}.`));
                    n.jigotes.filter(x => x.requerida > x.disponible + 0.000001).forEach(x => mensajes.push(`${x.nombre}: necesitas ${x.requerida} porciones y hay ${x.disponible}.`));
                    n.insumos.filter(x => x.requerida > x.disponible + 0.000001).forEach(x => mensajes.push(`${x.nombre}: necesitas ${formatCantidadLegible(x.requerida, x.unidad)} y hay ${formatCantidadLegible(x.disponible, x.unidad)}.`));
                    return mensajes.join(' ');
                },
                armadoBloqueado() {
                    if (!this.items.length || this.items.some(item => !this.variante(item) || !Number.isInteger(Number(item.cantidad_armada)) || Number(item.cantidad_armada) < 1)) return true;
                    return this.mensajeStockArmado() !== '';
                }
            };
        }

        function horneadoModal(variantes, oldItems, openInitially) {
            const crearItem = (item = {}, index = 0) => ({
                key: `${Date.now()}-${Math.random()}-${index}`,
                variante_id: String(item.variante_id || ''),
                cantidad_entrada: Number(item.cantidad_entrada || 0),
                cantidad_buenas: Number(item.cantidad_buenas || 0),
                cantidad_malas: Number(item.cantidad_malas || 0),
            });
            const itemsIniciales = Array.isArray(oldItems) && oldItems.length
                ? oldItems.map((item, index) => crearItem(item, index))
                : [crearItem()];

            return {
                horneadoOpen: !!openInitially,
                variantes: variantes || [],
                items: itemsIniciales,
                addItem() { this.items.push(crearItem({}, this.items.length)); },
                removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); },
                varianteEnUso(id, index) {
                    return this.items.some((item, i) => i !== index && String(item.variante_id) === String(id));
                },
                mensajeFila(item) {
                    const variante = this.variantes.find(v => String(v.id) === String(item.variante_id));
                    const entrada = Number(item.cantidad_entrada || 0);
                    const buenas = Number(item.cantidad_buenas || 0);
                    const malas = Number(item.cantidad_malas || 0);
                    if (!variante) return 'Selecciona una salteña.';
                    if (entrada < 1) return 'Indica cuántas entraron al horno.';
                    if (entrada > Number(variante.stock || 0)) return `Solo hay ${variante.stock} salteñas crudas disponibles.`;
                    if (buenas + malas !== entrada) return 'Buenas y malas deben sumar exactamente lo que entró.';
                    return '';
                },
                formBloqueado() { return !this.items.length || this.items.some(item => this.mensajeFila(item) !== ''); },
            };
        }
    </script>
@endsection
