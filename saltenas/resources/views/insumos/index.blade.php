@extends('layouts.app')

@section('title', 'INSUMOS — CAJA | SALTEÑAS')

@section('content')
    <div class="space-y-6" x-data="insumosCrud({
        storeUrl: '{{ route('insumos.store') }}',
        updateBaseUrl: '{{ url('/insumos') }}'
    })" @keydown.escape.window="closeModal()">

        @include('partials.caja-tabs', ['active' => 'insumos'])

        <!-- Encabezado y Botón Agregar (CRUD Tradicional sin formulario abierto) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-black text-slate-900 dark:text-white uppercase flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-amber-500"></i> INSUMOS & ALMACÉN
                </h1>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-bold uppercase mt-0.5">
                    MATERIA PRIMA DISPONIBLE PRIMERO · STOCK Y ÚLTIMO COSTO DE COMPRA
                </p>
            </div>
            <button type="button" @click="openCreate()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm transition-all">
                <i class="fa-solid fa-plus"></i> AGREGAR INSUMO
            </button>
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
                            <th class="py-2.5 px-3 text-right">ÚLTIMO COSTO</th>
                            <th class="py-2.5 px-3 text-right">STOCK</th>
                            <th class="py-2.5 px-4 text-center">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($insumos as $ins)
                            <tr x-show="!search || '{{ strtolower($ins->nombre) }}'.includes(search.toLowerCase())"
                                class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 {{ (float)$ins->stock_actual <= 0 ? 'opacity-70 bg-slate-50/40 dark:bg-slate-950/40' : '' }}">
                                <td class="py-3 px-4 font-black text-slate-900 dark:text-white uppercase">
                                    <div class="flex items-center gap-2">
                                        @if((float)$ins->stock_actual > 0)
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Disponible"></span>
                                        @else
                                            <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0" title="Agotado"></span>
                                        @endif
                                        <span>{{ $ins->nombre }}</span>
                                    </div>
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
                                            0.000
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button"
                                            @click="openEdit({
                                                id: {{ $ins->id }},
                                                nombre: @js($ins->nombre),
                                                unidad_medida: @js(strtolower($ins->unidad_medida)),
                                                stock_actual: {{ (float)$ins->stock_actual }}
                                            })"
                                            class="p-2 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-950/40 text-slate-500 hover:text-amber-600 transition-all text-xs"
                                            title="Editar Insumo">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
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
                                    NO HAY INSUMOS REGISTRADOS AÚN. TOCA "+ AGREGAR INSUMO".
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal CRUD: Crear / Editar Insumo -->
        <div x-show="modalOpen" x-cloak
            class="fixed inset-0 z-[10000] flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm">
            <div @click.away="closeModal()"
                class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-black text-slate-900 dark:text-amber-400 uppercase flex items-center gap-2">
                        <i class="fa-solid text-amber-500" :class="editingId ? 'fa-pen' : 'fa-plus-circle'"></i>
                        <span x-text="editingId ? 'EDITAR INSUMO' : 'NUEVO INSUMO'"></span>
                    </h2>
                    <button type="button" @click="closeModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white">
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
                            NOMBRE DEL INSUMO <span class="text-amber-500">*</span>
                        </label>
                        <input type="text" name="nombre" x-model="form.nombre" required placeholder="EJ. HARINA, QUESO, POLLO"
                            @focus="$event.target.select()" @click="$event.target.select()"
                            class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-amber-500 focus:outline-none uppercase">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                UNIDAD DE MEDIDA <span class="text-amber-500">*</span>
                            </label>
                            <select name="unidad_medida" x-model="form.unidad_medida" required
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-2.5 py-2 text-xs font-bold text-amber-600 dark:text-amber-400 uppercase focus:border-amber-500 focus:outline-none">
                                <option value="kg">KG — KILOGRAMO</option>
                                <option value="g">G — GRAMO</option>
                                <option value="quintal">QUINTAL (46 KG)</option>
                                <option value="libra">LIBRA (500 G)</option>
                                <option value="litro">LITRO</option>
                                <option value="ml">ML — MILILITRO</option>
                                <option value="unidad">UNIDAD</option>
                                <option value="docena">DOCENA</option>
                                <option value="paquete">PAQUETE</option>
                                <option value="lata">LATA</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">
                                STOCK EN ALMACÉN
                            </label>
                            <input type="number" step="any" min="0" name="stock_actual" x-model="form.stock_actual"
                                @focus="$event.target.select()" @click="$event.target.select()"
                                class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 dark:text-white focus:border-amber-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="closeModal()"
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
    </div>
@endsection

@section('scripts')
    <script>
        function insumosCrud(config) {
            return {
                storeUrl: config.storeUrl,
                updateBaseUrl: config.updateBaseUrl,
                search: '',
                modalOpen: false,
                editingId: null,
                form: {
                    nombre: '',
                    unidad_medida: 'kg',
                    stock_actual: 0,
                },
                openCreate() {
                    this.editingId = null;
                    this.form = { nombre: '', unidad_medida: 'kg', stock_actual: 0 };
                    this.modalOpen = true;
                },
                openEdit(ins) {
                    this.editingId = ins.id;
                    this.form = {
                        nombre: ins.nombre,
                        unidad_medida: ins.unidad_medida || 'kg',
                        stock_actual: ins.stock_actual || 0,
                    };
                    this.modalOpen = true;
                },
                closeModal() {
                    this.modalOpen = false;
                }
            };
        }
    </script>
@endsection
