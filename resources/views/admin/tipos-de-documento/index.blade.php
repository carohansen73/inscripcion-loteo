{{--
    Tipos de documento: los papeles que existen. Acá se agrega uno nuevo para poder pedirlo (después se lo pide a quien
    corresponda desde "Requisitos") y se cambia su nombre, formatos y tamaño. Un tipo se elimina solo si ningún requisito
    lo pide y nadie subió uno; los que el sistema necesita no se eliminan.
    Dónde tocar: columnas acá; las reglas en App\Services\GestionDeTiposDeDocumentoService.
--}}
<x-admin-layout titulo="Tipos de documento">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-sm text-slate-600">
            Los papeles que existen. Si necesitás pedir uno nuevo, agregalo acá y después pedilo desde
            <a href="{{ route('admin.requisitos.index') }}" class="font-medium text-brand-strong hover:underline">Requisitos</a>.
        </p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.requisitos.index') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium text-brand-strong shadow-sm hover:bg-slate-50">← Requisitos</a>
            <a href="{{ route('admin.requisitos.tipos.nuevo') }}" class="rounded-xl bg-brand-strong px-4 py-3 text-sm font-medium text-white hover:opacity-90">Agregar tipo de documento</a>
        </div>
    </div>

    @if ($errors->any())
        <p role="alert" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Tipos de documento</caption>
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Documento</th>
                    <th scope="col" class="px-4 py-3 font-medium">Se sube</th>
                    <th scope="col" class="px-4 py-3 font-medium">Formatos</th>
                    <th scope="col" class="px-4 py-3 font-medium">Máx. PDF</th>
                    <th scope="col" class="px-4 py-3 font-medium">Requisitos</th>
                    <th scope="col" class="px-4 py-3 font-medium">Subidos</th>
                    <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($tipos as $tipo)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{{ $tipo->name }}</p>
                            @if ($servicio->esProtegido($tipo))
                                <p class="text-xs text-slate-500">Lo usa el sistema: no se elimina.</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $tipo->owner->value === 'persona' ? 'Una vez (vale para los años siguientes)' : 'Cada año' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ strtoupper(str_replace(',jpeg', '', $tipo->allowed_formats)) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ round($tipo->max_kb / 1024) }} MB</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $tipo->requirements_count }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $tipo->documents_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('admin.requisitos.tipos.editar', $tipo) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-strong ring-1 ring-brand/30 hover:bg-brand/10">
                                    Editar<span class="sr-only"> {{ $tipo->name }}</span>
                                </a>

                                @if (! $servicio->esProtegido($tipo) && $tipo->requirements_count === 0 && $tipo->documents_count === 0)
                                    <form method="POST" action="{{ route('admin.requisitos.tipos.eliminar', $tipo) }}"
                                          onsubmit="return confirm('¿Eliminar este tipo de documento? No se pide en ningún requisito y nadie subió uno.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50">
                                            Eliminar<span class="sr-only"> {{ $tipo->name }}</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Todavía no hay tipos de documento.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
