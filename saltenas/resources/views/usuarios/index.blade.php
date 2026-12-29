@extends('layouts.app')

@section('title', 'Usuarios — Sistema Salteñas')

@section('content')
    <div class="max-w-4xl mx-auto space-y-4" x-data="{ passwordModal: {{ $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="passwordModal = false">
        <div
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800">
                <h1 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider">
                    👥 USUARIOS DEL SISTEMA
                </h1>
            </div>

            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr
                        class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 text-[10px] font-black uppercase text-slate-500 dark:text-slate-400">
                        <th class="py-2.5 px-4">NOMBRE</th>
                        <th class="py-2.5 px-4">CORREO</th>
                        <th class="py-2.5 px-4 text-right">MI CONTRASEÑA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($users as $u)
                        <tr
                            class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors {{ $u->id === $currentUserId ? 'bg-amber-50/40 dark:bg-amber-500/5' : '' }}">
                            <td class="py-3 px-4 font-black text-slate-900 dark:text-white uppercase">
                                {{ $u->name }}
                                @if($u->id === $currentUserId)
                                    <span
                                        class="ml-1 text-[9px] font-black text-amber-600 dark:text-amber-400 uppercase">(TÚ)</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-300 font-bold">
                                {{ $u->email }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                @if($u->id === $currentUserId)
                                    <button type="button" @click="passwordModal = true" class="px-3 py-1 bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-[11px] uppercase rounded-lg shadow-sm transition-all">Cambiar contraseña</button>
                                @else
                                    <span class="text-slate-400 font-bold text-[11px]">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div x-show="passwordModal" x-cloak class="fixed inset-0 z-[10000] flex items-center justify-center p-3 bg-slate-950/75 backdrop-blur-sm">
            <div @click.away="passwordModal = false" class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-2xl">
                <form action="{{ route('usuarios.password.update') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="flex items-center justify-between"><h2 class="text-sm font-black uppercase">Cambiar mi contraseña</h2><button type="button" @click="passwordModal = false" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button></div>
                    @if($errors->any())<div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-bold text-rose-700">{{ $errors->first() }}</div>@endif
                    <input type="password" name="password" required placeholder="Nueva contraseña" minlength="4" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm font-bold">
                    <div class="flex justify-end gap-2"><button type="button" @click="passwordModal = false" class="rounded-lg bg-slate-100 px-4 py-2 text-xs font-bold uppercase text-slate-600">Cancelar</button><button type="submit" class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-black uppercase text-slate-950">Guardar</button></div>
                </form>
            </div>
        </div>
    </div>
@endsection
