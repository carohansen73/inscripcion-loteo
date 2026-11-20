{{--
    Una entrada del menú lateral del panel de administración.
    Uso:  <x-admin.enlace :href="route('admin.dashboard')" activa="admin.dashboard" icono="inicio">Inicio</x-admin.enlace>
    `icono` es el nombre de un icono de components/admin/icono.blade.php (opcional).
    `activa` es el nombre de la ruta (se admite el * al final, ej. "admin.inscripciones.*"): si estás en esa pantalla, el enlace se marca.
--}}
@props(['href', 'activa', 'icono' => null])

@php($estaActiva = request()->routeIs($activa))

<a href="{{ $href }}"
   @if ($estaActiva) aria-current="page" @endif
   @class([
       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
       'bg-brand-strong text-white' => $estaActiva,
       'hover:bg-slate-800 hover:text-white' => ! $estaActiva,
   ])>
    @if ($icono)
        <x-admin.icono :nombre="$icono" />
    @endif
    <span>{{ $slot }}</span>
</a>
