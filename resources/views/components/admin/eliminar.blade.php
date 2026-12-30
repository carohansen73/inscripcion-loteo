{{-- Botón de borrado definitivo, con ventana de confirmación. El contenido explica qué se borra. --}}
@props(['action', 'titulo', 'boton'])

<div>
    <button type="button" onclick="this.nextElementSibling.showModal()"
            class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50">{{ $boton }}</button>

    <dialog aria-label="{{ $titulo }}" onclick="if (event.target === this) this.close()"
            class="m-auto w-full max-w-md rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ $action }}" onsubmit="this.querySelector('[type=submit]').disabled = true" class="p-6 text-left">
            @csrf
            @method('DELETE')
            <h3 class="text-base font-semibold text-slate-900">{{ $titulo }}</h3>
            <div class="mt-2 space-y-2 text-sm leading-relaxed text-slate-600">{{ $slot }}</div>
            <div class="mt-6 flex justify-end gap-2.5">
                <button type="button" autofocus onclick="this.closest('dialog').close()"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Cancelar</button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700 disabled:opacity-60">Sí, eliminar</button>
            </div>
        </form>
    </dialog>
</div>
