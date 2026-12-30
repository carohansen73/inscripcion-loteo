@php $cargados = $formularios->whereNotNull('url')->count(); @endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.inicio') }}" class="text-sm text-gray-500 hover:text-gray-800 transition">← Volver a Administración</a>
        <h2 class="mt-1 font-semibold text-xl text-gray-800 leading-tight">Formularios de declaraciones juradas</h2>
        <p class="mt-0.5 text-sm text-gray-600">
            Cargados: <strong class="text-gray-800">{{ $cargados }} de {{ $formularios->count() }}</strong>
        </p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-5 sm:px-6 lg:px-8 space-y-6">
            <x-admin.avisos />

            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm leading-relaxed text-blue-900">
                Son las declaraciones del punto 5 del pliego. Subí el modelo <strong>en blanco</strong> de cada una, en PDF de hasta 10 MB. Son los que el ciudadano
                descarga, imprime, completa y firma. No subas acá declaraciones ya completadas: estos archivos son públicos.
            </div>

            <ul class="divide-y divide-gray-100 overflow-hidden rounded-xl bg-white shadow-sm">
                @foreach ($formularios as $formulario)
                    @php $tipo = $formulario['tipo']; @endphp
                    <li class="flex flex-wrap items-center justify-between gap-4 p-5">
                        <div class="min-w-0 flex-1 basis-72">
                            <h3 class="font-medium text-gray-900">{{ $formulario['inciso'] }}) {{ $formulario['nombre'] }}</h3>
                            @if ($formulario['url'])
                                <p class="mt-1 text-sm text-gray-600">
                                    <span class="mr-1.5 rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Cargado</span>
                                    {{ $formulario['fecha']->format('d/m/Y H:i') }} · {{ $formulario['kb'] }} KB
                                </p>
                            @else
                                <p class="mt-1"><span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Falta subirlo</span></p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($formulario['url'])
                                <a href="{{ $formulario['url'] }}" target="_blank" rel="noopener" aria-label="Ver {{ $formulario['nombre'] }}"
                                   class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-800 transition hover:bg-gray-50">Ver</a>
                            @endif

                            {{-- Se envía solo al elegir el archivo --}}
                            <form method="POST" action="{{ route('admin.formularios.store', $tipo) }}" enctype="multipart/form-data">
                                @csrf
                                <label class="inline-block cursor-pointer rounded-lg px-4 py-2 text-sm font-medium transition focus-within:ring-2 focus-within:ring-blue-500 focus-within:ring-offset-2 {{ $formulario['url'] ? 'border border-gray-300 bg-white text-gray-800 hover:bg-gray-50' : 'bg-gray-900 text-white hover:bg-gray-800' }}">
                                    {{ $formulario['url'] ? 'Reemplazar' : 'Subir PDF' }}
                                    <input type="file" name="archivo" accept=".pdf,application/pdf" class="sr-only"
                                           aria-label="{{ $formulario['url'] ? 'Reemplazar' : 'Subir' }} {{ $formulario['nombre'] }}"
                                           onchange="if (this.files.length) this.form.submit()">
                                </label>
                            </form>

                            @if ($formulario['url'])
                                <x-admin.eliminar :action="route('admin.formularios.destroy', $tipo)" titulo="¿Eliminar este formulario?" boton="Eliminar">
                                    <p>«{{ $formulario['nombre'] }}» deja de estar disponible para descargar. Podés volver a subirlo cuando quieras.</p>
                                </x-admin.eliminar>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
