{{--
    Requisitos de documentos: qué papeles se piden a cada beca, a quién y en qué paso del formulario. Lo que se cambie
    vale para los borradores y las inscripciones nuevas; lo ya enviado no se vuelve a revisar. Se agrupa por paso, en el
    orden del formulario; al final, los del seguimiento de mitad de año (todavía no se piden en el formulario).
    Dónde tocar: columnas acá; las reglas y el orden en App\Services\GestionDeRequisitosService.
--}}
<x-admin-layout titulo="Requisitos de documentos">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-sm text-slate-600">
            Qué documentos se le piden al alumno en cada paso del formulario. Cambiá si es <strong>obligatorio</strong>, si se pide
            <strong>siempre o solo en la renovación</strong>, el texto de ayuda y el orden; o <strong>agregá</strong> y <strong>eliminá</strong> requisitos.
            Los cambios valen para los borradores y las inscripciones nuevas.
        </p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.requisitos.tipos.index') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium text-brand-strong shadow-sm hover:bg-slate-50">Tipos de documento</a>
            <a href="{{ route('admin.requisitos.nuevo') }}" class="rounded-xl bg-brand-strong px-4 py-3 text-sm font-medium text-white hover:opacity-90">Agregar requisito</a>
        </div>
    </div>

    <nav class="mb-4 flex gap-2" aria-label="Beca">
        @foreach ($becas as $tipo)
            <a href="{{ route('admin.requisitos.index', ['beca' => $tipo->value]) }}"
               @if ($beca === $tipo) aria-current="page" @endif
               @class([
                   'rounded-xl px-4 py-2 text-sm font-medium',
                   'bg-brand-strong text-white' => $beca === $tipo,
                   'bg-white text-slate-700 shadow-sm hover:bg-slate-50' => $beca !== $tipo,
               ])>{{ $tipo->label() }}</a>
        @endforeach
    </nav>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Requisitos de documentos de la {{ $beca->label() }}</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Documento</th>
                    <th scope="col" class="px-4 py-3 font-medium">A quién</th>
                    <th scope="col" class="px-4 py-3 font-medium">Se pide en</th>
                    <th scope="col" class="px-4 py-3 font-medium">Obligatorio</th>
                    <th scope="col" class="px-4 py-3 font-medium">Cuándo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Orden</th>
                    <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($requisitos as $requisito)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{{ $requisito->documentType->name }}</p>
                            @if ($requisito->help_text)
                                <p class="max-w-sm text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($requisito->help_text, 90) }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $requisito->subject->label() }}</td>
                        <td class="px-4 py-3 text-slate-700">
                            @if ($requisito->step)
                                {{ $requisito->step->label() }}
                            @else
                                <x-ui.badge tone="neutral">Seguimiento de mitad de año</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.badge :tone="$requisito->is_required ? 'brand' : 'neutral'">{{ $requisito->is_required ? 'Sí' : 'No' }}</x-ui.badge>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $requisito->applies_to->value === 'renovacion' ? 'Solo en la renovación' : 'Siempre' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $requisito->sort }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('admin.requisitos.editar', $requisito) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-strong ring-1 ring-brand/30 hover:bg-brand/10">
                                    Editar<span class="sr-only"> {{ $servicio->descripcion($requisito) }}</span>
                                </a>

                                @if ($requisito->documentType->code !== \App\Services\DocumentosService::COMPROBANTE_DE_AUSENCIA)
                                    <form method="POST" action="{{ route('admin.requisitos.eliminar', $requisito) }}"
                                          onsubmit="return confirm('¿Dejar de pedir este documento? Los que ya subieron los alumnos quedan guardados.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50">
                                            Eliminar<span class="sr-only"> {{ $servicio->descripcion($requisito) }}</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Esta beca no tiene requisitos cargados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 max-w-3xl text-xs text-slate-500">
        El comprobante de ausencia de madre o padre no se puede eliminar: el sistema lo pide solo cuando uno de los dos no está.
        Si no querés exigirlo, editalo y marcalo como no obligatorio.
    </p>
</x-admin-layout>
