{{-- Las dos pestañas de la auditoría. Dónde tocar: agregar una pestaña = una ruta más con el permiso `ver_auditoria` y un enlace acá. --}}
<nav class="mb-4 flex gap-2 border-b border-slate-200" aria-label="Secciones de la auditoría">
    @foreach ([
        ['admin.auditoria.index', 'Cambios en el panel'],
        ['admin.auditoria.inscripciones', 'Historial de inscripciones'],
    ] as [$ruta, $texto])
        <a href="{{ route($ruta) }}"
           @if (request()->routeIs($ruta)) aria-current="page" @endif
           class="-mb-px border-b-2 px-3 py-2 text-sm font-medium {{ request()->routeIs($ruta) ? 'border-indigo-600 text-brand-strong' : 'border-transparent text-slate-600 hover:text-slate-800' }}">
            {{ $texto }}
        </a>
    @endforeach
</nav>
