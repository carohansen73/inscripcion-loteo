<x-app-layout>
    <x-inscripcion.marco
        :paso="$paso"
        :inscripcion="$inscripcion"
        :volver-url="route('admin.inscripciones.show', $inscripcion)"
        volver-texto="← Volver a la inscripción">

        @if (session('status'))
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ route('admin.inscripciones.presencial.paso.guardar', [$inscripcion, $paso]) }}"
              enctype="multipart/form-data"
              class="space-y-8">
            @csrf

            {{-- Acá incluís el partial del paso actual, por ejemplo: --}}
            {{-- @includeIf('admin.inscripciones.presencial.pasos.' . $paso->value) --}}


                <x-inscripcion.persona
    :persona="$inscripcion->solicitante"
    :bloqueados="[]" />


            @if (!empty($tiposDocumento))
                <x-inscripcion.documentos
                    :documentos="$tiposDocumento"
                    :existentes="$inscripcion->documentos"
                    formatos=".jpg,.jpeg,.png,.pdf" />
            @endif

            <div>
                <label class="block text-sm font-medium text-slate-700">Observaciones de oficina</label>
                <textarea name="mensaje_oficina" rows="3"
                          class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">{{ old('mensaje_oficina', $inscripcion->mensaje_oficina) }}</textarea>
            </div>

            <x-inscripcion.navegacion :paso="$paso" :inscripcion="$inscripcion" />
        </form>
    </x-inscripcion.marco>
</x-app-layout>
