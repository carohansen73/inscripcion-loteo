{{-- Una parte de la inscripción en el detalle del panel, con lo que falta y el botón que lleva a editar ese paso. --}}
@use('App\Enums\UserPermission')
@props(['inscripcion', 'paso', 'titulo', 'pendientes' => []])

<section class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="font-semibold text-gray-900">{{ $titulo }}</h3>
        @can(UserPermission::CargarPresenciales->value)
            <a href="{{ route('admin.inscripciones.presencial.paso', [$inscripcion, $paso]) }}" aria-label="Editar: {{ $titulo }}"
               class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-800 transition hover:bg-gray-50">Editar</a>
        @endcan
    </div>

    @if ($pendientes[$paso->value] ?? [])
        <ul class="space-y-1 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            @foreach ($pendientes[$paso->value] as $aviso)
                <li>{{ $aviso }}</li>
            @endforeach
        </ul>
    @endif

    {{ $slot }}
</section>
