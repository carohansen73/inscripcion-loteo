{{--
    Una fila de documento en la ficha de la inscripción (dentro de un grupo de la sección "Documentos"): qué documento, en
    qué estado, el enlace "Ver" (abre el archivo en otra pestaña) y los botones de revisión. Las fotos del DNI no van acá:
    van junto a los datos de la persona (components/admin/dni.blade.php).
    Dónde tocar: las columnas, acá (y sus títulos, en show.blade.php); la revisión, en _revision.blade.php; los grupos, en
    DetalleAdminService::agruparDocumentos().
--}}
<tr>
    <td class="py-2 pr-4 align-top text-slate-800">{{ $pedido->tipo->name }}</td>
    <td class="whitespace-nowrap py-2 pr-4 align-top">
        @if ($pedido->documento !== null)
            <x-ui.badge tone="brand">Subido</x-ui.badge>
        @elseif ($pedido->obligatorio)
            <x-ui.badge tone="accent">Falta (obligatorio)</x-ui.badge>
        @else
            <x-ui.badge tone="neutral">No subido (opcional)</x-ui.badge>
        @endif
    </td>
    <td class="py-2 pr-4 align-top">
        @if ($pedido->documento !== null)
            <a href="{{ route('documentos.mostrar', $pedido->documento) }}" target="_blank" rel="noopener"
               class="font-medium text-brand-strong hover:underline">Ver<span class="sr-only"> {{ $pedido->tipo->name }}</span></a>
        @else
            —
        @endif
    </td>
    <td class="py-2 align-top">
        @if ($pedido->documento !== null)
            @include('admin.inscripciones._revision', ['pedido' => $pedido, 'inscripcion' => $inscripcion])
        @else
            —
        @endif
    </td>
</tr>
