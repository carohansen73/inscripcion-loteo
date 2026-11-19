{{--
    Aviso en una ventana (modal) al centro de la pantalla, para que la administración se entere de que algo salió bien
    o mal (decidir una beca, dar de alta a un administrador, guardar una configuración...) sin tener que buscar el mensaje.
    Se cierra con el botón, con Esc o tocando afuera. Lo muestra solo el layout del panel (layouts/admin.blade.php).

    Cómo se usa: no hace falta hacer nada en cada pantalla. Cualquier controller del panel que haga
    `->with('status', 'Listo...')` (salió bien) o `->with('error', 'No se pudo...')` (salió mal) dispara este aviso.
    Dónde tocar: el diseño, acá; los títulos ("Listo" / "No se pudo completar"), acá abajo.
--}}
@props(['mensaje', 'error' => false])

<div x-data="{ abierto: true }"
     x-init="$nextTick(() => $refs.entendido?.focus())"
     x-show="abierto"
     x-cloak
     x-transition.opacity
     @keydown.escape.window="abierto = false"
     class="fixed inset-0 z-[60] flex items-center justify-center px-5">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="abierto = false" aria-hidden="true"></div>

    <div role="alertdialog" aria-modal="true" aria-labelledby="aviso-titulo" aria-describedby="aviso-mensaje"
         class="relative w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-xl">
        <div @class([
            'mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full',
            'bg-red-50 text-red-600' => $error,
            'bg-indigo-50 text-brand-strong' => ! $error,
        ])>
            @if ($error)
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
            @else
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            @endif
        </div>

        <h2 id="aviso-titulo" class="text-lg font-semibold text-slate-800">{{ $error ? 'No se pudo completar' : 'Listo' }}</h2>
        <p id="aviso-mensaje" class="mt-2 break-words text-sm text-slate-600">{{ $mensaje }}</p>

        <button type="button" x-ref="entendido" @click="abierto = false"
                class="mt-6 w-full rounded-xl bg-brand-gradient px-5 py-3 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2">
            Entendido
        </button>
    </div>
</div>
