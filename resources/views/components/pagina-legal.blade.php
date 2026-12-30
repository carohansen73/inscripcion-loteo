{{--
    Marco de las páginas de texto legal (resources/views/legales). Propiedades: `titulo` y `actualizado`.
    El aviso de "borrador" se va con LOTEO_LEGALES_APROBADOS=true en el .env, cuando Legales apruebe los textos.
--}}
@props(['titulo', 'actualizado'])

<x-app-layout>
    <article class="mx-auto max-w-3xl px-5 py-12 leading-relaxed text-slate-700 sm:px-8
        [&_h2]:mt-10 [&_h2]:mb-3 [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-secondary
        [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-5 [&_a]:font-semibold [&_a]:text-brand-strong [&_a]:underline">
        @unless (config('loteo.legales_aprobados'))
            <div role="note" class="mb-8 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <strong>Borrador.</strong> Este texto todavía no fue aprobado por la Municipalidad.
            </div>
        @endunless

        <h1 class="font-display text-3xl font-black text-secondary sm:text-4xl">{{ $titulo }}</h1>
        <p class="text-sm text-slate-600">Última actualización: {{ $actualizado }}</p>

        {{ $slot }}
    </article>
</x-app-layout>
