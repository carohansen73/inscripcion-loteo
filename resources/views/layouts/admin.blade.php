{{--
    Marco del panel de administración: menú lateral (en el celular se abre con el botón de arriba),
    barra superior con el usuario y el contenido de cada pantalla.

    Uso en una pantalla:
        <x-admin-layout titulo="Inscripciones">
            ...contenido...
        </x-admin-layout>

    Dónde tocar: el menú, más abajo (busca "MENÚ"): copiar un bloque @can con su enlace; los colores, en resources/css/app.css (@theme).
--}}
@props(['titulo' => null])

@use('App\Enums\UserPermission')

@php
    $nombreDelSitio = config('becas.mails.nombre');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $titulo ? $titulo.' · ' : '' }}Administración · {{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 text-slate-800">
        <div x-data="{ menuAbierto: false }" class="min-h-screen">

            {{-- Fondo oscuro detrás del menú en el celular --}}
            <div x-show="menuAbierto" x-cloak x-on:click="menuAbierto = false"
                 class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" aria-hidden="true"></div>

            {{-- Menú lateral --}}
            <aside id="menu-lateral"
                   class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 text-slate-300 transition-transform lg:translate-x-0"
                   x-bind:class="menuAbierto ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
                <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-800 px-5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-gradient text-sm font-bold text-white" aria-hidden="true">B</span>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold text-white">{{ $nombreDelSitio }}</p>
                        <p class="text-xs text-slate-400">Administración</p>
                    </div>
                </div>

                <nav class="scroll-discreto flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menú de administración">
                    {{-- MENÚ: una entrada por pantalla. Cada @can muestra el enlace solo a quien tiene ese permiso. --}}
                    @can(UserPermission::AccederAlPanel->value)
                        <x-admin.enlace :href="route('admin.dashboard')" activa="admin.dashboard" icono="inicio">Inicio</x-admin.enlace>
                    @endcan

                    @can(UserPermission::VerInscripciones->value)
                        <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Inscripciones</p>
                        <x-admin.enlace :href="route('admin.inscripciones.estudio')" activa="admin.inscripciones.estudio" icono="estudio">Estudio</x-admin.enlace>
                        <x-admin.enlace :href="route('admin.inscripciones.transporte')" activa="admin.inscripciones.transporte" icono="transporte">Transporte</x-admin.enlace>
                        <x-admin.enlace :href="route('admin.no-inscriptos')" activa="admin.no-inscriptos" icono="no-inscriptos">No inscriptos</x-admin.enlace>
                        <x-admin.enlace :href="route('admin.aprobadas-sin-cuenta')" activa="admin.aprobadas-sin-cuenta*" icono="sin-cuenta">Aprobadas sin cuenta</x-admin.enlace>
                        <x-admin.enlace :href="route('admin.exportar-inscripciones')" activa="admin.exportar-inscripciones*" icono="exportar">Exportar inscripciones</x-admin.enlace>
                    @endcan

                    @can(UserPermission::ExportarCuentas->value)
                        <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Pagos</p>
                        <x-admin.enlace :href="route('admin.exportar-cuentas')" activa="admin.exportar-cuentas*" icono="pagos">Exportar cuentas</x-admin.enlace>
                    @endcan

                    @can(UserPermission::VerBorradores->value)
                        <x-admin.enlace :href="route('admin.borradores.index')" activa="admin.borradores.*" icono="borradores">Borradores</x-admin.enlace>
                    @endcan

                    @canany([UserPermission::GestionarConvocatorias->value, UserPermission::GestionarInstituciones->value, UserPermission::GestionarRequisitos->value])
                        <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Configuración</p>
                    @endcanany

                    @can(UserPermission::GestionarInstituciones->value)
                        <x-admin.enlace :href="route('admin.instituciones.index')" activa="admin.instituciones.*" icono="instituciones">Instituciones</x-admin.enlace>
                    @endcan

                    @can(UserPermission::GestionarConvocatorias->value)
                        <x-admin.enlace :href="route('admin.convocatorias.index')" activa="admin.convocatorias.*" icono="convocatorias">Convocatorias</x-admin.enlace>
                    @endcan

                    @can(UserPermission::GestionarRequisitos->value)
                        <x-admin.enlace :href="route('admin.requisitos.index')" activa="admin.requisitos.*" icono="requisitos">Requisitos de documentos</x-admin.enlace>
                    @endcan

                    @canany([UserPermission::GestionarUsuarios->value, UserPermission::GestionarPersonas->value, UserPermission::VerAuditoria->value])
                        <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Sistema</p>
                    @endcanany

                    @can(UserPermission::GestionarUsuarios->value)
                        <x-admin.enlace :href="route('admin.usuarios.index')" activa="admin.usuarios.*" icono="usuarios">Usuarios</x-admin.enlace>
                    @endcan

                    @can(UserPermission::GestionarPersonas->value)
                        <x-admin.enlace :href="route('admin.personas.index')" activa="admin.personas.*" icono="personas">Personas</x-admin.enlace>
                    @endcan

                    @can(UserPermission::VerAuditoria->value)
                        <x-admin.enlace :href="route('admin.auditoria.index')" activa="admin.auditoria.*" icono="auditoria">Auditoría</x-admin.enlace>
                    @endcan
                </nav>

                <div class="shrink-0 space-y-1 border-t border-slate-800 p-3">
                    <x-admin.enlace :href="route('admin.ayuda')" activa="admin.ayuda" icono="ayuda">Ayuda</x-admin.enlace>
                    <a href="{{ route('panel') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-slate-800 hover:text-white">
                        <x-admin.icono nombre="volver" />
                        <span>Volver al sitio</span>
                    </a>
                </div>
            </aside>

            <div class="lg:pl-64">
                {{-- Barra superior --}}
                <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
                    <button type="button" x-on:click="menuAbierto = true"
                            class="-ml-1 rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                            aria-controls="menu-lateral" x-bind:aria-expanded="menuAbierto.toString()">
                        <span class="sr-only">Abrir el menú</span>
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <h1 class="truncate text-lg font-semibold text-slate-800">{{ $titulo }}</h1>

                    <div class="ml-auto flex items-center gap-4">
                        <span class="hidden text-sm text-slate-600 sm:inline">{{ auth()->user()->display_name }}</span>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </header>

                <main class="px-4 py-6 sm:px-6">
                    {{-- Aviso de que algo salió bien (`status`) o mal (`error`): ventana al centro, ver components/admin/aviso.blade.php --}}
                    @if (session('status') || session('error'))
                        <x-admin.aviso :mensaje="session('status') ?? session('error')" :error="! session('status')" />
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- JavaScript propio de cada pantalla (@push('scripts') en la vista) --}}
        @stack('scripts')
    </body>
</html>
