@extends('layouts.app')

@section('title', 'COMPRAS — SALTEÑAS')

@section('content')
    <div class="space-y-5" x-data="compraForm()"
        x-effect="document.body.style.overflow = modalOpen ? 'hidden' : ''"
        @keydown.escape.window="closeModal()">
        @include('partials.caja-tabs', ['active' => 'compras'])

        <!-- Header Principal + Botón CRUD Tradicional -->
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                    <i class="fa-solid fa-cart-shopping text-cyan-600 dark:text-cyan-400"></i> COMPRAS
                </h1>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase mt-0.5">
                    HISTORIAL DE COMPRAS Y GASTOS DE MATERIA PRIMA
                </p>
            </div>
            <button type="button" @click="openModal()"
                class="px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                <i class="fa-solid fa-plus"></i>
                <span>NUEVA COMPRA</span>
            </button>
        </div>

        <!-- KPI Cards: Compras de Hoy y del Mes Lado a Lado -->
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 rounded-xl shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest block mb-1">
                        🛒 COMPRAS DE HOY
                    </span>
                    <span class="text-xl sm:text-2xl font-black text-rose-600 dark:text-rose-400 tracking-tight">
                        Bs. {{ number_format($totalComprasHoy, 2) }}
                    </span>
                </div>
                <div class="hidden sm:flex p-3 bg-rose-50 dark:bg-rose-500/10 rounded-xl text-rose-600 dark:text-rose-400">
                    <i class="fa-solid fa-calendar-day text-xl"></i>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 rounded-xl shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest block mb-1">
                        📅 TOTAL ESTE MES
                    </span>
                    <span class="text-xl sm:text-2xl font-black text-cyan-600 dark:text-cyan-400 tracking-tight">
                        Bs. {{ number_format($totalComprasMes, 2) }}
                    </span>
                </div>
                <div class="hidden sm:flex p-3 bg-cyan-50 dark:bg-cyan-500/10 rounded-xl text-cyan-600 dark:text-cyan-400">
                    <i class="fa-solid fa-receipt text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Modal CRUD: Registrar Nueva Compra (PC y Móvil) -->
        <div x-show="modalOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-2 sm:p-4 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="closeModal()"
                class="w-full max-w-4xl max-h-[92vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <!-- Cabecera Fija del Modal -->
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-cyan-400 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-cart-plus text-cyan-500"></i> REGISTRAR NUEVA COMPRA
                    </h2>
                    <button type="button" @click="closeModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <!-- Cuerpo Scrollable del Modal -->
                <div class="p-4 sm:p-5 overflow-y-auto space-y-4">
                    <form action="{{ route('compras.store') }}" method="POST" class="space-y-4">
                        @csrf

                        <!-- Cabecera de la Compra -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                                    FECHA <span class="text-amber-500">*</span>
                                </label>
                                <input type="date" name="fecha" required value="{{ \Carbon\Carbon::now('America/La_Paz')->format('Y-m-d') }}"
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 focus:border-cyan-500 focus:outline-none">
                            </div>

                            <!-- Forma de Pago (Efectivo o QR) -->
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                                    FORMA DE PAGO <span class="text-amber-500">*</span>
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="cursor-pointer border rounded-lg p-2 flex items-center justify-center gap-1.5 transition-all text-xs font-black uppercase"
                                        :class="metodoPago === 'efectivo' ? 'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-500 text-emerald-700 dark:text-emerald-400' : 'bg-slate-50 dark:bg-slate-950 border-slate-300 dark:border-slate-700 text-slate-500'">
                                        <input type="radio" name="metodo_pago" value="efectivo" x-model="metodoPago" class="sr-only">
                                        <i class="fa-solid fa-money-bill-wave text-emerald-500"></i>
                                        <span>EFECTIVO</span>
                                    </label>

                                    <label class="cursor-pointer border rounded-lg p-2 flex items-center justify-center gap-1.5 transition-all text-xs font-black uppercase"
                                        :class="metodoPago === 'qr' ? 'bg-purple-50 dark:bg-purple-500/10 border-purple-500 text-purple-700 dark:text-purple-400' : 'bg-slate-50 dark:bg-slate-950 border-slate-300 dark:border-slate-700 text-slate-500'">
                                        <input type="radio" name="metodo_pago" value="qr" x-model="metodoPago" class="sr-only">
                                        <i class="fa-solid fa-qrcode text-purple-500"></i>
                                        <span>QR</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Bloque Compacto: Seleccionar Insumo y Agregar -->
                        <div class="bg-slate-50 dark:bg-slate-950 p-3.5 rounded-xl border border-cyan-500/30 dark:border-cyan-500/20 space-y-3">
                            <!-- Buscador de Insumo (Siempre visible primero) -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-[10px] font-black uppercase text-cyan-600 dark:text-cyan-400">
                                        INSUMO <span class="text-amber-500">*</span>
                                    </label>
                                    <!-- Switch Directo vs Envase: solo visible cuando ya eligió un insumo -->
                                    <div x-show="hasSelectedInsumo()" x-cloak class="inline-flex rounded-lg p-0.5 bg-slate-200 dark:bg-slate-800 text-[9px] font-black uppercase">
                                        <button type="button" @click="setModoEnvase(false)"
                                            :class="!inputItem.modo_envase ? 'bg-cyan-600 text-white' : 'text-slate-600 dark:text-slate-400'"
                                            class="px-2 py-0.5 rounded transition-all">DIRECTO</button>
                                        <button type="button" @click="setModoEnvase(true)"
                                            :class="inputItem.modo_envase ? 'bg-cyan-600 text-white' : 'text-slate-600 dark:text-slate-400'"
                                            class="px-2 py-0.5 rounded transition-all">ENVASE / PACK</button>
                                    </div>
                                </div>

                                <input type="text" id="input-insumo-nombre" list="datalist-insumos" x-model="inputItem.nombre"
                                    @focus="$event.target.select()" @click="$event.target.select()"
                                    @input="onInputNombreChange()" @change="onInputNombreChange()"
                                    @keydown.enter.prevent="agregarItem()"
                                    placeholder="ESCRIBE O ELIGE UN INSUMO (EJ. HARINA, QUESO, PAPA)..."
                                    class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase focus:border-cyan-500 focus:outline-none">

                                <!-- Solo avisar si es un insumo nuevo por crear -->
                                <div x-show="inputItem.es_nuevo && hasSelectedInsumo()" x-cloak class="text-[10px]">
                                    <span class="font-extrabold text-cyan-600 dark:text-cyan-400 uppercase flex items-center gap-1">
                                        <i class="fa-solid fa-circle-plus"></i> INSUMO NUEVO — ELIGE SU MEDIDA
                                    </span>
                                </div>
                            </div>

                            <!-- Campos Dinámicos: SOLO aparecen una vez elegido o escrito el insumo -->
                            <div x-show="hasSelectedInsumo()" x-cloak class="space-y-3 pt-2 border-t border-slate-200 dark:border-slate-800">

                                <!-- VISTA 1: Modo Directo -->
                                <template x-if="!inputItem.modo_envase">
                                    <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                                        <!-- Medida: SOLO se elige si el insumo es NUEVO (los existentes heredan su medida) -->
                                        <template x-if="inputItem.es_nuevo">
                                            <div class="col-span-2 sm:col-span-3">
                                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                                                    MEDIDA <span class="text-amber-500">*</span>
                                                </label>
                                                <select x-model="inputItem.unidad_medida" @change="onUnidadMedidaChange()"
                                                    class="w-full bg-white dark:bg-slate-900 border border-cyan-400 dark:border-cyan-700 rounded-lg px-2 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase focus:outline-none">
                                                    <option value="kg">KG</option>
                                                    <option value="g">G</option>
                                                    <option value="libra">LIBRA</option>
                                                    <option value="cuartilla">CUARTILLA</option>
                                                    <option value="arroba">ARROBA</option>
                                                    <option value="quintal">QUINTAL</option>
                                                    <option value="litro">LT</option>
                                                    <option value="ml">ML</option>
                                                    <option value="unidad">UNIDAD</option>
                                                    <option value="caldito">CALDITO</option>
                                                    <option value="cajita">CAJITA</option>
                                                    <option value="sobre">SOBRE</option>
                                                    <option value="bolsa">BOLSA</option>
                                                    <option value="caja">CAJA</option>
                                                    <option value="docena">DOCENA</option>
                                                    <option value="maple">MAPLE</option>
                                                    <option value="paquete">PAQUETE</option>
                                                    <option value="lata">LATA</option>
                                                    <option value="cucharilla">CUCHARILLA</option>
                                                </select>
                                            </div>
                                        </template>

                                        <!-- Cantidad / Peso / Cuartillas / Arrobas (etiqueta dinámica según medida) -->
                                        <div :class="isMercadoWeightMode() ? 'col-span-2 sm:col-span-4' : (inputItem.es_nuevo ? 'col-span-2 sm:col-span-3' : 'col-span-2 sm:col-span-4')">
                                            <div class="flex items-center justify-between gap-1 mb-1">
                                                <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 truncate">
                                                    <span x-text="getCantidadLabel()"></span> <span class="text-amber-500">*</span>
                                                </label>
                                                <!-- Selector dinámico de presentación: incluye estándar + presentaciones personalizadas del insumo -->
                                                <template x-if="getPurchaseModeOptions().length > 1">
                                                    <select :value="inputItem.input_mode" @change="setUnitMode($event.target.value)"
                                                        class="bg-cyan-50 dark:bg-cyan-950/60 border border-cyan-300 dark:border-cyan-700 rounded px-1.5 py-0.5 text-[9px] font-black text-cyan-700 dark:text-cyan-300 uppercase focus:outline-none">
                                                        <template x-for="opt in getPurchaseModeOptions()" :key="opt.value">
                                                            <option :value="opt.value" x-text="opt.label"></option>
                                                        </template>
                                                    </select>
                                                </template>
                                            </div>
                                            <input type="number" step="any" min="0.001" x-model="inputItem.raw_cantidad"
                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                @input="onCantidadChange()"
                                                @keydown.enter.prevent="agregarItem()"
                                                :placeholder="getCantidadPlaceholder()"
                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-cyan-500 focus:outline-none">
                                        </div>

                                        <!-- PESO REAL EN BALANZA (Solo cuando compra por Cuartilla / Arroba / Quintal / Libra) -->
                                        <template x-if="isMercadoWeightMode()">
                                            <div class="col-span-2 sm:col-span-3">
                                                <label class="block text-[10px] font-bold uppercase text-amber-600 dark:text-amber-400 mb-1" title="Si la pesaste en tu balanza, pon el peso real aquí">
                                                    ⚖️ PESO REAL (KG)
                                                </label>
                                                <input type="number" step="any" min="0.001" x-model="inputItem.peso_real_kg"
                                                    @focus="$event.target.select()" @click="$event.target.select()"
                                                    @keydown.enter.prevent="agregarItem()"
                                                    placeholder="Ej. 2.55"
                                                    class="w-full bg-amber-50/60 dark:bg-amber-950/20 border border-amber-300 dark:border-amber-700/70 rounded-lg px-2.5 py-2 text-xs font-black text-amber-700 dark:text-amber-300 focus:border-amber-500 focus:outline-none">
                                            </div>
                                        </template>

                                        <!-- Total Pagado (Campo Principal — lo que pagaste a la vendedora) -->
                                        <div :class="isMercadoWeightMode() ? 'col-span-1 sm:col-span-3' : (inputItem.es_nuevo ? 'col-span-1 sm:col-span-3' : 'col-span-1 sm:col-span-4')">
                                            <label class="block text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400 mb-1">
                                                TOTAL PAGADO (BS.) <span class="text-amber-500">*</span>
                                            </label>
                                            <input type="number" step="any" min="0.01" x-model="inputItem.total_pagado"
                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                @input="onTotalPagadoChange()"
                                                @keydown.enter.prevent="agregarItem()" placeholder="Ej. 20.00"
                                                class="w-full bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-400 dark:border-emerald-700 rounded-lg px-2.5 py-2 text-xs font-black text-emerald-700 dark:text-emerald-400 focus:border-emerald-500 focus:outline-none">
                                        </div>

                                        <!-- Precio Unitario (Calculado automáticamente o editable si ya sabes el precio c/u) -->
                                        <div :class="isMercadoWeightMode() ? 'col-span-1 sm:col-span-2' : (inputItem.es_nuevo ? 'col-span-1 sm:col-span-3' : 'col-span-1 sm:col-span-4')">
                                            <label class="block text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500 mb-1 truncate">
                                                <span x-text="getPrecioLabel()"></span>
                                            </label>
                                            <input type="number" step="any" min="0.0001" x-model="inputItem.precio_unitario"
                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                @input="onPrecioChange()"
                                                @keydown.enter.prevent="agregarItem()" placeholder="Auto"
                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-cyan-500 focus:outline-none">
                                        </div>
                                    </div>
                                </template>

                                <!-- VISTA 2: Modo Por Envase / Lata / Pack -->
                                <template x-if="inputItem.modo_envase">
                                    <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                                        <div class="col-span-1 sm:col-span-3">
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">ENVASE</label>
                                            <select x-model="inputItem.envase_tipo" @change="calcEnvase()"
                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2 py-2 text-xs font-bold text-slate-900 dark:text-white uppercase">
                                                <option value="lata">LATA</option>
                                                <option value="caja">CAJA</option>
                                                <option value="paquete">PAQUETE</option>
                                                <option value="bolsa">BOLSA</option>
                                                <option value="botella">BOTELLA</option>
                                                <option value="frasco">FRASCO</option>
                                                <option value="quintal">QUINTAL</option>
                                            </select>
                                        </div>

                                        <div class="col-span-1 sm:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">
                                                <span x-text="inputItem.envase_tipo.toUpperCase() + 'S'"></span>
                                            </label>
                                            <input type="number" step="any" min="1" x-model="inputItem.envase_cant"
                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                @input="calcEnvase()" @keydown.enter.prevent="agregarItem()" placeholder="1"
                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-black text-center text-slate-900 dark:text-white">
                                        </div>

                                        <div class="col-span-1 sm:col-span-3">
                                            <div class="flex items-center justify-between mb-1">
                                                <label class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">PESO C/U</label>
                                                <div class="inline-flex rounded p-0.5 bg-slate-200 dark:bg-slate-800 text-[9px] font-black uppercase">
                                                    <button type="button" @click="inputItem.envase_unidad_contenido = 'g'; calcEnvase()"
                                                        :class="inputItem.envase_unidad_contenido === 'g' ? 'bg-cyan-600 text-white' : 'text-slate-500'" class="px-1 rounded">G</button>
                                                    <button type="button" @click="inputItem.envase_unidad_contenido = 'ml'; calcEnvase()"
                                                        :class="inputItem.envase_unidad_contenido === 'ml' ? 'bg-cyan-600 text-white' : 'text-slate-500'" class="px-1 rounded">ML</button>
                                                    <button type="button" @click="inputItem.envase_unidad_contenido = 'kg'; calcEnvase()"
                                                        :class="inputItem.envase_unidad_contenido === 'kg' ? 'bg-cyan-600 text-white' : 'text-slate-500'" class="px-1 rounded">KG</button>
                                                </div>
                                            </div>
                                            <input type="number" step="any" min="0.001" x-model="inputItem.envase_contenido"
                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                @input="calcEnvase()" @keydown.enter.prevent="agregarItem()" placeholder="170"
                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-900 dark:text-white">
                                        </div>

                                        <div class="col-span-1 sm:col-span-4">
                                            <div class="flex items-center justify-between mb-1">
                                                <label class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400"
                                                    x-text="inputItem.envase_precio_modo === 'por_envase' ? 'PRECIO C/U' : 'TOTAL LOTE'"></label>
                                                <button type="button" @click="toggleEnvasePrecioModo()"
                                                    class="text-[9px] font-extrabold text-cyan-600 dark:text-cyan-400 underline uppercase"
                                                    x-text="inputItem.envase_precio_modo === 'por_envase' ? 'A Total' : 'A c/u'"></button>
                                            </div>
                                            <input type="number" step="any" min="0.01" x-model="inputItem.envase_precio_input"
                                                @focus="$event.target.select()" @click="$event.target.select()"
                                                @input="calcEnvase()" @keydown.enter.prevent="agregarItem()" placeholder="0.00"
                                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-slate-900 dark:text-white">
                                        </div>
                                    </div>
                                </template>

                                <!-- Atajos Rápidos (solo si aplica a la medida actual) -->
                                <template x-if="!inputItem.modo_envase && ((inputItem.unidad_medida === 'kg' && ['kg', 'g'].includes(inputItem.input_mode)) || inputItem.unidad_medida === 'litro' || inputItem.unidad_medida === 'docena')">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <template x-if="inputItem.unidad_medida === 'kg'">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <button type="button" @click="setQuickWeight('0.25', '250')" class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 text-amber-700 dark:text-amber-300 text-[10px] font-black uppercase">¼ Kg</button>
                                                <button type="button" @click="setQuickWeight('0.5', '500')" class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 text-amber-700 dark:text-amber-300 text-[10px] font-black uppercase">½ Kg</button>
                                                <button type="button" @click="setQuickWeight('0.75', '750')" class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 text-amber-700 dark:text-amber-300 text-[10px] font-black uppercase">¾ Kg</button>
                                                <button type="button" @click="setQuickWeight('1', '1000')" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-[10px] font-black uppercase">1 Kg</button>
                                                <button type="button" @click="setQuickWeight('2', '2000')" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-[10px] font-black uppercase">2 Kg</button>
                                            </div>
                                        </template>
                                        <template x-if="inputItem.unidad_medida === 'litro'">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <button type="button" @click="setQuickVolume('0.25', '250')" class="px-2 py-0.5 rounded bg-purple-50 dark:bg-purple-950/50 border border-purple-300 dark:border-purple-700 text-purple-700 dark:text-purple-300 text-[10px] font-black uppercase">¼ L</button>
                                                <button type="button" @click="setQuickVolume('0.5', '500')" class="px-2 py-0.5 rounded bg-purple-50 dark:bg-purple-950/50 border border-purple-300 dark:border-purple-700 text-purple-700 dark:text-purple-300 text-[10px] font-black uppercase">½ L</button>
                                                <button type="button" @click="setQuickVolume('1', '1000')" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-[10px] font-black uppercase">1 L</button>
                                            </div>
                                        </template>
                                        <template x-if="inputItem.unidad_medida === 'docena'">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <button type="button" @click="setQuickDocena('0.5')" class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 text-amber-700 dark:text-amber-300 text-[10px] font-black uppercase">½ Doc.</button>
                                                <button type="button" @click="setQuickDocena('1')" class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 text-amber-700 dark:text-amber-300 text-[10px] font-black uppercase">1 Doc.</button>
                                                <button type="button" @click="setQuickDocena('2')" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-[10px] font-black uppercase">2 Doc.</button>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <!-- Barra Compacta de Resumen + Botón Agregar -->
                                <div class="p-2.5 rounded-lg border flex flex-wrap items-center justify-between gap-2 text-xs"
                                    :class="(isLargeKgWarning || isGramPriceAnomaly) ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200'">
                                    <div class="text-[11px] font-bold">
                                        <span x-html="conversionMessage"></span>
                                        <template x-if="isGramPriceAnomaly">
                                            <button type="button" @click="fixGramPriceToTotal()"
                                                class="ml-1.5 px-2 py-0.5 rounded bg-emerald-600 text-white font-black text-[10px] uppercase">
                                                Usar Bs. <span x-text="inputItem.precio_unitario"></span> como total
                                            </button>
                                        </template>
                                        <template x-if="isLargeKgWarning">
                                            <button type="button" @click="fixLargeKgToGrams()"
                                                class="ml-1.5 px-2 py-0.5 rounded bg-amber-600 text-white font-black text-[10px] uppercase">
                                                Pasar a gramos
                                            </button>
                                        </template>
                                    </div>
                                    <button type="button" @click="agregarItem()"
                                        class="py-1.5 px-3.5 bg-cyan-600 hover:bg-cyan-500 text-white rounded-lg text-xs font-black uppercase shadow-sm flex items-center gap-1 shrink-0">
                                        <i class="fa-solid fa-plus"></i> AGREGAR
                                    </button>
                                </div>
                            </div>

                            <div x-show="inputError" x-cloak class="text-[11px] font-bold text-rose-500 uppercase" x-text="inputError"></div>
                        </div>

                        <!-- Carrito Compacto: Solo visible cuando ya se agregó al menos 1 insumo -->
                        <div x-show="rows.length > 0" x-cloak class="space-y-2 bg-slate-50 dark:bg-slate-950 p-2.5 sm:p-3 rounded-xl border border-slate-200 dark:border-slate-800">
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-200 dark:border-slate-800">
                                <span class="text-[11px] font-black uppercase text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                    <i class="fa-solid fa-cart-shopping text-cyan-600"></i> CARRITO (<span x-text="rows.length"></span>)
                                </span>
                                <span class="text-sm font-black text-rose-600 dark:text-rose-400">
                                    TOTAL: Bs. <span x-text="grandTotal">0.00</span>
                                </span>
                            </div>

                            <!-- Tabla Compacta del Carrito -->
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[9px] font-black uppercase text-slate-500 dark:text-slate-400">
                                            <th class="py-1.5 px-2">INSUMO</th>
                                            <th class="py-1.5 px-1.5 text-center">CANT.</th>
                                            <th class="py-1.5 px-1.5 text-right">BS.</th>
                                            <th class="py-1.5 px-2 text-right">SUBTOTAL</th>
                                            <th class="py-1.5 px-1 text-center"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 bg-white dark:bg-slate-900">
                                        <template x-for="(row, idx) in rows" :key="idx">
                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors">
                                                <td class="py-1.5 px-2">
                                                    <input type="hidden" :name="'items[' + idx + '][insumo_id]'" :value="row.insumo_id">
                                                    <input type="hidden" :name="'items[' + idx + '][nombre]'" :value="row.nombre">
                                                    <input type="hidden" :name="'items[' + idx + '][unidad_medida]'" :value="row.unidad_medida">
                                                    <input type="hidden" :name="'items[' + idx + '][subtotal]'" :value="row.subtotal">

                                                    <div class="font-black text-slate-900 dark:text-white uppercase leading-tight" x-text="row.nombre"></div>
                                                    <template x-if="row.detalle_envase">
                                                        <span class="text-[9px] font-bold text-cyan-600 dark:text-cyan-400 uppercase block" x-text="row.detalle_envase"></span>
                                                    </template>
                                                    <template x-if="row.es_nuevo">
                                                        <span class="text-[9px] font-bold text-cyan-600 dark:text-cyan-400 uppercase block">★ Nuevo</span>
                                                    </template>
                                                </td>

                                                <td class="py-1.5 px-1 text-center whitespace-nowrap">
                                                    <div class="inline-flex flex-col items-center">
                                                        <input type="number" step="any" min="0.0001" :name="'items[' + idx + '][cantidad]'"
                                                            x-model="row.cantidad" @focus="$event.target.select()" @click="$event.target.select()" @input="calcSubtotal(idx)"
                                                            class="w-12 sm:w-14 bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-1 py-0.5 text-[11px] font-black text-center text-slate-900 dark:text-white focus:border-cyan-500 focus:outline-none">
                                                        <span class="text-[9px] leading-none font-bold text-slate-400 uppercase mt-0.5" x-text="getShortUnit(row.unidad_medida)"></span>
                                                    </div>
                                                    <template x-if="normalizeUnidad(row.unidad_medida) === 'kg' && parseFloat(row.cantidad) >= 50">
                                                        <div class="text-[9px] font-black text-rose-500 uppercase mt-0.5">⚠️ ¿Kg o g?</div>
                                                    </template>
                                                </td>

                                                <td class="py-1.5 px-1 text-right whitespace-nowrap">
                                                    <input type="number" step="any" min="0.0001" :name="'items[' + idx + '][precio_unitario]'"
                                                        x-model="row.precio_unitario" @focus="$event.target.select()" @click="$event.target.select()" @input="calcSubtotal(idx)"
                                                        class="w-12 sm:w-14 bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded px-1 py-0.5 text-[11px] font-bold text-right text-slate-900 dark:text-white focus:border-cyan-500 focus:outline-none">
                                                </td>

                                                <td class="py-1.5 px-2 text-right font-black text-rose-600 dark:text-rose-400 whitespace-nowrap">
                                                    Bs. <span x-text="row.subtotal"></span>
                                                </td>

                                                <td class="py-1.5 px-1 text-center">
                                                    <button type="button" @click="removeRow(idx)"
                                                        class="p-1 text-slate-400 hover:text-rose-500 transition-colors"
                                                        title="Quitar">
                                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div x-show="rows.length > 0" x-cloak>
                            <input type="text" name="observaciones" placeholder="NOTA OPCIONAL (EJ. COMPRA EN MERCADO CAMPESINO)..."
                                @focus="$event.target.select()" @click="$event.target.select()"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-200 focus:border-cyan-500 focus:outline-none uppercase">
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="closeModal()"
                                class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold text-xs uppercase">
                                CANCELAR
                            </button>
                            <button type="submit" :disabled="rows.length === 0"
                                :class="rows.length === 0 ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-cyan-600 hover:bg-cyan-500'"
                                class="px-5 py-2.5 rounded-xl text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all flex items-center justify-center gap-2">
                                <i class="fa-solid fa-cart-check text-sm"></i> REGISTRAR COMPRA
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabla Historial de Compras (Full Width) -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-cyan-500"></i> HISTORIAL DE COMPRAS
                </h2>
                <span class="text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase">
                    TOTAL: {{ $compras->total() }} COMPRAS
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase text-slate-500 dark:text-slate-400 tracking-wider">
                            <th class="py-2.5 px-3 sm:px-4">FECHA</th>
                            <th class="py-2.5 px-2 sm:px-3">PAGO</th>
                            <th class="py-2.5 px-3">INSUMOS</th>
                            <th class="py-2.5 px-3 sm:px-4 text-right">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($compras as $c)
                            @php
                                $esQr = ($c->metodo_pago === 'qr');
                                $detallesCount = $c->detalles->count();
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="py-2.5 px-3 sm:px-4 font-bold text-slate-900 dark:text-white whitespace-nowrap align-top">
                                    {{ \Carbon\Carbon::parse($c->fecha)->format('d/m/Y') }}
                                </td>

                                <td class="py-2.5 px-2 sm:px-3 whitespace-nowrap align-top">
                                    @if($esQr)
                                        <span class="px-2 py-0.5 rounded-full bg-purple-100 dark:bg-purple-500/10 border border-purple-200 dark:border-purple-500/30 text-purple-700 dark:text-purple-400 font-black text-[10px] uppercase inline-flex items-center gap-1">
                                            <i class="fa-solid fa-qrcode"></i> QR
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-400 font-black text-[10px] uppercase inline-flex items-center gap-1">
                                            <i class="fa-solid fa-money-bill-wave"></i> EFECT.
                                        </span>
                                    @endif
                                </td>

                                <td class="py-2.5 px-3 align-top" x-data="{ expandido: false }">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach($c->detalles as $idxDet => $det)
                                            @php
                                                $detCant = (float)$det->cantidad;
                                                $uRaw = strtolower(trim($det->insumo->unidad_medida ?? 'unidad'));
                                                $uNorm = \App\Models\InsumoUnidad::normalizarNombre($uRaw);
                                                if ($uNorm === 'kg' && $detCant < 1) {
                                                    $cantTxt = rtrim(rtrim(number_format($detCant * 1000, 2, '.', ''), '0'), '.') . 'g';
                                                } elseif ($uNorm === 'litro' && $detCant < 1) {
                                                    $cantTxt = rtrim(rtrim(number_format($detCant * 1000, 2, '.', ''), '0'), '.') . 'ml';
                                                } else {
                                                    $numFmt = rtrim(rtrim(number_format($detCant, $detCant < 0.1 ? 6 : 3, '.', ''), '0'), '.');
                                                    $uShort = match($uNorm) {
                                                        'kg' => 'kg',
                                                        'g' => 'g',
                                                        'litro' => 'lt',
                                                        'ml' => 'ml',
                                                        'unidad' => 'u',
                                                        'docena' => 'doc',
                                                        'maple' => 'mpl',
                                                        'cuartilla' => 'ctll',
                                                        'arroba' => 'arr',
                                                        'quintal' => 'qq',
                                                        'libra' => 'lb',
                                                        'paquete' => 'paq',
                                                        'caldito' => 'caldito',
                                                        'cajita' => 'cajita',
                                                        'caja' => 'caja',
                                                        'sobre' => 'sobre',
                                                        'bolsa' => 'bolsa',
                                                        'cucharilla' => 'cdita',
                                                        default => $uNorm,
                                                    };
                                                    $cantTxt = $numFmt . ' ' . $uShort;
                                                }
                                            @endphp
                                            <span
                                                @if($idxDet >= 3) x-show="expandido" x-cloak @endif
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 text-[11px] leading-tight">
                                                <span class="font-black text-slate-800 dark:text-slate-100 uppercase">{{ $det->insumo->nombre ?? 'INSUMO' }}</span>
                                                <span class="font-bold text-cyan-700 dark:text-cyan-400">{{ $cantTxt }}</span>
                                            </span>
                                        @endforeach

                                        @if($detallesCount > 3)
                                            <button type="button" @click="expandido = !expandido"
                                                class="px-2 py-0.5 rounded-md bg-cyan-50 dark:bg-cyan-950/60 border border-cyan-200 dark:border-cyan-800 text-cyan-700 dark:text-cyan-300 font-black text-[10px] uppercase hover:bg-cyan-100 dark:hover:bg-cyan-900/50 transition-colors">
                                                <span x-text="expandido ? 'Menos' : '+{{ $detallesCount - 3 }} más'"></span>
                                            </button>
                                        @endif
                                    </div>
                                    @if($c->observaciones)
                                        <div class="text-[10px] text-slate-400 italic mt-1 truncate max-w-xs" title="{{ $c->observaciones }}">
                                            {{ $c->observaciones }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-2.5 px-3 sm:px-4 text-right font-black text-rose-600 dark:text-rose-400 text-xs sm:text-sm whitespace-nowrap align-top">
                                    Bs. {{ number_format($c->monto_total, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-400 font-bold uppercase text-xs">
                                    NO HAY COMPRAS REGISTRADAS AÚN.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800">
                {{ $compras->links() }}
            </div>
        </div>

        <!-- Datalist para Autocompletar Insumos en el Carrito -->
        <datalist id="datalist-insumos">
            @foreach($insumos as $ins)
                <option value="{{ $ins->nombre }}">{{ $ins->nombre }} ({{ strtoupper($ins->unidad_medida) }})</option>
            @endforeach
        </datalist>

    </div>
@endsection

@section('scripts')
<script>
    function compraForm() {
        return {
            modalOpen: false,
            metodoPago: 'efectivo',
            insumosList: {!! json_encode($insumosList ?? []) !!},
            rows: [],
            inputError: '',
            openModal() {
                this.modalOpen = true;
            },
            closeModal() {
                this.modalOpen = false;
            },
            inputItem: {
                insumo_id: '',
                nombre: '',
                unidad_medida: '',
                input_mode: 'kg',
                custom_unidades: [],
                modo_envase: false,
                envase_tipo: 'lata',
                envase_cant: '1',
                envase_contenido: '170',
                envase_unidad_contenido: 'g',
                envase_precio_modo: 'por_envase', // 'por_envase' o 'total'
                envase_precio_input: '',
                raw_cantidad: '1',
                peso_real_kg: '',
                precio_unitario: '',
                total_pagado: '',
                es_nuevo: false
            },

            normalizeUnidad(u) {
                const s = (u || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().replace(/\s+/g, ' ');
                const map = {
                    kilo: 'kg', kilos: 'kg', kilogramo: 'kg', kilogramos: 'kg',
                    gr: 'g', gramo: 'g', gramos: 'g',
                    libras: 'libra', lb: 'libra', lbs: 'libra',
                    cuartillas: 'cuartilla', ctll: 'cuartilla',
                    arrobas: 'arroba', arr: 'arroba',
                    quintales: 'quintal', qq: 'quintal',
                    litros: 'litro', lt: 'litro', lts: 'litro', l: 'litro',
                    mililitro: 'ml', mililitros: 'ml',
                    unidades: 'unidad', und: 'unidad', u: 'unidad',
                    docenas: 'docena', doc: 'docena',
                    maples: 'maple', mpl: 'maple',
                    cajitas: 'cajita', cajas: 'caja', calditos: 'caldito',
                    sobres: 'sobre', paquetes: 'paquete', paq: 'paquete',
                    bolsas: 'bolsa', latas: 'lata',
                    cucharillas: 'cucharilla', cdita: 'cucharilla', cditas: 'cucharilla',
                    cucharas: 'cuchara', cda: 'cuchara', cdas: 'cuchara',
                    tazas: 'taza', frascos: 'frasco', botellas: 'botella',
                    'bs.': 'bs', boliviano: 'bs', bolivianos: 'bs',
                };
                return map[s] || s;
            },

            getShortUnit(u) {
                const s = this.normalizeUnidad(u);
                const map = {
                    kg: 'kg',
                    g: 'g',
                    litro: 'lt',
                    ml: 'ml',
                    unidad: 'u',
                    docena: 'doc',
                    maple: 'mpl',
                    cuartilla: 'ctll',
                    arroba: 'arr',
                    quintal: 'qq',
                    libra: 'lb',
                    paquete: 'paq',
                    lata: 'lata',
                    caldito: 'caldito',
                    cajita: 'cajita',
                    caja: 'caja',
                    sobre: 'sobre',
                    bolsa: 'bolsa',
                    cucharilla: 'cdita',
                    cuchara: 'cda',
                };
                return map[s] || s;
            },

            isMercadoWeightMode() {
                return !this.inputItem.modo_envase
                    && this.inputItem.unidad_medida === 'kg'
                    && ['libra', 'cuartilla', 'arroba', 'quintal'].includes(this.inputItem.input_mode);
            },

            hasSelectedInsumo() {
                return (this.inputItem.nombre || '').trim().length > 0;
            },

            setModoEnvase(val) {
                this.inputItem.modo_envase = val;
                if (val) {
                    if (!this.inputItem.envase_tipo) this.inputItem.envase_tipo = 'lata';
                    if (!this.inputItem.envase_cant || this.inputItem.envase_cant === '0') this.inputItem.envase_cant = '1';
                    if (!this.inputItem.envase_contenido) this.inputItem.envase_contenido = '170';
                    if (!this.inputItem.envase_unidad_contenido) this.inputItem.envase_unidad_contenido = 'g';
                    this.calcEnvase();
                } else {
                    this.onCantidadChange();
                }
            },

            toggleEnvasePrecioModo() {
                if (this.inputItem.envase_precio_modo === 'por_envase') {
                    const cant = parseFloat(this.inputItem.envase_cant) || 1;
                    const prec = parseFloat(this.inputItem.envase_precio_input) || 0;
                    this.inputItem.envase_precio_modo = 'total';
                    this.inputItem.envase_precio_input = (cant * prec > 0) ? (cant * prec).toFixed(2) : '';
                } else {
                    const cant = parseFloat(this.inputItem.envase_cant) || 1;
                    const tot = parseFloat(this.inputItem.envase_precio_input) || 0;
                    this.inputItem.envase_precio_modo = 'por_envase';
                    this.inputItem.envase_precio_input = (cant > 0 && tot > 0) ? (tot / cant).toFixed(2) : '';
                }
                this.calcEnvase();
            },

            calcEnvase() {
                const cantEnv = parseFloat(this.inputItem.envase_cant) || 0;
                const cont = parseFloat(this.inputItem.envase_contenido) || 0;
                const precInput = parseFloat(this.inputItem.envase_precio_input) || 0;
                const unidCont = this.normalizeUnidad(this.inputItem.envase_unidad_contenido || 'g');

                const totalContenido = cantEnv * cont;
                const baseActual = this.normalizeUnidad(this.inputItem.unidad_medida || '');

                // Si el insumo YA existe, NUNCA sobrescribir su unidad base: convertir al base real
                if (!this.inputItem.es_nuevo && baseActual) {
                    const factor = this.getModeFactor(baseActual, unidCont);
                    const totalEnBase = totalContenido * factor;
                    this.inputItem.input_mode = baseActual;
                    this.inputItem.raw_cantidad = totalEnBase > 0 ? parseFloat(totalEnBase.toFixed(6)).toString() : '0';
                } else {
                    if (unidCont === 'g' && totalContenido >= 1000) {
                        this.inputItem.unidad_medida = 'kg';
                        this.inputItem.raw_cantidad = parseFloat((totalContenido / 1000).toFixed(6)).toString();
                        this.inputItem.input_mode = 'kg';
                    } else if (unidCont === 'g') {
                        this.inputItem.unidad_medida = 'g';
                        this.inputItem.raw_cantidad = totalContenido.toString();
                        this.inputItem.input_mode = 'g';
                    } else if (unidCont === 'ml' && totalContenido >= 1000) {
                        this.inputItem.unidad_medida = 'litro';
                        this.inputItem.raw_cantidad = parseFloat((totalContenido / 1000).toFixed(6)).toString();
                        this.inputItem.input_mode = 'litro';
                    } else if (unidCont === 'ml') {
                        this.inputItem.unidad_medida = 'ml';
                        this.inputItem.raw_cantidad = totalContenido.toString();
                        this.inputItem.input_mode = 'ml';
                    } else {
                        this.inputItem.unidad_medida = unidCont;
                        this.inputItem.raw_cantidad = totalContenido.toString();
                        this.inputItem.input_mode = unidCont;
                    }
                }

                let subtotal = 0;
                if (this.inputItem.envase_precio_modo === 'total') {
                    subtotal = precInput;
                } else {
                    subtotal = cantEnv * precInput;
                }

                this.inputItem.total_pagado = subtotal > 0 ? subtotal.toFixed(2) : '';
                const baseCant = this.computedBaseCantidad;
                if (baseCant > 0 && subtotal > 0) {
                    const p = subtotal / baseCant;
                    this.inputItem.precio_unitario = p.toFixed(p < 1 ? 4 : 2);
                }
            },

            getPurchaseModeOptions() {
                const u = this.normalizeUnidad(this.inputItem.unidad_medida || '');
                const opts = [];
                const add = (value, label) => {
                    if (!opts.some(o => o.value === value)) {
                        opts.push({ value, label });
                    }
                };
                if (!u) return opts;

                if (['kg', 'g', 'libra', 'cuartilla', 'arroba', 'quintal'].includes(u)) {
                    add(u, u.toUpperCase());
                    add('kg', 'KG');
                    add('g', 'G');
                    add('libra', 'LIBRA');
                    add('cuartilla', 'CUARTILLA');
                    add('arroba', 'ARROBA');
                    add('quintal', 'QUINTAL');
                } else if (u === 'litro' || u === 'ml') {
                    add(u, u.toUpperCase());
                    add('litro', 'LITRO');
                    add('ml', 'ML');
                } else if (u === 'unidad') {
                    add('unidad', 'UNIDAD');
                    add('docena', 'DOCENA (12)');
                    add('maple', 'MAPLE (30)');
                } else {
                    add(u, u.toUpperCase());
                }

                (this.inputItem.custom_unidades || []).forEach(cu => {
                    if (cu && cu.nombre && cu.factor_base > 0) {
                        add(cu.nombre.toLowerCase(), cu.nombre.toUpperCase());
                    }
                });
                return opts;
            },

            getCustomUnidadFactor(mode) {
                const m = (mode || '').toLowerCase();
                const found = (this.inputItem.custom_unidades || []).find(cu => (cu.nombre || '').toLowerCase() === m);
                return found ? (parseFloat(found.factor_base) || 0) : 0;
            },

            // Factor de conversión desde el modo de compra hacia la unidad base del insumo
            getModeFactor(unidadBase, mode) {
                const u = this.normalizeUnidad(unidadBase || '');
                const m = this.normalizeUnidad(mode || '');
                if (u === m) return 1;

                const customFactor = this.getCustomUnidadFactor(m);
                if (customFactor > 0) return customFactor;

                const pesoKg = { kg: 1, g: 0.001, libra: 0.5, cuartilla: 2.875, arroba: 11.5, quintal: 46 };
                if (pesoKg[u] && pesoKg[m]) return pesoKg[m] / pesoKg[u];

                if (u === 'litro') return m === 'ml' ? 0.001 : 1;
                if (u === 'ml') return m === 'litro' ? 1000 : 1;

                if (u === 'unidad') {
                    const map = { unidad: 1, docena: 12, maple: 30 };
                    return map[m] ?? 1;
                }
                return 1;
            },

            // Indica si el precio escrito en el campo "Precio" corresponde a 1 unidad del modo elegido (ej. 1 cuartilla, 1 arroba, 1 maple, 1 paquete)
            isPricePerInputMode(unidadBase = null, mode = null) {
                const u = this.normalizeUnidad(unidadBase ?? this.inputItem.unidad_medida ?? '');
                const m = this.normalizeUnidad(mode ?? this.inputItem.input_mode ?? '');
                if (u !== m && this.getCustomUnidadFactor(m) > 0) return true;
                if (['kg', 'g'].includes(u) && ['libra', 'cuartilla', 'arroba', 'quintal'].includes(m)) return true;
                if (u === 'unidad' && ['docena', 'maple'].includes(m)) return true;
                return false;
            },

            // Cantidad usada para multiplicar por precio_unitario
            get cantidadParaPrecio() {
                if (this.isPricePerInputMode()) {
                    return parseFloat(this.inputItem.raw_cantidad) || 0;
                }
                return this.computedBaseCantidad;
            },

            // Cantidad numérica real en la unidad base (usa el peso real de balanza si se compró por cuartilla/arroba/quintal)
            get computedBaseCantidad() {
                if (this.isMercadoWeightMode()) {
                    const pesoReal = parseFloat(this.inputItem.peso_real_kg) || 0;
                    if (pesoReal > 0) return parseFloat(pesoReal.toFixed(6));
                }
                const raw = parseFloat(this.inputItem.raw_cantidad) || 0;
                if (raw <= 0) return 0;
                const factor = this.getModeFactor(this.inputItem.unidad_medida, this.inputItem.input_mode);
                return parseFloat((raw * factor).toFixed(6));
            },

            // Subtotal dinámico del ítem que se está agregando
            get computedSubtotal() {
                const tot = parseFloat(this.inputItem.total_pagado) || 0;
                if (tot > 0) return tot.toFixed(2);
                const cant = this.cantidadParaPrecio;
                const prec = parseFloat(this.inputItem.precio_unitario) || 0;
                return (cant * prec).toFixed(2);
            },

            // Detección de anomalía: precio por gramo alto (ej: 8 Bs/gramo -> 1360 Bs)
            get isGramPriceAnomaly() {
                if (!this.inputItem.modo_envase && this.inputItem.unidad_medida === 'g') {
                    const prec = parseFloat(this.inputItem.precio_unitario) || 0;
                    const raw = parseFloat(this.inputItem.raw_cantidad) || 0;
                    return prec >= 1 && (raw * prec) >= 50;
                }
                return false;
            },

            fixGramPriceToTotal() {
                const prec = parseFloat(this.inputItem.precio_unitario) || 0;
                const raw = parseFloat(this.inputItem.raw_cantidad) || 0;
                if (prec > 0 && raw > 0) {
                    this.inputItem.total_pagado = prec.toFixed(2);
                    this.inputItem.precio_unitario = (prec / raw).toFixed(2);
                }
            },

            // Alerta si el usuario puso >= 50 en modo KG (probablemente quiso decir gramos)
            get isLargeKgWarning() {
                if (!this.inputItem.modo_envase && this.inputItem.unidad_medida === 'kg' && this.inputItem.input_mode === 'kg') {
                    const raw = parseFloat(this.inputItem.raw_cantidad) || 0;
                    return raw >= 50;
                }
                return false;
            },

            fixLargeKgToGrams() {
                this.inputItem.input_mode = 'g';
                this.onCantidadChange();
            },

            // Sincronización bidireccional Cantidad <-> Precio <-> Total Pagado
            onCantidadChange() {
                if (this.isMercadoWeightMode()) {
                    const raw = parseFloat(this.inputItem.raw_cantidad) || 0;
                    const factor = this.getModeFactor('kg', this.inputItem.input_mode);
                    this.inputItem.peso_real_kg = raw > 0 ? parseFloat((raw * factor).toFixed(3)).toString() : '';
                }
                const cant = this.cantidadParaPrecio;
                const prec = parseFloat(this.inputItem.precio_unitario) || 0;
                const tot = parseFloat(this.inputItem.total_pagado) || 0;
                if (prec > 0 && cant > 0) {
                    this.inputItem.total_pagado = (cant * prec).toFixed(2);
                } else if (tot > 0 && cant > 0) {
                    const p = tot / cant;
                    this.inputItem.precio_unitario = p.toFixed(p < 1 ? 4 : 2);
                }
            },

            onPrecioChange() {
                const cant = this.cantidadParaPrecio;
                const prec = parseFloat(this.inputItem.precio_unitario) || 0;
                if (cant > 0 && prec > 0) {
                    this.inputItem.total_pagado = (cant * prec).toFixed(2);
                }
            },

            onTotalPagadoChange() {
                const cant = this.cantidadParaPrecio;
                const tot = parseFloat(this.inputItem.total_pagado) || 0;
                if (cant > 0 && tot > 0) {
                    const p = tot / cant;
                    this.inputItem.precio_unitario = p.toFixed(p < 1 ? 4 : 2);
                }
            },

            getCantidadLabel() {
                const u = (this.inputItem.unidad_medida || '').toLowerCase();
                const m = (this.inputItem.input_mode || '').toLowerCase();
                if (u !== m && this.getCustomUnidadFactor(m) > 0) {
                    return m.toUpperCase() + 'S';
                }
                if (u === 'kg') {
                    if (m === 'g') return 'PESO (GRAMOS)';
                    if (m === 'libra') return 'LIBRAS';
                    if (m === 'cuartilla') return 'CUARTILLAS';
                    if (m === 'arroba') return 'ARROBAS';
                    if (m === 'quintal') return 'QUINTALES';
                    return 'PESO (KG)';
                }
                if (u === 'unidad') {
                    if (m === 'docena') return 'DOCENAS';
                    if (m === 'maple') return 'MAPLES';
                    return 'UNIDADES';
                }
                if (u === 'g') return 'PESO (GRAMOS)';
                if (u === 'quintal') return 'QUINTALES';
                if (u === 'arroba') return 'ARROBAS';
                if (u === 'cuartilla') return 'CUARTILLAS';
                if (u === 'libra') return 'LIBRAS';
                if (u === 'litro') return m === 'ml' ? 'MILILITROS (ML)' : 'LITROS';
                if (u === 'ml') return 'MILILITROS (ML)';
                if (u === 'docena') return 'DOCENAS';
                if (u === 'lata') return 'LATAS';
                if (u === 'paquete') return 'PAQUETES';
                if (u === 'caja') return 'CAJAS';
                if (u === 'bolsa') return 'BOLSAS';
                if (u === 'botella') return 'BOTELLAS';
                if (u === 'frasco') return 'FRASCOS';
                return 'CANTIDAD';
            },

            getCantidadPlaceholder() {
                const u = (this.inputItem.unidad_medida || '').toLowerCase();
                const m = (this.inputItem.input_mode || '').toLowerCase();
                if (u !== m && this.getCustomUnidadFactor(m) > 0) {
                    return 'Ej. 1';
                }
                if (u === 'kg') {
                    if (m === 'g') return 'Ej. 250';
                    if (m === 'kg') return 'Ej. 1.5';
                    return 'Ej. 1';
                }
                if (u === 'litro') return m === 'ml' ? 'Ej. 500' : 'Ej. 2';
                if (u === 'g') return 'Ej. 250';
                if (u === 'ml') return 'Ej. 500';
                return 'Ej. 1';
            },

            getPrecioLabel() {
                const u = (this.inputItem.unidad_medida || '').toLowerCase();
                const m = (this.inputItem.input_mode || '').toLowerCase();
                if (u !== m && this.getCustomUnidadFactor(m) > 0) {
                    return 'PRECIO / ' + m.toUpperCase();
                }
                if (u === 'kg') {
                    if (m === 'libra') return 'PRECIO / LIBRA';
                    if (m === 'cuartilla') return 'PRECIO / CUARTILLA';
                    if (m === 'arroba') return 'PRECIO / ARROBA';
                    if (m === 'quintal') return 'PRECIO / QUINTAL';
                    return 'PRECIO / KG';
                }
                if (u === 'unidad') {
                    if (m === 'docena') return 'PRECIO / DOCENA';
                    if (m === 'maple') return 'PRECIO / MAPLE';
                    return 'PRECIO / UNIDAD';
                }
                if (u === 'g') return 'PRECIO / G';
                if (u === 'litro') return 'PRECIO / LITRO';
                if (u === 'ml') return 'PRECIO / ML';
                if (u === 'docena') return 'PRECIO / DOCENA';
                if (u === 'quintal') return 'PRECIO / QUINTAL';
                if (u === 'arroba') return 'PRECIO / ARROBA';
                if (u === 'cuartilla') return 'PRECIO / CUARTILLA';
                if (u === 'libra') return 'PRECIO / LIBRA';
                if (u === 'lata') return 'PRECIO / LATA';
                if (u === 'paquete') return 'PRECIO / PAQUETE';
                return 'PRECIO UNIT.';
            },

            get conversionMessage() {
                if (this.inputItem.modo_envase) {
                    const cantEnv = parseFloat(this.inputItem.envase_cant) || 1;
                    const tipoEnv = this.inputItem.envase_tipo || 'lata';
                    const cont = parseFloat(this.inputItem.envase_contenido) || 0;
                    const unidCont = this.inputItem.envase_unidad_contenido || 'g';
                    const totCont = cantEnv * cont;
                    const baseCant = this.computedBaseCantidad;
                    const baseUnid = this.inputItem.unidad_medida.toUpperCase();
                    const subtotal = this.computedSubtotal;
                    const costoUnit = baseCant > 0 ? (subtotal / baseCant).toFixed(3) : '0.00';

                    return `🥫 <strong>${cantEnv} ${tipoEnv}(s) × ${cont}${unidCont} = ${totCont} ${unidCont} (${baseCant} ${baseUnid})</strong>. ` +
                           `Total a pagar: <strong>Bs. ${subtotal}</strong>. Costo almacén: <strong>Bs. ${costoUnit} / ${baseUnid}</strong>.`;
                }

                if (this.isGramPriceAnomaly) {
                    const prec = this.inputItem.precio_unitario;
                    const tot = this.computedSubtotal;
                    return `⚠️ <strong>Has puesto Bs. ${prec} por CADA GRAMO (Total: Bs. ${tot})</strong>. Si el costo total fue Bs. ${prec}, pulsa corregir:`;
                }

                if (this.isLargeKgWarning) {
                    const raw = this.inputItem.raw_cantidad;
                    return `Has ingresado <strong>${raw} Kilogramos (${raw} Kilos)</strong>. Si compraste ${raw} gramos (0.${raw} Kg), pulsa:`;
                }

                const u = (this.inputItem.unidad_medida || '').toLowerCase();
                const raw = parseFloat(this.inputItem.raw_cantidad) || 0;
                const baseCant = this.computedBaseCantidad;
                const subtotal = this.computedSubtotal;

                if (u !== this.inputItem.input_mode && this.getCustomUnidadFactor(this.inputItem.input_mode) > 0) {
                    const m = this.inputItem.input_mode;
                    const costoBase = baseCant > 0 ? (parseFloat(subtotal) / baseCant) : 0;
                    const costoBaseTxt = costoBase.toFixed(costoBase < 1 ? 4 : 2);
                    return `<strong>${raw} ${m}${raw === 1 ? '' : 's'}</strong> = <span class="text-cyan-700 dark:text-cyan-300 font-black">${baseCant} ${u.toUpperCase()}</span> → <strong>Bs. ${costoBaseTxt}/${u.toUpperCase()}</strong>. Total: <strong>Bs. ${subtotal}</strong>.`;
                }

                if (u === 'kg') {
                    const m = this.inputItem.input_mode;
                    const costoKg = baseCant > 0 ? (parseFloat(subtotal) / baseCant).toFixed(2) : '0.00';
                    if (['libra', 'cuartilla', 'arroba', 'quintal'].includes(m)) {
                        const teorico = raw * this.getModeFactor('kg', m);
                        const diffGr = Math.round((baseCant - teorico) * 1000);
                        let diffBadge = '';
                        if (diffGr <= -5) {
                            diffBadge = ` <span class="text-rose-600 dark:text-rose-400">(faltaron ${Math.abs(diffGr)} g)</span>`;
                        } else if (diffGr >= 5) {
                            diffBadge = ` <span class="text-emerald-600 dark:text-emerald-400">(+${diffGr} g)</span>`;
                        }
                        const labelM = raw === 1 ? m : (m + 's');
                        return `<strong>${raw} ${labelM}</strong> · Real: <span class="text-cyan-700 dark:text-cyan-300 font-black">${baseCant} KG</span>${diffBadge} → <strong>Bs. ${costoKg}/KG</strong>`;
                    }
                    if (m === 'g') {
                        let desc = '';
                        if (raw === 250) desc = ' (¼ kg)';
                        else if (raw === 500) desc = ' (½ kg)';
                        else if (raw === 750) desc = ' (¾ kg)';
                        else if (raw === 1000) desc = ' (1 kg)';
                        return `<strong>${raw} g</strong>${desc} = <span class="text-cyan-700 dark:text-cyan-300 font-black">${baseCant} KG</span> → <strong>Bs. ${costoKg}/KG</strong>`;
                    } else {
                        let desc = '';
                        if (raw === 0.25) desc = ' (250 g)';
                        else if (raw === 0.5) desc = ' (500 g)';
                        else if (raw === 0.75) desc = ' (750 g)';
                        else if (raw < 1 && raw > 0) desc = ` (${Math.round(raw * 1000)} g)`;
                        return `<strong>${raw} KG</strong>${desc} → <strong>Bs. ${costoKg}/KG</strong>`;
                    }
                }

                if (u === 'unidad' && ['docena', 'maple'].includes(this.inputItem.input_mode)) {
                    const m = this.inputItem.input_mode;
                    const costoUd = baseCant > 0 ? (parseFloat(subtotal) / baseCant).toFixed(2) : '0.00';
                    const labelM = raw === 1 ? m : (m + 's');
                    return `<strong>${raw} ${labelM}</strong> = <span class="text-cyan-700 dark:text-cyan-300 font-black">${baseCant} UNIDADES</span> (Bs. ${costoUd}/ud.). Total: <strong>Bs. ${subtotal}</strong>.`;
                }

                if (u === 'g') {
                    const kgEquiv = (raw / 1000).toFixed(3);
                    return `<strong>${raw} gramos</strong> (${kgEquiv} Kg). Total a pagar: <strong>Bs. ${subtotal}</strong>.`;
                }

                if (u === 'litro') {
                    if (this.inputItem.input_mode === 'ml') {
                        return `<strong>${raw} ml</strong> = <span class="text-cyan-700 dark:text-cyan-300 font-black">${baseCant} Litro</span>. Total: <strong>Bs. ${subtotal}</strong>.`;
                    } else {
                        return `<strong>${raw} Litros</strong>. Total: <strong>Bs. ${subtotal}</strong>.`;
                    }
                }

                if (u === 'docena') {
                    if (raw === 0.5) return `<strong>0.5 docena</strong> = 6 unidades. Total: <strong>Bs. ${subtotal}</strong>.`;
                    if (raw === 1) return `<strong>1 docena</strong> = 12 unidades. Total: <strong>Bs. ${subtotal}</strong>.`;
                    if (raw > 0) return `<strong>${raw} docenas</strong> = ${Math.round(raw * 12)} unidades. Total: <strong>Bs. ${subtotal}</strong>.`;
                }

                return `Cantidad: <strong>${baseCant} ${u.toUpperCase()}</strong>. Total a pagar: <strong>Bs. ${subtotal}</strong>.`;
            },

            getDetailNote(row) {
                const u = (row.unidad_medida || '').toLowerCase();
                const num = parseFloat(row.cantidad) || 0;
                if (u === 'kg') {
                    if (num === 0.17) return '⚖️ 170 gramos';
                    if (num === 0.25) return '⚖️ 250 gramos (¼ Kg)';
                    if (num === 0.5) return '⚖️ 500 gramos (½ Kg)';
                    if (num === 0.75) return '⚖️ 750 gramos (¾ Kg)';
                    if (num > 0 && num < 1) return `⚖️ ${Math.round(num * 1000)} gramos`;
                    if (num >= 1 && num % 1 !== 0) return `⚖️ ${Math.floor(num)} Kg y ${Math.round((num % 1) * 1000)}g`;
                    if (num >= 1) return `⚖️ ${num} Kg`;
                }
                if (u === 'g') {
                    if (num >= 1000) return `⚖️ ${(num / 1000).toFixed(2)} Kg`;
                    return `⚖️ ${num} gramos`;
                }
                if (u === 'litro') {
                    if (num === 0.25) return '🥤 250 ml (¼ Litro)';
                    if (num === 0.5) return '🥤 500 ml (½ Litro)';
                    if (num === 0.75) return '🥤 750 ml (¾ Litro)';
                    if (num > 0 && num < 1) return `🥤 ${Math.round(num * 1000)} ml`;
                    if (num >= 1 && num % 1 !== 0) return `🥤 ${Math.floor(num)} L y ${Math.round((num % 1) * 1000)} ml`;
                    if (num >= 1) return `🥤 ${num} Litros`;
                }
                if (u === 'docena') {
                    if (num === 0.5) return '🥚 6 unidades (½ docena)';
                    if (num === 1) return '🥚 12 unidades (1 docena)';
                    if (num > 0) return `🥚 ${Math.round(num * 12)} unidades`;
                }
                return '';
            },

            setUnitMode(mode) {
                const oldMode = this.inputItem.input_mode;
                if (oldMode === mode) return;

                const u = this.inputItem.unidad_medida;
                const currentRaw = parseFloat(this.inputItem.raw_cantidad) || 0;
                const currentPrec = parseFloat(this.inputItem.precio_unitario) || 0;

                // Calcular el precio equivalente por 1 unidad base antes de cambiar de modo
                let precioPorBase = 0;
                if (currentPrec > 0) {
                    if (this.isPricePerInputMode(u, oldMode)) {
                        const oldFactor = this.getModeFactor(u, oldMode);
                        precioPorBase = oldFactor > 0 ? (currentPrec / oldFactor) : currentPrec;
                    } else {
                        precioPorBase = currentPrec;
                    }
                }

                // Ajustar cantidad sugerida según el cambio de modo
                if (u === 'kg') {
                    if (mode === 'g' && oldMode === 'kg') {
                        this.inputItem.raw_cantidad = currentRaw > 0 ? (currentRaw * 1000).toString() : '250';
                    } else if (mode === 'kg' && oldMode === 'g') {
                        this.inputItem.raw_cantidad = currentRaw > 0 ? (currentRaw / 1000).toString() : '1';
                    } else {
                        this.inputItem.raw_cantidad = '1';
                    }
                } else if (u === 'litro') {
                    if (mode === 'ml' && oldMode === 'litro') {
                        this.inputItem.raw_cantidad = currentRaw > 0 ? (currentRaw * 1000).toString() : '500';
                    } else if (mode === 'litro' && oldMode === 'ml') {
                        this.inputItem.raw_cantidad = currentRaw > 0 ? (currentRaw / 1000).toString() : '1';
                    }
                } else if (u === 'unidad') {
                    this.inputItem.raw_cantidad = '1';
                }

                this.inputItem.input_mode = mode;

                // Prellenar peso real en balanza si pasa a cuartilla/arroba/quintal/libra
                if (this.isMercadoWeightMode()) {
                    const rawVal = parseFloat(this.inputItem.raw_cantidad) || 1;
                    const factor = this.getModeFactor('kg', mode);
                    this.inputItem.peso_real_kg = parseFloat((rawVal * factor).toFixed(3)).toString();
                } else {
                    this.inputItem.peso_real_kg = '';
                }

                // Recalcular precio_unitario en el nuevo modo si ya había precio
                if (precioPorBase > 0) {
                    if (this.isPricePerInputMode(u, mode)) {
                        const newFactor = this.getModeFactor(u, mode);
                        this.inputItem.precio_unitario = (precioPorBase * newFactor).toFixed(2);
                    } else {
                        this.inputItem.precio_unitario = precioPorBase.toFixed(2);
                    }
                }

                this.onCantidadChange();
            },

            setQuickWeight(kgVal, gVal) {
                if (this.inputItem.input_mode === 'g') {
                    this.inputItem.raw_cantidad = gVal;
                } else {
                    this.inputItem.raw_cantidad = kgVal;
                }
                this.onCantidadChange();
            },

            setQuickVolume(litroVal, mlVal) {
                if (this.inputItem.input_mode === 'ml') {
                    this.inputItem.raw_cantidad = mlVal;
                } else {
                    this.inputItem.raw_cantidad = litroVal;
                }
                this.onCantidadChange();
            },

            setQuickDocena(val) {
                this.inputItem.raw_cantidad = val.toString();
                this.onCantidadChange();
            },

            onInputNombreChange() {
                const val = (this.inputItem.nombre || '').trim();
                this.inputError = '';
                if (!val) {
                    this.inputItem.insumo_id = '';
                    this.inputItem.es_nuevo = false;
                    this.inputItem.unidad_medida = '';
                    this.inputItem.modo_envase = false;
                    this.inputItem.precio_unitario = '';
                    this.inputItem.total_pagado = '';
                    return;
                }
                const match = this.insumosList.find(i => i.nombre.toLowerCase() === val.toLowerCase());
                if (match) {
                    const prevId = this.inputItem.insumo_id;
                    this.inputItem.insumo_id = match.id;
                    this.inputItem.nombre = match.nombre;
                    this.inputItem.custom_unidades = match.unidades || [];
                    const prevUnidad = this.inputItem.unidad_medida;
                    this.inputItem.unidad_medida = this.normalizeUnidad(match.unidad_medida);
                    if (prevId !== match.id || prevUnidad !== this.inputItem.unidad_medida) {
                        this.inputItem.input_mode = this.inputItem.unidad_medida || 'unidad';
                    }
                    this.inputItem.es_nuevo = false;
                    if (prevId !== match.id) {
                        const up = parseFloat(match.ultimo_precio) || 0;
                        this.inputItem.precio_unitario = up > 0 ? up.toFixed(up < 1 ? 4 : 2) : '';
                        this.inputItem.total_pagado = '';
                        if (this.inputItem.precio_unitario) {
                            this.onPrecioChange();
                        }
                    }
                } else {
                    if (this.inputItem.insumo_id && this.inputItem.insumo_id !== 'nuevo') {
                        this.inputItem.precio_unitario = '';
                        this.inputItem.total_pagado = '';
                    }
                    this.inputItem.custom_unidades = [];
                    this.inputItem.insumo_id = 'nuevo';
                    this.inputItem.es_nuevo = true;
                    if (!this.inputItem.unidad_medida) {
                        this.inputItem.unidad_medida = 'kg';
                        this.inputItem.input_mode = 'kg';
                    }
                }
            },

            onUnidadMedidaChange() {
                const u = this.inputItem.unidad_medida;
                this.inputItem.input_mode = u === 'kg' ? 'kg' : (u === 'litro' ? 'litro' : 'unidad');
                this.onCantidadChange();
            },

            agregarItem() {
                let nom = (this.inputItem.nombre || '').trim();
                let cantBase = this.computedBaseCantidad;
                let subtotal = parseFloat(this.computedSubtotal) || 0;
                let unidBase = (this.inputItem.unidad_medida || 'kg').toLowerCase().trim();

                if (!nom) {
                    this.inputError = 'Escribe el nombre del insumo.';
                    document.getElementById('input-insumo-nombre')?.focus();
                    return;
                }
                if (cantBase <= 0) {
                    this.inputError = 'El peso o cantidad debe ser mayor a 0.';
                    return;
                }
                if (subtotal <= 0) {
                    this.inputError = 'El precio o total pagado debe ser mayor a 0.';
                    return;
                }

                const precUnitRaw = subtotal / cantBase;
                const precBase = precUnitRaw.toFixed(precUnitRaw < 1 ? 4 : 2);

                let detalleEnvase = '';
                if (this.inputItem.modo_envase) {
                    const cantEnv = this.inputItem.envase_cant;
                    const tipoEnv = this.inputItem.envase_tipo;
                    const contEnv = this.inputItem.envase_contenido;
                    const unidCont = this.inputItem.envase_unidad_contenido;
                    detalleEnvase = `${cantEnv} ${tipoEnv}(s) x ${contEnv}${unidCont}`;
                } else if (this.isPricePerInputMode()) {
                    const rawVal = parseFloat(this.inputItem.raw_cantidad) || 1;
                    const m = this.inputItem.input_mode;
                    detalleEnvase = `${rawVal} ${rawVal === 1 ? m : m + 's'}`;
                }

                this.rows.push({
                    insumo_id: this.inputItem.insumo_id,
                    nombre: nom,
                    detalle_envase: detalleEnvase,
                    unidad_medida: unidBase,
                    cantidad: cantBase,
                    precio_unitario: precBase,
                    subtotal: subtotal.toFixed(2),
                    es_nuevo: this.inputItem.es_nuevo
                });

                // Resetear campos para escribir el siguiente insumo inmediatamente
                this.inputItem = {
                    insumo_id: '',
                    nombre: '',
                    unidad_medida: '',
                    input_mode: 'kg',
                    custom_unidades: [],
                    modo_envase: false,
                    envase_tipo: 'lata',
                    envase_cant: '1',
                    envase_contenido: '170',
                    envase_unidad_contenido: 'g',
                    envase_precio_modo: 'por_envase',
                    envase_precio_input: '',
                    raw_cantidad: '1',
                    peso_real_kg: '',
                    precio_unitario: '',
                    total_pagado: '',
                    es_nuevo: false
                };
                this.inputError = '';
                document.getElementById('input-insumo-nombre')?.focus();
            },

            calcSubtotal(idx) {
                const cant = parseFloat(this.rows[idx].cantidad) || 0;
                const prec = parseFloat(this.rows[idx].precio_unitario) || 0;
                this.rows[idx].subtotal = (cant * prec).toFixed(2);
            },

            removeRow(idx) {
                this.rows.splice(idx, 1);
            },

            get grandTotal() {
                return this.rows.reduce((sum, r) => {
                    const tot = parseFloat(r.subtotal) || (parseFloat(r.cantidad) * parseFloat(r.precio_unitario)) || 0;
                    return sum + tot;
                }, 0).toFixed(2);
            }
        };
    }
</script>
@endsection
