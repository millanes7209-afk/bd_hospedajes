@extends('layouts.app')

@section('title', 'RECETAS — SALTEÑAS')

@section('content')
    <div class="space-y-6" x-data="recetasManager({
        activeTab: '{{ $tab }}',
        insumos: {{ json_encode($insumosJson) }},
        preparaciones: {{ json_encode($preparacionesJson) }},
        variantes: {{ json_encode($variantesJson) }},
        promociones: {{ json_encode($promocionesJson) }}
    })">

        <!-- Navegación: 3 Pestañas Cortas (siempre visibles en celular) -->
        <div class="grid grid-cols-3 gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
            <button type="button" @click="activeTab = 'preparaciones'; history.replaceState(null, '', '?tab=preparaciones')"
                :class="activeTab === 'preparaciones' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center">
                <i class="fa-solid fa-bowl-rice"></i>
                <span>MASAS</span>
            </button>

            <button type="button" @click="activeTab = 'variantes'; history.replaceState(null, '', '?tab=variantes')"
                :class="activeTab === 'variantes' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center">
                <i class="fa-solid fa-cookie"></i>
                <span>SALTEÑAS</span>
            </button>

            <button type="button" @click="activeTab = 'promos'; history.replaceState(null, '', '?tab=promos')"
                :class="activeTab === 'promos' ? 'bg-amber-500 text-slate-950 font-black shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-800 font-bold'"
                class="px-2 sm:px-4 py-2.5 rounded-xl text-[11px] sm:text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5 text-center">
                <i class="fa-solid fa-tags"></i>
                <span>PROMOS</span>
            </button>
        </div>

        <!-- ========================================================== -->
        <!-- PESTAÑA 1: MASA / JIGOTE (CRUD TRADICIONAL CON MODAL)      -->
        <!-- ========================================================== -->
        <div x-show="activeTab === 'preparaciones'" x-cloak class="space-y-4" x-data="{ expandedPrep: null }">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                        <i class="fa-solid fa-bowl-rice text-rose-500"></i> MASAS Y JIGOTES
                    </h1>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase">
                        RECETAS BASE DE TAPAS Y RELLENOS
                    </p>
                </div>
                <button type="button" @click="$dispatch('abrir-modal-prep', null)"
                    class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-plus"></i> AGREGAR
                </button>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($preparaciones as $prep)
                        @php
                            $costoUnitario = $prep->costoEnFecha();
                            $costoLote = $prep->costoTotalLote();
                            $desglose = $prep->desgloseCostos();
                            $esMasa = strtolower($prep->tipo_preparacion) === 'masa';
                        @endphp
                        <div class="p-4 space-y-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-black text-slate-900 dark:text-white text-sm uppercase">
                                            {{ $esMasa ? '🥟' : '🥣' }} {{ strtoupper($prep->nombre) }}
                                        </span>
                                        <span class="text-[9px] px-2 py-0.5 rounded uppercase font-black {{ $esMasa ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-400' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-400' }}">
                                            {{ $esMasa ? 'MASA / TAPAS' : 'JIGOTE / RELLENO' }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase block mt-0.5">
                                        RINDE: {{ (float)$prep->rinde_cantidad }} {{ $esMasa ? 'TAPAS APROX. DE 45 G' : 'PORCIONES APROX.' }} · LOTE: BS. {{ number_format($costoLote, 2) }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                    <div class="text-right">
                                        <span class="text-[9px] font-black text-slate-400 block uppercase">COSTO UNIT.</span>
                                        <span class="text-sm font-black text-rose-600 dark:text-rose-400">
                                            BS. {{ number_format($costoUnitario, 3) }}
                                        </span>
                                    </div>

                                    <button type="button" @click="expandedPrep = (expandedPrep === {{ $prep->id }} ? null : {{ $prep->id }})"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 text-[10px] font-black uppercase transition-all flex items-center gap-1">
                                        <i class="fa-solid" :class="expandedPrep === {{ $prep->id }} ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                        <span>INSUMOS</span>
                                    </button>

                                    <button type="button" @click="$dispatch('abrir-modal-prep', {{ $prep->id }})"
                                        class="p-2 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-950/40 text-slate-500 hover:text-amber-600 transition-all text-xs"
                                        title="Editar Masa o Jigote">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>

                                    <form action="{{ route('preparaciones.destroy', $prep->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Eliminar esta receta?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 transition-all text-xs" title="Eliminar">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Desglose de Insumos -->
                            <div x-show="expandedPrep === {{ $prep->id }}" x-cloak
                                class="p-3 bg-slate-50 dark:bg-slate-950/80 rounded-lg border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-[11px]">
                                        <thead>
                                            <tr class="text-slate-400 uppercase border-b border-slate-200 dark:border-slate-800 text-[9px] font-black">
                                                <th class="py-1">INSUMO</th>
                                                <th class="py-1 text-right">CANTIDAD</th>
                                                <th class="py-1 text-right">COSTO BASE</th>
                                                <th class="py-1 text-right">SUBTOTAL</th>
                                                <th class="py-1 text-right">APORTE / UD.</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200/50 dark:divide-slate-800/50">
                                            @foreach($desglose as $item)
                                                @php
                                                    $uL = strtolower(trim($item['unidad'] ?? ''));
                                                    $pesoFactor = match($uL) {
                                                        'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos' => 1.0,
                                                        'g', 'gr', 'gramo', 'gramos' => 0.001,
                                                        'libra', 'libras' => 0.5,
                                                        'cuartilla', 'cuartillas' => 2.875,
                                                        'arroba', 'arrobas' => 11.5,
                                                        'quintal', 'quintales' => 46.0,
                                                        default => null,
                                                    };
                                                    $contFactor = match($uL) {
                                                        'docena', 'docenas' => 12.0,
                                                        'maple', 'maples' => 30.0,
                                                        default => null,
                                                    };
                                                    $fmtCant = function (float $cantBase) use ($uL, $pesoFactor, $contFactor) {
                                                        if ($pesoFactor !== null) {
                                                            $kg = $cantBase * $pesoFactor;
                                                            if ($kg > 0 && $kg < 1) {
                                                                return rtrim(rtrim(number_format($kg * 1000, 2, '.', ''), '0'), '.') . ' G';
                                                            }
                                                            return rtrim(rtrim(number_format($kg, 3, '.', ''), '0'), '.') . ' KG';
                                                        }
                                                        if (in_array($uL, ['litro', 'litros', 'lt', 'l'])) {
                                                            if ($cantBase > 0 && $cantBase < 1) {
                                                                return rtrim(rtrim(number_format($cantBase * 1000, 2, '.', ''), '0'), '.') . ' ML';
                                                            }
                                                            return rtrim(rtrim(number_format($cantBase, 3, '.', ''), '0'), '.') . ' LT';
                                                        }
                                                        if ($contFactor !== null) {
                                                            $uds = $cantBase * $contFactor;
                                                            return rtrim(rtrim(number_format($uds, 2, '.', ''), '0'), '.') . ' U';
                                                        }
                                                        return rtrim(rtrim(number_format($cantBase, 3, '.', ''), '0'), '.') . ' ' . strtoupper($uL);
                                                    };
                                                    $rendItem = (float)($item['rendimiento_porcentaje'] ?? 100);
                                                    $cantMostrarTxt = $fmtCant((float)$item['cantidad_lote']);
                                                    $cantBrutaTxt = $fmtCant((float)($item['cantidad_bruta'] ?? $item['cantidad_lote']));
                                                    $esMontoBs = ($item['modo_calculo'] ?? 'cantidad') === 'monto_bs';
                                                    $tieneIngresada = !empty($item['unidad_ingresada']) && $item['cantidad_ingresada'] !== null;
                                                    $cantIngTxt = $esMontoBs
                                                        ? 'BS. ' . number_format((float)($item['monto_fijo_bs'] ?? 0), 2)
                                                        : ($tieneIngresada
                                                            ? rtrim(rtrim(number_format((float)$item['cantidad_ingresada'], 4, '.', ''), '0'), '.') . ' ' . strtoupper($item['unidad_ingresada'])
                                                            : $cantMostrarTxt);
                                                    $mostrarEquiv = $esMontoBs
                                                        ? ((float)$item['cantidad_lote'] > 0 ? '≈ ' . $cantMostrarTxt : '')
                                                        : ($tieneIngresada && strtolower($item['unidad_ingresada']) !== $uL && strtolower($item['unidad_ingresada']) !== 'kg' && strtolower($item['unidad_ingresada']) !== 'g' && strtolower($item['unidad_ingresada']) !== 'ml' && strtolower($item['unidad_ingresada']) !== 'litro'
                                                            ? '= ' . $cantMostrarTxt
                                                            : '');
                                                @endphp
                                                <tr>
                                                    <td class="py-1.5 font-bold text-slate-800 dark:text-slate-200 uppercase">
                                                        {{ $item['nombre'] }}
                                                        @if(!empty($item['sin_precio']))
                                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-[8px] font-black">SIN PRECIO</span>
                                                        @endif
                                                        @if($esMontoBs)
                                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[8px] font-black">VALOR BS.</span>
                                                        @endif
                                                        @if($rendItem < 100)
                                                            <span class="block text-[9px] font-bold text-amber-600 dark:text-amber-400">
                                                                BRUTO: {{ $cantBrutaTxt }} ({{ rtrim(rtrim(number_format($rendItem, 2), '0'), '.') }}% ÚTIL)
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="py-1.5 text-right font-medium whitespace-nowrap">
                                                        <span>{{ $cantIngTxt }}</span>
                                                        @if($mostrarEquiv)
                                                            <span class="block text-[9px] text-slate-400 font-bold">({{ $mostrarEquiv }})</span>
                                                        @endif
                                                    </td>
                                                    <td class="py-1.5 text-right font-medium whitespace-nowrap">
                                                        @if(!empty($item['sin_precio']))
                                                            <span class="text-slate-400 italic text-[10px]">—</span>
                                                        @elseif($esMontoBs)
                                                            <span class="text-indigo-600 dark:text-indigo-400 font-bold text-[10px]">FIJO</span>
                                                        @else
                                                            Bs. {{ rtrim(rtrim(number_format($item['precio_compra'], $item['precio_compra'] < 1 ? 4 : 2), '0'), '.') }}
                                                        @endif
                                                    </td>
                                                    <td class="py-1.5 text-right font-black text-slate-900 dark:text-white whitespace-nowrap">Bs. {{ number_format($item['subtotal_lote'], 2) }}</td>
                                                    <td class="py-1.5 text-right font-black text-rose-600 dark:text-rose-400 whitespace-nowrap">Bs. {{ number_format($item['costo_por_saltena'], 3) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center text-slate-400 font-bold uppercase text-xs">
                            NO HAY MASAS NI JIGOTES REGISTRADOS. TOCA "+ AGREGAR".
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- PESTAÑA 2: SALTEÑAS (CRUD TRADICIONAL + HISTORIAL PRECIOS) -->
        <!-- ========================================================== -->
        <div x-show="activeTab === 'variantes'" x-cloak class="space-y-4" x-data="{ expandedVar: null, expandedPrecios: null }">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                        <i class="fa-solid fa-cookie-bite text-amber-500"></i> SALTEÑAS
                    </h1>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase">
                        PRECIO, COSTO DIRECTO, MARGEN BRUTO E HISTORIAL DE PRECIOS
                    </p>
                </div>
                <button type="button" @click="$dispatch('abrir-modal-variante', null)"
                    class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-plus"></i> AGREGAR
                </button>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($variantes as $var)
                        @php
                            $costoProd = $var->costo_produccion;
                            $margen = $var->margenBruto();
                            $porcMargen = $var->margenPorcentaje();
                            $estado = $var->estadoMargen();
                            $desglose = $var->desgloseCostos();
                            $historialPrecios = $var->preciosHistorial;
                        @endphp
                        <div class="p-4 space-y-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-black text-slate-900 dark:text-white text-sm uppercase">
                                            🥟 {{ strtoupper($var->nombre) }}
                                        </span>
                                        @if(!$var->activo)
                                            <span class="text-[9px] px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 font-bold uppercase">INACTIVO</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-3 mt-1 text-xs">
                                        <span class="font-black text-slate-700 dark:text-slate-300">
                                            PRECIO: <span class="text-amber-600 dark:text-amber-400">BS. {{ number_format($var->precio_venta, 2) }}</span>
                                        </span>
                                        <span class="font-black text-slate-500 dark:text-slate-400">
                                            COSTO: <span class="text-rose-600 dark:text-rose-400">BS. {{ number_format($costoProd, 2) }}</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="text-right mr-1">
                                        <span class="text-[9px] font-black text-slate-400 block uppercase">MARGEN BRUTO</span>
                                        <span class="text-xs font-black px-2 py-0.5 rounded uppercase inline-block {{ $estado === 'excelente' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : ($estado === 'aceptable' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' : ($estado === 'sin_receta' ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300')) }}">
                                            Bs. {{ number_format($margen, 2) }} ({{ $porcMargen }}%)
                                        </span>
                                    </div>

                                    <!-- Desplegar Insumos -->
                                    <button type="button"
                                        @click="expandedVar = (expandedVar === {{ $var->id }} ? null : {{ $var->id }}); if (expandedVar === {{ $var->id }}) expandedPrecios = null"
                                        :class="expandedVar === {{ $var->id }} ? 'bg-slate-800 text-white dark:bg-slate-700' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                        class="px-2.5 py-1.5 rounded-lg text-[10px] font-black uppercase transition-all flex items-center gap-1">
                                        <i class="fa-solid" :class="expandedVar === {{ $var->id }} ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                        <span>INSUMOS</span>
                                    </button>

                                    <!-- Desplegar Historial de Precios -->
                                    <button type="button"
                                        @click="expandedPrecios = (expandedPrecios === {{ $var->id }} ? null : {{ $var->id }}); if (expandedPrecios === {{ $var->id }}) expandedVar = null"
                                        :class="expandedPrecios === {{ $var->id }} ? 'bg-amber-500 text-slate-950' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 hover:bg-amber-100 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-800'"
                                        class="px-2.5 py-1.5 rounded-lg text-[10px] font-black uppercase transition-all flex items-center gap-1"
                                        title="Ver historial de precios">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                        <span>PRECIOS</span>
                                    </button>

                                    <!-- Editar (Lápiz) -->
                                    <button type="button" @click="$dispatch('abrir-modal-variante', {{ $var->id }})"
                                        class="p-2 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-950/40 text-slate-500 hover:text-amber-600 transition-all text-xs"
                                        title="Editar Salteña">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>

                                    <!-- Activar / Desactivar -->
                                    <form action="{{ route('variantes.toggle', $var->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-amber-500 transition-all text-xs" title="Activar/Desactivar">
                                            <i class="fa-solid {{ $var->activo ? 'fa-eye text-emerald-500' : 'fa-eye-slash text-slate-400' }}"></i>
                                        </button>
                                    </form>

                                    <!-- Eliminar (Basurero) -->
                                    <form action="{{ route('variantes.destroy', $var->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Eliminar esta salteña?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 transition-all text-xs" title="Eliminar Salteña">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Desglose Desplegable: INSUMOS -->
                            <div x-show="expandedVar === {{ $var->id }}" x-cloak
                                class="p-3 bg-slate-50 dark:bg-slate-950/80 rounded-lg border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest">
                                        INSUMOS & APORTE AL COSTO:
                                    </span>
                                    <span class="text-[10px] font-black text-slate-700 dark:text-slate-300 uppercase">
                                        TOTAL: BS. {{ number_format($costoProd, 2) }} / SALTEÑA
                                    </span>
                                </div>

                                @if(empty($desglose))
                                    <span class="text-[11px] text-slate-400 italic uppercase block">
                                        SIN INSUMOS ASIGNADOS. TOCA EL LÁPIZ PARA AGREGARLOS.
                                    </span>
                                @else
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left text-[11px]">
                                            <thead>
                                                <tr class="text-slate-400 uppercase border-b border-slate-200 dark:border-slate-800 text-[9px] font-black">
                                                    <th class="py-1">COMPONENTE</th>
                                                    <th class="py-1">TIPO</th>
                                                    <th class="py-1 text-right">CANTIDAD</th>
                                                    <th class="py-1 text-right">APORTE</th>
                                                    <th class="py-1 text-right">%</th>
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
                                                        <td class="py-1.5 font-bold text-slate-800 dark:text-slate-200 uppercase">{{ $item['nombre'] }}</td>
                                                        <td class="py-1.5">
                                                            <span class="text-[9px] font-black px-1.5 py-0.5 rounded uppercase {{ $item['tipo'] === 'preparacion' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400' }}">
                                                                {{ $item['tipo'] === 'preparacion' ? 'MASA/JIGOTE' : 'INSUMO' }}
                                                            </span>
                                                        </td>
                                                        <td class="py-1.5 text-right font-medium">{{ $cantMostrar }} {{ $unidadMostrar }}</td>
                                                        <td class="py-1.5 text-right font-black text-rose-600 dark:text-rose-400">Bs. {{ number_format($item['costo_aporte'], 3) }}</td>
                                                        <td class="py-1.5 text-right font-bold text-slate-400">{{ $item['porcentaje'] }}%</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>

                            <!-- Desglose Desplegable: HISTORIAL DE PRECIOS -->
                            <div x-show="expandedPrecios === {{ $var->id }}" x-cloak
                                class="p-3 bg-amber-50/40 dark:bg-amber-950/20 rounded-lg border border-amber-200 dark:border-amber-800/60 text-xs space-y-2">
                                <span class="text-[10px] font-black text-amber-700 dark:text-amber-400 uppercase tracking-widest flex items-center gap-1.5">
                                    <i class="fa-solid fa-clock-rotate-left"></i> HISTORIAL DE PRECIOS — {{ strtoupper($var->nombre) }}
                                </span>

                                @if($historialPrecios->isEmpty())
                                    <span class="text-[11px] text-slate-400 italic uppercase block">
                                        SIN CAMBIOS DE PRECIO REGISTRADOS TODAVÍA.
                                    </span>
                                @else
                                    <div class="divide-y divide-amber-200/40 dark:divide-amber-800/40">
                                        @foreach($historialPrecios as $hp)
                                            @php
                                                $diff = $hp->precio_anterior !== null ? ((float)$hp->precio_nuevo - (float)$hp->precio_anterior) : null;
                                                $fechaHp = $hp->created_at ? $hp->created_at->copy()->timezone('America/La_Paz')->format('d/m/Y H:i') : '—';
                                            @endphp
                                            <div class="py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px]">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="font-bold text-slate-500 dark:text-slate-400">{{ $fechaHp }}</span>
                                                    @if($hp->precio_anterior === null)
                                                        <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-black text-[9px] uppercase">INICIAL</span>
                                                        <span class="font-black text-slate-900 dark:text-white">Bs. {{ number_format((float)$hp->precio_nuevo, 2) }}</span>
                                                    @else
                                                        <span class="font-bold text-slate-500 line-through">Bs. {{ number_format((float)$hp->precio_anterior, 2) }}</span>
                                                        <i class="fa-solid fa-arrow-right text-[9px] text-slate-400"></i>
                                                        <span class="font-black text-slate-900 dark:text-white">Bs. {{ number_format((float)$hp->precio_nuevo, 2) }}</span>
                                                        @if($diff !== null)
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black {{ $diff >= 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">
                                                                {{ $diff >= 0 ? '+' : '' }}Bs. {{ number_format($diff, 2) }}
                                                            </span>
                                                        @endif
                                                    @endif
                                                </div>
                                                <div class="text-[10px] text-slate-500 dark:text-slate-400 uppercase font-semibold">
                                                    @if($hp->motivo)
                                                        <span>{{ $hp->motivo }}</span>
                                                    @endif
                                                    @if($hp->usuario)
                                                        <span class="ml-1 opacity-75">· {{ $hp->usuario->name }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center text-slate-400 font-bold uppercase text-xs">
                            NO HAY SALTEÑAS REGISTRADAS. TOCA "+ AGREGAR".
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- PESTAÑA 3: PROMOS / COMBOS (CRUD TRADICIONAL CON MODAL)    -->
        <!-- ========================================================== -->
        <div x-show="activeTab === 'promos'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                        <i class="fa-solid fa-tags text-indigo-500"></i> PROMOS Y COMBOS
                    </h1>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase">
                        REGLAS DE COMBOS (EJ. 3 X 10 BS.) PARA CARRITOS Y CIERRES
                    </p>
                </div>
                <button type="button" @click="$dispatch('abrir-modal-promo', null)"
                    class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-plus"></i> AGREGAR
                </button>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($promociones as $promo)
                        @php
                            $precioUnitPromo = $promo->unidades_por_paquete > 0 ? ((float)$promo->precio_paquete / (int)$promo->unidades_por_paquete) : 0;
                        @endphp
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-black text-slate-900 dark:text-white text-sm uppercase">
                                        🏷️ {{ strtoupper($promo->nombre) }}
                                    </span>
                                    @if(!$promo->activo)
                                        <span class="text-[9px] px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 font-bold uppercase">INACTIVA</span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase block mt-0.5">
                                    SALTEÑA: <strong class="text-slate-700 dark:text-slate-200">{{ strtoupper($promo->variante->nombre ?? '—') }}</strong>
                                    · {{ $promo->unidades_por_paquete }} UDS. POR <strong class="text-indigo-600 dark:text-indigo-400">BS. {{ number_format((float)$promo->precio_paquete, 2) }}</strong>
                                    (BS. {{ number_format($precioUnitPromo, 2) }} C/U)
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="$dispatch('abrir-modal-promo', {{ $promo->id }})"
                                    class="p-2 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-950/40 text-slate-500 hover:text-amber-600 transition-all text-xs"
                                    title="Editar Promo">
                                    <i class="fa-solid fa-pen"></i>
                                </button>

                                <form action="{{ route('promociones.toggle', $promo->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-amber-500 transition-all text-xs" title="Activar/Desactivar">
                                        <i class="fa-solid {{ $promo->activo ? 'fa-eye text-emerald-500' : 'fa-eye-slash text-slate-400' }}"></i>
                                    </button>
                                </form>

                                <form action="{{ route('promociones.destroy', $promo->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Eliminar esta promoción?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 text-slate-400 hover:text-rose-600 transition-all text-xs" title="Eliminar Promo">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center text-slate-400 font-bold uppercase text-xs">
                            NO HAY PROMOCIONES REGISTRADAS. TOCA "+ AGREGAR".
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- MODAL 1: CREAR / EDITAR MASA O JIGOTE                      -->
        <!-- ========================================================== -->
        <div x-data="preparacionModal({
                storeUrl: '{{ route('preparaciones.store') }}',
                updateBaseUrl: '{{ url('/preparaciones') }}'
            })"
            @abrir-modal-prep.window="open($event.detail)"
            @keydown.escape.window="close()"
            x-show="isOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="close()"
                class="w-full max-w-xl max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-rose-400 uppercase flex items-center gap-2">
                        <i class="fa-solid text-rose-500" :class="editingId ? 'fa-pen' : 'fa-bowl-rice'"></i>
                        <span x-text="editingId ? 'EDITAR MASA O JIGOTE' : 'NUEVA MASA O JIGOTE'"></span>
                    </h2>
                    <button type="button" @click="close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-4">
                    @if($insumos->isEmpty())
                        <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs font-bold uppercase space-y-2">
                            <p>PRIMERO REGISTRA INSUMOS EN CAJA → INSUMOS.</p>
                            <a href="{{ route('insumos.index') }}" class="inline-block px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 font-black text-xs uppercase">+ IR A INSUMOS</a>
                        </div>
                    @else
                        <form :action="editingId ? `${updateBaseUrl}/${editingId}` : storeUrl" method="POST" class="space-y-4">
                            @csrf
                            <input type="hidden" name="tab" value="preparaciones">
                            <template x-if="editingId">
                                <input type="hidden" name="_method" value="PUT">
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                        TIPO <span class="text-amber-500">*</span>
                                    </label>
                                    <select name="tipo_preparacion" x-model="tipoPreparacion" required
                                        class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-2 text-xs font-black text-rose-600 dark:text-rose-400 uppercase focus:border-rose-500 focus:outline-none">
                                        <option value="masa">🥟 MASA (TAPAS)</option>
                                        <option value="jigote">🥣 JIGOTE (RELLENO)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                        NOMBRE <span class="text-amber-500">*</span>
                                    </label>
                                    <input type="text" name="nombre" x-model="nombre" required placeholder="EJ. MASA DULCE"
                                        @focus="$event.target.select()" @click="$event.target.select()"
                                        class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-rose-500 focus:outline-none uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                        <span x-text="tipoPreparacion === 'jigote' ? 'RINDE ESTIMADO (PORCIONES)' : 'RINDE BASE ESTIMADO (TAPAS DE 45 G)'"></span> <span class="text-amber-500">*</span>
                                    </label>
                                    <input type="number" step="any" min="1" name="rinde_cantidad" x-model.number="rinde" required placeholder="EJ. 30"
                                        @focus="$event.target.select()" @click="$event.target.select()"
                                        class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 focus:border-rose-500 focus:outline-none">
                                </div>
                            </div>

                            <!-- Buscador y Lista de Insumos de la receta -->
                            <div class="space-y-2.5 bg-slate-50 dark:bg-slate-950 p-3 rounded-xl border border-slate-200 dark:border-slate-800">
                                <div class="flex items-center justify-between">
                                    <label class="text-[11px] font-bold uppercase text-rose-600 dark:text-rose-400">
                                        INSUMOS (<span x-text="rows.length"></span>)
                                    </label>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase" x-show="rows.length > 0">
                                        ESCRIBE PARA AGREGAR MÁS
                                    </span>
                                </div>

                                <!-- Buscador multi-selección de insumos -->
                                <div class="relative" @click.away="dropdownOpen = false">
                                    <div class="relative">
                                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                                        <input type="text"
                                            x-ref="searchInsumoInput"
                                            x-model="searchInsumo"
                                            @focus="dropdownOpen = searchInsumo.trim().length > 0"
                                            @input="dropdownOpen = searchInsumo.trim().length > 0"
                                            @keydown.enter.prevent="seleccionarPrimero()"
                                            @keydown.escape.stop="dropdownOpen = false"
                                            autocomplete="off"
                                            placeholder="ESCRIBE PARA BUSCAR INSUMO..."
                                            class="w-full pl-8 pr-8 py-2 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-rose-500 focus:outline-none">
                                        <button type="button" x-show="searchInsumo" x-cloak
                                            @click="searchInsumo = ''; dropdownOpen = false; $refs.searchInsumoInput.focus()"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>

                                    <!-- Lista desplegable: solo aparece al escribir -->
                                    <div x-show="dropdownOpen && searchInsumo.trim().length > 0" x-cloak
                                        class="mt-1.5 max-h-48 overflow-y-auto bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-800/70 rounded-xl shadow-lg divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="ins in filteredInsumos()" :key="ins.id">
                                            <button type="button" @click="toggleInsumo(ins)"
                                                :class="isSelected(ins.id) ? 'bg-rose-50/70 dark:bg-rose-950/30' : 'hover:bg-slate-50 dark:hover:bg-slate-800/70'"
                                                class="w-full px-3 py-2 text-left flex items-center justify-between gap-2 transition-colors">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="w-4 h-4 rounded flex items-center justify-center text-[10px] shrink-0 border"
                                                        :class="isSelected(ins.id)
                                                            ? 'bg-rose-600 border-rose-600 text-white'
                                                            : 'border-slate-300 dark:border-slate-600 text-transparent'">
                                                        <i class="fa-solid fa-check"></i>
                                                    </span>
                                                    <span class="text-xs font-bold text-slate-900 dark:text-white uppercase truncate" x-text="ins.nombre"></span>
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[9px] font-black text-slate-500 dark:text-slate-400 uppercase"
                                                        x-text="shortUnit(ins.unidad_medida)"></span>
                                                    <span x-show="isSelected(ins.id)" class="text-[9px] font-black text-rose-600 dark:text-rose-400 uppercase">LISTO</span>
                                                </div>
                                            </button>
                                        </template>
                                        <div x-show="filteredInsumos().length === 0" class="px-3 py-3 text-center text-[11px] font-bold text-slate-400 uppercase">
                                            No se encontró ningún insumo con "<span x-text="searchInsumo"></span>"
                                        </div>
                                    </div>
                                </div>

                                <!-- Filas de insumos seleccionados -->
                                <div x-show="rows.length === 0" class="py-4 text-center text-[11px] font-bold text-slate-400 uppercase">
                                    Busca arriba y selecciona uno o más insumos para esta receta
                                </div>

                                <template x-for="(row, idx) in rows" :key="row._uid">
                                    <div class="bg-white dark:bg-slate-900 p-2 rounded-lg border border-slate-200 dark:border-slate-800 space-y-1">
                                        <div class="grid grid-cols-12 gap-1.5 items-center">
                                            <input type="hidden" :name="`insumos[${idx}][insumo_id]`" :value="row.insumo_id">

                                            <div class="col-span-5 min-w-0">
                                                <div class="text-xs font-black text-slate-900 dark:text-white uppercase truncate" x-text="row.nombre"></div>
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="text-[9px] font-bold text-slate-400" x-show="calcularSubtotalRow(row) > 0 && (row.rendimiento || 100) >= 100"
                                                        x-text="`Bs. ${calcularSubtotalRow(row).toFixed(2)}`"></span>
                                                    <span class="text-[9px] font-black text-amber-600 dark:text-amber-400 uppercase" x-show="row.unidad_ingresada !== 'bs' && (parseFloat(row.ultimo_precio) || 0) <= 0">SIN PRECIO</span>
                                                    <span class="text-[9px] font-bold text-cyan-600 dark:text-cyan-400 uppercase" x-show="hintEquivRow(row)" x-text="hintEquivRow(row)"></span>
                                                </div>
                                            </div>
                                            <div class="col-span-3">
                                                <input type="number" step="any" min="0.0001" :name="`insumos[${idx}][cantidad_usada]`"
                                                    x-model.number="row.cantidad_usada" required
                                                    :placeholder="row.unidad_ingresada === 'bs' ? 'BS.' : 'CANT.'"
                                                    @focus="$event.target.select(); dropdownOpen = false" @click="$event.target.select()"
                                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1.5 text-xs font-bold text-slate-900 dark:text-white focus:border-rose-500 focus:outline-none">
                                            </div>
                                            <div class="col-span-3">
                                                <select :name="`insumos[${idx}][unidad_ingresada]`" x-model="row.unidad_ingresada"
                                                    class="w-full bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 rounded px-1.5 py-1.5 text-[10px] font-black text-rose-700 dark:text-rose-300 uppercase">
                                                    <template x-for="opt in unitOptionsForRow(row)" :key="opt.value">
                                                        <option :value="opt.value" :selected="row.unidad_ingresada === opt.value" x-text="opt.label"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div class="col-span-1 text-right">
                                                <button type="button" @click="removeRow(idx)" class="text-slate-400 hover:text-rose-500 text-xs p-1" title="Quitar">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Aviso de merma / pelado cuando el insumo tiene rendimiento < 100% -->
                                        <div x-show="row.unidad_ingresada !== 'bs' && (row.rendimiento || 100) < 100 && (parseFloat(row.cantidad_usada) || 0) > 0" x-cloak
                                            class="text-[10px] font-bold text-amber-700 dark:text-amber-400 bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-900/60 rounded px-2 py-1 flex items-center justify-between gap-2 flex-wrap">
                                            <span x-text="resumenMermaRow(row)"></span>
                                            <span class="font-black text-rose-600 dark:text-rose-400" x-show="calcularSubtotalRow(row) > 0"
                                                x-text="`Bs. ${calcularSubtotalRow(row).toFixed(2)}`"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Resumen de Costo -->
                            <div class="p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 flex items-center justify-between text-xs">
                                <div>
                                    <span class="text-[9px] font-black text-slate-500 uppercase block">COSTO LOTE</span>
                                    <span class="font-black text-slate-900 dark:text-white" x-text="`BS. ${calcularTotalLote().toFixed(2)}`"></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[9px] font-black text-rose-500 uppercase block">COSTO UNITARIO</span>
                                    <span class="text-sm font-black text-rose-600 dark:text-rose-400" x-text="`BS. ${calcularCostoUnitario().toFixed(3)}`"></span>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="close()" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                                    CANCELAR
                                </button>
                                <button type="submit" :disabled="rows.length === 0"
                                    :class="rows.length === 0 ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-rose-600 hover:bg-rose-500'"
                                    class="px-5 py-2 rounded-xl text-white font-black text-xs uppercase shadow-sm flex items-center gap-1.5 transition-all">
                                    <i class="fa-solid fa-save"></i>
                                    <span x-text="editingId ? 'GUARDAR CAMBIOS' : 'CREAR RECETA'"></span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- MODAL 2: CREAR / EDITAR SALTEÑA (CON HISTORIAL DE PRECIOS) -->
        <!-- ========================================================== -->
        <div x-data="varianteModal({
                storeUrl: '{{ route('variantes.store') }}',
                updateBaseUrl: '{{ url('/variantes') }}'
            })"
            @abrir-modal-variante.window="open($event.detail)"
            @keydown.escape.window="close()"
            x-show="isOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="close()"
                class="w-full max-w-xl max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-amber-400 uppercase flex items-center gap-2">
                        <i class="fa-solid text-amber-500" :class="editingId ? 'fa-pen' : 'fa-cookie'"></i>
                        <span x-text="editingId ? 'EDITAR SALTEÑA' : 'NUEVA SALTEÑA'"></span>
                    </h2>
                    <button type="button" @click="close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto space-y-4">
                    <div x-show="alertMessage" x-cloak
                        :class="alertType === 'error'
                            ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800'
                            : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800'"
                        class="p-3 rounded-lg text-xs font-bold uppercase border flex items-center gap-2">
                        <i class="fa-solid text-base" :class="alertType === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'"></i>
                        <span x-text="alertMessage"></span>
                    </div>

                    <form :action="editingId ? `${updateBaseUrl}/${editingId}` : storeUrl" method="POST" @submit.prevent="submitForm($event)" class="space-y-4">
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
                                    PRECIO (BS.) <span class="text-amber-500">*</span>
                                </label>
                                <input type="number" step="any" min="0.5" name="precio_venta" x-model.number="precioVenta" required placeholder="EJ. 8.00"
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 focus:border-amber-500 focus:outline-none">
                            </div>
                        </div>

                        <!-- Campo opcional de motivo solo cuando cambió el precio al editar -->
                        <div x-show="editingId && Math.round((precioVenta || 0) * 100) !== Math.round((precioOriginal || 0) * 100)" x-cloak
                            class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 space-y-1.5">
                            <label class="block text-[10px] font-black uppercase text-amber-700 dark:text-amber-400">
                                <i class="fa-solid fa-clock-rotate-left"></i> CAMBIO DE PRECIO DETECTADO (BS. <span x-text="(precioOriginal || 0).toFixed(2)"></span> → BS. <span x-text="(precioVenta || 0).toFixed(2)"></span>) · MOTIVO OPCIONAL
                            </label>
                            <input type="text" name="motivo_precio" x-model="motivoPrecio" placeholder="EJ. SUBIÓ EL PRECIO DE LA CARNE"
                                class="w-full bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-800 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-900 dark:text-white focus:outline-none uppercase">
                        </div>

                        <!-- Componentes de Receta -->
                        <div class="space-y-2.5 bg-slate-50 dark:bg-slate-950 p-3 rounded-xl border border-slate-200 dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <label class="text-[11px] font-bold uppercase text-amber-600 dark:text-amber-400">
                                    INSUMOS Y BASES DE ESTA SALTEÑA
                                </label>
                                <button type="button" @click="addComponente()"
                                    class="text-[10px] font-black text-amber-600 dark:text-amber-400 hover:underline uppercase flex items-center gap-1">
                                    <i class="fa-solid fa-plus-circle"></i> + AGREGAR
                                </button>
                            </div>

                            <div x-show="componentes.length === 0" x-cloak
                                class="p-3 rounded-lg bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 text-center text-[11px] font-bold text-slate-400 uppercase">
                                SIN COMPONENTES — TOCA "+ AGREGAR".
                            </div>

                            <template x-for="(comp, idx) in componentes" :key="comp._uid">
                                <div class="p-2.5 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 space-y-2">
                                    <div class="grid grid-cols-12 gap-2 items-center">
                                        <div class="col-span-4">
                                            <select :name="`componentes[${idx}][tipo_componente]`" x-model="comp.tipo_componente" @change="onTipoChange(idx)"
                                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] font-bold text-slate-800 dark:text-slate-200 uppercase">
                                                <option value="preparacion">🥣 MASA/JIGOTE</option>
                                                <option value="insumo">📦 INSUMO</option>
                                            </select>
                                        </div>
                                        <div class="col-span-8">
                                            <template x-if="comp.tipo_componente === 'preparacion'">
                                                <select :name="`componentes[${idx}][preparacion_id]`" x-model="comp.preparacion_id" @change="onElementChange(idx)"
                                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] font-bold text-slate-900 dark:text-white uppercase">
                                                    <option value="">SELECCIONAR MASA O JIGOTE...</option>
                                                    <template x-for="p in preparacionesList" :key="p.id">
                                                        <option :value="String(p.id)" :selected="String(p.id) === String(comp.preparacion_id)"
                                                            x-text="p.tipo_preparacion === 'masa' ? `${p.nombre.toUpperCase()} (BASE 45 G: BS. ${p.costo_unitario.toFixed(3)})` : `${p.nombre.toUpperCase()} (PORCION: BS. ${p.costo_unitario.toFixed(3)})`"></option>
                                                    </template>
                                                </select>
                                            </template>
                                            <template x-if="comp.tipo_componente === 'insumo'">
                                                <select :name="`componentes[${idx}][insumo_id]`" x-model="comp.insumo_id" @change="onElementChange(idx)"
                                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-[11px] font-bold text-slate-900 dark:text-white uppercase">
                                                    <option value="">SELECCIONAR INSUMO...</option>
                                                    <template x-for="ins in insumosList" :key="ins.id">
                                                        <option :value="String(ins.id)" :selected="String(ins.id) === String(comp.insumo_id)"
                                                            x-text="`${ins.nombre.toUpperCase()} (BS. ${ins.ultimo_precio.toFixed(2)}/${ins.unidad_medida})`"></option>
                                                    </template>
                                                </select>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-1.5 items-center pt-1 border-t border-slate-100 dark:border-slate-800">
                                        <div class="col-span-4 flex items-center gap-1">
                                            <label class="text-[9px] font-black text-slate-400 uppercase shrink-0">CANT:</label>
                                            <input type="number" step="any" min="0.0001" :name="`componentes[${idx}][cantidad_usada]`"
                                                x-model.number="comp.cantidad_usada" @input="updateCompCost(idx)" placeholder="1"
                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-2 py-1 text-xs font-bold text-slate-900 dark:text-white">
                                        </div>
                                        <div class="col-span-3">
                                            <template x-if="comp.tipo_componente === 'insumo' && (comp.baseUnidad === 'kg' || comp.baseUnidad === 'g')">
                                                <select :name="`componentes[${idx}][unidad_ingresada]`" x-model="comp.unidad_ingresada" @change="updateCompCost(idx)"
                                                    class="w-full bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 rounded px-1 py-1 text-[10px] font-black text-amber-700 dark:text-amber-300 uppercase">
                                                    <option value="g" :selected="comp.unidad_ingresada === 'g'">G (GR.)</option>
                                                    <option value="kg" :selected="comp.unidad_ingresada === 'kg'">KG</option>
                                                </select>
                                            </template>
                                            <template x-if="comp.tipo_componente === 'insumo' && (comp.baseUnidad === 'litro' || comp.baseUnidad === 'l' || comp.baseUnidad === 'ml')">
                                                <select :name="`componentes[${idx}][unidad_ingresada]`" x-model="comp.unidad_ingresada" @change="updateCompCost(idx)"
                                                    class="w-full bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 rounded px-1 py-1 text-[10px] font-black text-amber-700 dark:text-amber-300 uppercase">
                                                    <option value="ml" :selected="comp.unidad_ingresada === 'ml'">ML</option>
                                                    <option value="litro" :selected="comp.unidad_ingresada === 'litro'">LITRO</option>
                                                </select>
                                            </template>
                                            <template x-if="comp.tipo_componente === 'insumo' && comp.baseUnidad && !['kg','g','litro','l','ml'].includes(comp.baseUnidad)">
                                                <div>
                                                    <span class="text-[9px] font-black px-1.5 py-1 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 uppercase block text-center truncate" x-text="comp.baseUnidad"></span>
                                                    <input type="hidden" :name="`componentes[${idx}][unidad_ingresada]`" :value="comp.baseUnidad">
                                                </div>
                                            </template>
                                            <template x-if="comp.tipo_componente === 'preparacion' && comp.prep_tipo === 'masa'">
                                                <select :name="`componentes[${idx}][gramos_por_tapa]`" x-model.number="comp.gramos_por_tapa" @change="updateCompCost(idx)"
                                                    class="w-full bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 rounded px-1 py-1 text-[10px] font-black text-rose-700 dark:text-rose-300 uppercase">
                                                    <option value="45">TAPA 45 G</option>
                                                    <option value="38">TAPA 38 G</option>
                                                </select>
                                            </template>
                                            <template x-if="comp.tipo_componente === 'preparacion' && comp.prep_tipo === 'masa'">
                                                <p class="col-span-12 text-[9px] font-bold text-rose-600 dark:text-rose-300 uppercase" x-text="detalleMasa(comp)"></p>
                                            </template>
                                            <template x-if="comp.tipo_componente === 'preparacion' && comp.prep_tipo === 'jigote'">
                                                <span class="text-[9px] font-black px-1.5 py-1 rounded bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 uppercase block text-center truncate">
                                                    PORCI?N
                                                </span>
                                            </template>
                                        </div>
                                        <div class="col-span-4 text-right">
                                            <span class="text-xs font-black text-amber-600 dark:text-amber-400" x-text="`BS. ${(comp.subtotal || 0).toFixed(3)}`"></span>
                                        </div>
                                        <div class="col-span-1 text-right">
                                            <button type="button" @click="removeComponente(idx)" class="text-slate-400 hover:text-rose-500 text-xs p-1">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Resumen en Vivo: Precio, Costo y Margen Bruto -->
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <span class="text-[9px] font-bold text-slate-500 uppercase block">PRECIO</span>
                                <span class="font-black text-slate-900 dark:text-white" x-text="`BS. ${(precioVenta || 0).toFixed(2)}`"></span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-rose-500 uppercase block">COSTO</span>
                                <span class="font-black text-rose-600 dark:text-rose-400" x-text="`BS. ${calcularCostoTotal().toFixed(2)}`"></span>
                            </div>
                            <div class="text-right">
                                <span class="text-[9px] font-bold text-slate-400 uppercase block">MARGEN BRUTO</span>
                                <span class="font-black px-2 py-0.5 rounded uppercase inline-block"
                                    :class="calcularMargenPorcentaje() >= 50 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300' : (calcularMargenPorcentaje() >= 30 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-300')"
                                    x-text="`BS. ${calcularMargenBruto().toFixed(2)} (${calcularMargenPorcentaje().toFixed(1)}%)`"></span>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="close()" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                                CANCELAR
                            </button>
                            <button type="submit" :disabled="saving"
                                class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-950 font-black text-xs uppercase shadow-sm flex items-center gap-1.5">
                                <i class="fa-solid" :class="saving ? 'fa-circle-notch fa-spin' : 'fa-save'"></i>
                                <span x-text="saving ? 'GUARDANDO...' : (editingId ? 'GUARDAR CAMBIOS' : 'CREAR SALTEÑA')"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- MODAL 3: CREAR / EDITAR PROMO / COMBO                      -->
        <!-- ========================================================== -->
        <div x-data="promoModal({
                storeUrl: '{{ route('promociones.store') }}',
                updateBaseUrl: '{{ url('/promociones') }}'
            })"
            @abrir-modal-promo.window="open($event.detail)"
            @keydown.escape.window="close()"
            x-show="isOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-3 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="close()"
                class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-black text-slate-900 dark:text-indigo-400 uppercase flex items-center gap-2">
                        <i class="fa-solid text-indigo-500" :class="editingId ? 'fa-pen' : 'fa-tags'"></i>
                        <span x-text="editingId ? 'EDITAR PROMO' : 'NUEVA PROMO'"></span>
                    </h2>
                    <button type="button" @click="close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <form :action="editingId ? `${updateBaseUrl}/${editingId}` : storeUrl" method="POST" class="p-5 space-y-4">
                    @csrf
                    <template x-if="editingId">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                            NOMBRE DE LA PROMO <span class="text-amber-500">*</span>
                        </label>
                        <input type="text" name="nombre" x-model="form.nombre" required placeholder='EJ. "3 X 10BS"'
                            @focus="$event.target.select()" @click="$event.target.select()"
                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                            SALTEÑA <span class="text-amber-500">*</span>
                        </label>
                        <select name="variante_id" x-model="form.variante_id" required
                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-indigo-500 focus:outline-none">
                            <option value="">SELECCIONAR SALTEÑA...</option>
                            @foreach($variantes as $v)
                                <option value="{{ $v->id }}">{{ strtoupper($v->nombre) }} (BS. {{ number_format($v->precio_venta, 2) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                UNIDADES <span class="text-amber-500">*</span>
                            </label>
                            <input type="number" min="2" step="1" name="unidades_por_paquete" x-model.number="form.unidades_por_paquete" required
                                @focus="$event.target.select()" @click="$event.target.select()"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                PRECIO COMBO (BS.) <span class="text-amber-500">*</span>
                            </label>
                            <input type="number" step="any" min="0.5" name="precio_paquete" x-model.number="form.precio_paquete" required
                                @focus="$event.target.select()" @click="$event.target.select()"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-indigo-600 dark:text-indigo-400 focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="close()" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold uppercase">
                            CANCELAR
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs uppercase shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-save"></i>
                            <span x-text="editingId ? 'GUARDAR CAMBIOS' : 'CREAR PROMO'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@section('scripts')
    <script>
        function recetasManager(config) {
            return {
                activeTab: config.activeTab || 'variantes',
                insumosList: config.insumos || [],
                preparacionesList: config.preparaciones || [],
                variantesList: config.variantes || [],
                promocionesList: config.promociones || [],
            };
        }

        function preparacionModal(urls) {
            let uidSeq = 1;
            const nextUid = () => 'pr_' + (uidSeq++);
            const normText = (s) => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            const normUnit = (u) => {
                const s = (u || 'unidad').toLowerCase().trim();
                if (['kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos'].includes(s)) return 'kg';
                if (['g', 'gr', 'gramo', 'gramos'].includes(s)) return 'g';
                if (['libra', 'libras', 'lb'].includes(s)) return 'libra';
                if (['cuartilla', 'cuartillas', 'ctll'].includes(s)) return 'cuartilla';
                if (['arroba', 'arrobas', 'arr'].includes(s)) return 'arroba';
                if (['quintal', 'quintales', 'qq'].includes(s)) return 'quintal';
                if (['litro', 'litros', 'lt', 'l'].includes(s)) return 'litro';
                if (['ml', 'mililitro', 'mililitros'].includes(s)) return 'ml';
                if (['unidad', 'unidades', 'und', 'u'].includes(s)) return 'unidad';
                if (['docena', 'docenas', 'doc'].includes(s)) return 'docena';
                if (['maple', 'maples', 'mpl'].includes(s)) return 'maple';
                if (['caja', 'cajas'].includes(s)) return 'caja';
                if (['sobre', 'sobres'].includes(s)) return 'sobre';
                if (['bolsa', 'bolsas'].includes(s)) return 'bolsa';
                if (['cucharilla', 'cucharillas', 'cdita', 'cditas'].includes(s)) return 'cucharilla';
                if (['cuchara', 'cucharas', 'cda', 'cdas'].includes(s)) return 'cuchara';
                if (['bs', 'bs.', 'boliviano', 'bolivianos'].includes(s)) return 'bs';
                return s;
            };
            const pesoKg = { kg: 1, g: 0.001, libra: 0.5, cuartilla: 2.875, arroba: 11.5, quintal: 46 };
            const volLt = { litro: 1, ml: 0.001 };
            const contU = { unidad: 1, docena: 12, maple: 30 };
            const fmtNum = (n, dec = 2) => {
                const val = Math.round((parseFloat(n) || 0) * Math.pow(10, dec)) / Math.pow(10, dec);
                return String(val);
            };

            return {
                storeUrl: urls.storeUrl,
                updateBaseUrl: urls.updateBaseUrl,
                isOpen: false,
                editingId: null,
                tipoPreparacion: 'masa',
                nombre: '',
                rinde: 30,
                rows: [],
                searchInsumo: '',
                dropdownOpen: false,

                isWeightUnit(u) {
                    return Object.prototype.hasOwnProperty.call(pesoKg, normUnit(u));
                },
                isVolumeUnit(u) {
                    return Object.prototype.hasOwnProperty.call(volLt, normUnit(u));
                },
                isPackCountUnit(u) {
                    return ['docena', 'maple'].includes(normUnit(u));
                },
                shortUnit(u) {
                    const s = normUnit(u);
                    const map = { kg: 'kg', g: 'g', litro: 'lt', ml: 'ml', unidad: 'u', docena: 'doc', maple: 'mpl', cuartilla: 'ctll', arroba: 'arr', quintal: 'qq', libra: 'lb', lata: 'lata', sobre: 'sobre', bolsa: 'bolsa', caja: 'caja', cucharilla: 'cdita', cuchara: 'cda', bs: 'bs' };
                    return map[s] || s;
                },
                unitOptionsForRow(row) {
                    const base = normUnit(row.baseUnidad);
                    const opts = [];
                    const add = (value, label) => {
                        if (!opts.some(o => o.value === value)) {
                            opts.push({ value, label });
                        }
                    };

                    if (this.isWeightUnit(base)) {
                        add('kg', 'KG');
                        add('g', 'G');
                    } else if (this.isVolumeUnit(base)) {
                        add('ml', 'ML');
                        add('litro', 'LT');
                    } else if (this.isPackCountUnit(base)) {
                        add('unidad', 'U');
                        add(base, this.shortUnit(base).toUpperCase());
                    } else if (base) {
                        add(base, this.shortUnit(base).toUpperCase());
                    }

                    (row.custom_unidades || []).forEach(cu => {
                        if (cu && cu.nombre && cu.factor_base > 0) {
                            add(normUnit(cu.nombre), cu.nombre.toUpperCase());
                        }
                    });

                    add('bs', 'BS. (VALOR)');
                    return opts;
                },
                customFactorForRow(row, unitName) {
                    const target = normUnit(unitName);
                    const found = (row.custom_unidades || []).find(cu => normUnit(cu.nombre) === target);
                    return found ? (parseFloat(found.factor_base) || 0) : 0;
                },
                hintEquivRow(row) {
                    const cant = parseFloat(row.cantidad_usada) || 0;
                    if (cant <= 0) return '';
                    const ing = normUnit(row.unidad_ingresada);
                    const base = normUnit(row.baseUnidad);

                    if (ing === 'bs') {
                        const pb = parseFloat(row.precio_bruto) || 0;
                        if (pb <= 0) return 'fijo · sin precio aún';
                        const cantBase = cant / pb;
                        if (pesoKg[base]) {
                            const kg = cantBase * pesoKg[base];
                            return kg < 1 ? `≈ ${fmtNum(kg * 1000, 1)} g` : `≈ ${fmtNum(kg, 3)} kg`;
                        }
                        if (volLt[base]) {
                            const lt = cantBase * volLt[base];
                            return lt < 1 ? `≈ ${fmtNum(lt * 1000, 1)} ml` : `≈ ${fmtNum(lt, 3)} lt`;
                        }
                        return `≈ ${fmtNum(cantBase, 3)} ${this.shortUnit(base)}`;
                    }

                    const cf = this.customFactorForRow(row, ing);
                    if (cf > 0) {
                        const cantBase = cant * cf;
                        if (pesoKg[base]) {
                            const kg = cantBase * pesoKg[base];
                            return kg < 1 ? `= ${fmtNum(kg * 1000, 1)} g` : `= ${fmtNum(kg, 3)} kg`;
                        }
                        return `= ${fmtNum(cantBase, 2)} ${this.shortUnit(base)}`;
                    }
                    return '';
                },
                isSelected(insumoId) {
                    return this.rows.some(r => String(r.insumo_id) === String(insumoId));
                },
                filteredInsumos() {
                    const q = normText(this.searchInsumo);
                    if (!q) return [];
                    const list = this.insumosList || [];
                    return list.filter(ins => normText(ins.nombre).includes(q));
                },
                toggleInsumo(ins) {
                    const existIdx = this.rows.findIndex(r => String(r.insumo_id) === String(ins.id));
                    if (existIdx !== -1) {
                        this.rows.splice(existIdx, 1);
                    } else {
                        const u = normUnit(ins.unidad_medida);
                        let unidadDefault = u;
                        if (['quintal', 'arroba', 'cuartilla', 'libra'].includes(u)) unidadDefault = 'kg';
                        else if (u === 'kg') unidadDefault = 'g';
                        else if (u === 'litro') unidadDefault = 'ml';
                        else if (['docena', 'maple'].includes(u)) unidadDefault = 'unidad';

                        this.rows.push({
                            _uid: nextUid(),
                            insumo_id: String(ins.id),
                            nombre: ins.nombre,
                            cantidad_usada: '',
                            baseUnidad: u,
                            unidad_ingresada: unidadDefault,
                            custom_unidades: ins.unidades || [],
                            ultimo_precio: parseFloat(ins.ultimo_precio) || 0,
                            precio_bruto: parseFloat(ins.precio_bruto) || 0,
                            rendimiento: parseFloat(ins.rendimiento_porcentaje) || 100,
                        });
                    }
                    this.searchInsumo = '';
                    this.dropdownOpen = false;
                    this.$nextTick(() => this.$refs.searchInsumoInput?.focus());
                },
                seleccionarPrimero() {
                    const list = this.filteredInsumos();
                    const primeroNoElegido = list.find(ins => !this.isSelected(ins.id)) || list[0];
                    if (primeroNoElegido && !this.isSelected(primeroNoElegido.id)) {
                        this.toggleInsumo(primeroNoElegido);
                    }
                },
                open(prepId) {
                    this.searchInsumo = '';
                    this.dropdownOpen = false;
                    if (prepId) {
                        const p = this.preparacionesList.find(item => String(item.id) === String(prepId));
                        if (!p) return;
                        this.editingId = p.id;
                        this.tipoPreparacion = p.tipo_preparacion || 'masa';
                        this.nombre = p.nombre || '';
                        this.rinde = parseFloat(p.rinde_cantidad) || 1;
                        this.rows = (p.insumos || []).map(r => {
                            const ins = this.insumosList.find(i => String(i.id) === String(r.insumo_id));
                            const baseUnidad = ins ? normUnit(ins.unidad_medida) : '';
                            const cantBase = parseFloat(r.cantidad_usada) || 0;
                            let unidadIngresada = r.unidad_ingresada ? normUnit(r.unidad_ingresada) : baseUnidad;
                            let cantMostrar = r.cantidad_ingresada !== null && r.cantidad_ingresada !== undefined ? parseFloat(r.cantidad_ingresada) : cantBase;

                            if ((r.modo_calculo || 'cantidad') === 'monto_bs') {
                                unidadIngresada = 'bs';
                                cantMostrar = parseFloat(r.monto_fijo_bs) || cantMostrar;
                            } else if (!r.unidad_ingresada) {
                                if (this.isWeightUnit(baseUnidad)) {
                                    const kgTotal = cantBase * (pesoKg[baseUnidad] || 1);
                                    if (kgTotal > 0 && kgTotal < 1) {
                                        unidadIngresada = 'g';
                                        cantMostrar = Math.round(kgTotal * 1000 * 100) / 100;
                                    } else {
                                        unidadIngresada = 'kg';
                                        cantMostrar = Math.round(kgTotal * 1000) / 1000;
                                    }
                                } else if (this.isVolumeUnit(baseUnidad)) {
                                    const ltTotal = cantBase * (volLt[baseUnidad] || 1);
                                    if (ltTotal > 0 && ltTotal < 1) {
                                        unidadIngresada = 'ml';
                                        cantMostrar = Math.round(ltTotal * 1000 * 100) / 100;
                                    } else {
                                        unidadIngresada = 'litro';
                                        cantMostrar = Math.round(ltTotal * 1000) / 1000;
                                    }
                                } else if (this.isPackCountUnit(baseUnidad)) {
                                    const udsTotal = cantBase * (contU[baseUnidad] || 1);
                                    unidadIngresada = 'unidad';
                                    cantMostrar = Math.round(udsTotal * 100) / 100;
                                }
                            }

                            return {
                                _uid: nextUid(),
                                insumo_id: r.insumo_id ? String(r.insumo_id) : '',
                                nombre: ins ? ins.nombre : 'INSUMO',
                                cantidad_usada: cantMostrar,
                                baseUnidad: baseUnidad,
                                unidad_ingresada: unidadIngresada,
                                custom_unidades: ins ? (ins.unidades || []) : [],
                                ultimo_precio: ins ? (parseFloat(ins.ultimo_precio) || 0) : 0,
                                precio_bruto: ins ? (parseFloat(ins.precio_bruto) || 0) : 0,
                                rendimiento: ins ? (parseFloat(ins.rendimiento_porcentaje) || 100) : 100,
                            };
                        });
                    } else {
                        this.editingId = null;
                        this.tipoPreparacion = 'masa';
                        this.nombre = '';
                        this.rinde = 30;
                        this.rows = [];
                    }
                    this.isOpen = true;
                },
                close() {
                    this.dropdownOpen = false;
                    this.isOpen = false;
                },
                removeRow(idx) {
                    this.rows.splice(idx, 1);
                },
                cantidadEnUnidadBase(row) {
                    const cant = parseFloat(row.cantidad_usada) || 0;
                    const ing = normUnit(row.unidad_ingresada);
                    const base = normUnit(row.baseUnidad);
                    if (cant <= 0 || !base || ing === 'bs') return 0;
                    const cf = this.customFactorForRow(row, ing);
                    if (cf > 0) return cant * cf;
                    if (pesoKg[ing] && pesoKg[base]) return cant * (pesoKg[ing] / pesoKg[base]);
                    if (volLt[ing] && volLt[base]) return cant * (volLt[ing] / volLt[base]);
                    if (contU[ing] && contU[base]) return cant * (contU[ing] / contU[base]);
                    return cant;
                },
                resumenMermaRow(row) {
                    const cant = parseFloat(row.cantidad_usada) || 0;
                    const rend = parseFloat(row.rendimiento) || 100;
                    if (cant <= 0 || rend >= 100 || normUnit(row.unidad_ingresada) === 'bs') return '';
                    const bruto = cant / (rend / 100);
                    const uTxt = this.shortUnit(row.unidad_ingresada);
                    return `${fmtNum(cant, 2)} ${uTxt} limpio → ${fmtNum(bruto, 2)} ${uTxt} bruto (${fmtNum(rend, 1)}% útil)`;
                },
                calcularSubtotalRow(row) {
                    if (normUnit(row.unidad_ingresada) === 'bs') {
                        return parseFloat(row.cantidad_usada) || 0;
                    }
                    const cantBase = this.cantidadEnUnidadBase(row);
                    const precioNeto = parseFloat(row.ultimo_precio) || 0;
                    return cantBase * precioNeto;
                },
                calcularTotalLote() {
                    return this.rows.reduce((acc, r) => acc + this.calcularSubtotalRow(r), 0);
                },
                calcularCostoUnitario() {
                    const r = parseFloat(this.rinde) || 1;
                    return r > 0 ? (this.calcularTotalLote() / r) : 0;
                }
            };
        }

        function varianteModal(urls) {
            let uidSeq = 1;
            const nextUid = () => 'vc_' + (uidSeq++);

            return {
                storeUrl: urls.storeUrl,
                updateBaseUrl: urls.updateBaseUrl,
                isOpen: false,
                editingId: null,
                precioOriginal: 0,
                motivoPrecio: '',
                nombre: '',
                precioVenta: 8.00,
                saving: false,
                alertType: '',
                alertMessage: '',
                componentes: [],
                open(varianteId) {
                    this.alertMessage = '';
                    this.alertType = '';
                    this.saving = false;
                    this.motivoPrecio = '';

                    if (varianteId) {
                        const v = this.variantesList.find(item => String(item.id) === String(varianteId));
                        if (!v) return;

                        this.editingId = v.id;
                        this.nombre = v.nombre;
                        this.precioVenta = parseFloat(v.precio_venta) || 0;
                        this.precioOriginal = this.precioVenta;

                        this.componentes = (v.componentes || []).map(c => {
                            const tipo = c.tipo_componente || 'insumo';
                            const cantBase = parseFloat(c.cantidad_usada) || 0;

                            if (tipo === 'preparacion') {
                                return {
                                    _uid: nextUid(),
                                    tipo_componente: 'preparacion',
                                    preparacion_id: c.preparacion_id ? String(c.preparacion_id) : '',
                                    insumo_id: '',
                                    cantidad_usada: cantBase || 1,
                                    prep_tipo: (this.preparacionesList.find(p => String(p.id) === String(c.preparacion_id)) || {}).tipo_preparacion || 'masa',
                                    gramos_por_tapa: parseFloat(c.gramos_por_tapa) || 45,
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
                        this.componentes.forEach((_, idx) => this.updateCompCost(idx));
                    } else {
                        this.editingId = null;
                        this.nombre = '';
                        this.precioVenta = 8.00;
                        this.precioOriginal = 8.00;
                        this.componentes = [
                            { _uid: nextUid(), tipo_componente: 'preparacion', preparacion_id: '', insumo_id: '', cantidad_usada: 1, prep_tipo: 'masa', gramos_por_tapa: 45, baseUnidad: 'porcion', unidad_ingresada: 'porcion', subtotal: 0 },
                            { _uid: nextUid(), tipo_componente: 'insumo', preparacion_id: '', insumo_id: '', cantidad_usada: 1, baseUnidad: '', unidad_ingresada: '', subtotal: 0 }
                        ];
                    }
                    this.isOpen = true;
                },
                close() {
                    this.isOpen = false;
                },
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
                    comp.prep_tipo = '';
                    comp.gramos_por_tapa = 45;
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
                        const prep = this.preparacionesList.find(p => String(p.id) === String(comp.preparacion_id));
                        comp.prep_tipo = prep ? prep.tipo_preparacion : '';
                        comp.gramos_por_tapa = 45;
                        comp.baseUnidad = 'porcion';
                        comp.unidad_ingresada = 'porcion';
                    }
                    this.updateCompCost(idx);
                },
                detalleMasa(comp) {
                    const prep = this.preparacionesList.find(p => String(p.id) === String(comp.preparacion_id));
                    const cantidad = parseFloat(comp.cantidad_usada) || 1;
                    const costo = (parseFloat(comp.subtotal) || 0) / cantidad;
                    return prep ? `${prep.nombre} - tapa ${parseFloat(comp.gramos_por_tapa) || 45} g - BS. ${costo.toFixed(3)} por tapa (base 45 g: BS. ${(parseFloat(prep.costo_unitario) || 0).toFixed(3)})` : 'Elige una masa y luego el gramaje de la tapa.';
                },
                updateCompCost(idx) {
                    const comp = this.componentes[idx];
                    if (!comp) return;
                    const cant = parseFloat(comp.cantidad_usada) || 0;
                    let subtotal = 0;

                    if (comp.tipo_componente === 'preparacion') {
                        const prep = this.preparacionesList.find(p => String(p.id) === String(comp.preparacion_id));
                        if (prep) {
                            const costoPrep = parseFloat(prep.costo_unitario) || 0;
                            subtotal = cant * costoPrep * (prep.tipo_preparacion === 'masa' ? ((parseFloat(comp.gramos_por_tapa) || 45) / 45) : 1);
                        }
                    } else if (comp.tipo_componente === 'insumo') {
                        const ins = this.insumosList.find(i => String(i.id) === String(comp.insumo_id));
                        if (ins) {
                            const unitCost = parseFloat(ins.ultimo_precio) || 0;
                            let cantEnBase = cant;
                            if (comp.baseUnidad === 'kg' && comp.unidad_ingresada === 'g') cantEnBase = cant / 1000;
                            else if (comp.baseUnidad === 'g' && comp.unidad_ingresada === 'kg') cantEnBase = cant * 1000;
                            else if ((comp.baseUnidad === 'litro' || comp.baseUnidad === 'l') && comp.unidad_ingresada === 'ml') cantEnBase = cant / 1000;
                            else if (comp.baseUnidad === 'ml' && (comp.unidad_ingresada === 'litro' || comp.unidad_ingresada === 'l')) cantEnBase = cant * 1000;
                            subtotal = cantEnBase * unitCost;
                        }
                    }
                    comp.subtotal = subtotal;
                },
                calcularCostoTotal() {
                    return this.componentes.reduce((acc, c) => acc + (parseFloat(c.subtotal) || 0), 0);
                },
                calcularMargenBruto() {
                    return (parseFloat(this.precioVenta) || 0) - this.calcularCostoTotal();
                },
                calcularMargenPorcentaje() {
                    const pv = parseFloat(this.precioVenta) || 0;
                    return pv <= 0 ? 0 : (this.calcularMargenBruto() / pv) * 100;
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
                        try { data = await response.json(); } catch (err) {}
                        if (response.ok && data && data.success) {
                            this.alertType = 'success';
                            this.alertMessage = data.message || 'Salteña guardada correctamente.';
                            setTimeout(() => { window.location.href = '?tab=variantes'; }, 550);
                        } else {
                            this.alertType = 'error';
                            this.alertMessage = (data && data.error) ? data.error : 'Error al guardar.';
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

        function promoModal(urls) {
            return {
                storeUrl: urls.storeUrl,
                updateBaseUrl: urls.updateBaseUrl,
                isOpen: false,
                editingId: null,
                form: {
                    nombre: '',
                    variante_id: '',
                    unidades_por_paquete: 3,
                    precio_paquete: 10
                },
                open(promoId) {
                    if (promoId) {
                        const pr = this.promocionesList.find(item => String(item.id) === String(promoId));
                        if (!pr) return;
                        this.editingId = pr.id;
                        this.form = {
                            nombre: pr.nombre,
                            variante_id: String(pr.variante_id || ''),
                            unidades_por_paquete: pr.unidades_por_paquete || 3,
                            precio_paquete: pr.precio_paquete || 10
                        };
                    } else {
                        this.editingId = null;
                        this.form = { nombre: '', variante_id: '', unidades_por_paquete: 3, precio_paquete: 10 };
                    }
                    this.isOpen = true;
                },
                close() {
                    this.isOpen = false;
                }
            };
        }
    </script>
@endsection
