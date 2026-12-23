{{--
    Paso Revisar y enviar.
    - "Tus datos" muestra lo que ya tiene la persona; el resto de los pasos todavía no guarda (B2/B3), así que por ahora
      cada tarjeta dice qué incluye y lleva al paso. Cuando el back devuelva el estado de cada paso, acá va "Completo"/"Falta".
    - "Enviar inscripción" se habilita solo con el pliego aceptado (Alpine). Todavía no envía nada (B4).
    - Fecha de cierre: Convocatoria::vigente()->cierre.
--}}
@php
    $persona = auth()->user()->persona;
    $cierre = \App\Models\Convocatoria::vigente()?->cierre;

    $resumen = [
        \App\Enums\PasoInscripcion::GrupoFamiliar->value => 'Las personas que viven con vos, su DNI y sus ingresos.',
        \App\Enums\PasoInscripcion::Ingresos->value => 'Tu tipo de ingreso, el monto y la certificación o la planilla de testigos.',
        \App\Enums\PasoInscripcion::Fiador->value => 'Los datos del fiador, su DNI y sus ingresos.',
        \App\Enums\PasoInscripcion::Declaraciones->value => 'Las declaraciones juradas firmadas y, si hay menores, sus constancias.',
    ];
@endphp

<x-app-layout>
    <x-inscripcion.marco :paso="$paso">
        <p class="mt-2 text-slate-600">
            Antes de enviar, controlá que esté todo completo. Una vez enviada, no vas a poder modificarla hasta que la revisemos.
        </p>

        @if ($cierre)
            <p class="mt-4 flex items-center gap-2 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                <x-icons.clock class="size-5 shrink-0" />
                <span>La inscripción cierra el <strong>{{ $cierre->translatedFormat('j \d\e F') }} a las {{ $cierre->format('H:i') }} hs</strong>.</span>
            </p>
        @endif

        <ul class="mt-8 space-y-3">
            {{-- Tus datos: lo que ya está cargado --}}
            <li class="rounded-xl border border-slate-200 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="flex items-center gap-2 font-semibold text-slate-800">
                        <x-icons.usuario class="size-5 text-brand" />
                        {{ \App\Enums\PasoInscripcion::Datos->titulo() }}
                    </p>
                    <a href="{{ route('inscripcion.paso', \App\Enums\PasoInscripcion::Datos) }}" class="text-sm font-medium text-brand underline underline-offset-2 hover:text-brand-strong">Revisar</a>
                </div>
                <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Nombre' => $persona?->nombre_completo,
                        'DNI' => $persona?->dni,
                        'Email' => $persona?->email ?? auth()->user()->email,
                        'Teléfono' => $persona?->telefono,
                    ] as $etiqueta => $valor)
                        <div class="flex gap-2">
                            <dt class="text-slate-500">{{ $etiqueta }}:</dt>
                            <dd class="min-w-0 truncate {{ $valor ? 'font-medium text-slate-800' : 'italic text-slate-400' }}">{{ $valor ?: 'Sin completar' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </li>

            {{-- El resto de los pasos --}}
            @foreach ($resumen as $valorPaso => $descripcion)
                @php($item = \App\Enums\PasoInscripcion::from($valorPaso))
                <li class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 p-4">
                    <div class="min-w-0">
                        <p class="flex items-center gap-2 font-semibold text-slate-800">
                            <x-dynamic-component :component="'icons.'.$item->icono()" class="size-5 text-brand" />
                            {{ $item->titulo() }}
                        </p>
                        <p class="mt-1 text-sm text-slate-600">{{ $descripcion }}</p>
                    </div>
                    <a href="{{ route('inscripcion.paso', $item) }}" class="shrink-0 text-sm font-medium text-brand underline underline-offset-2 hover:text-brand-strong">Revisar</a>
                </li>
            @endforeach
        </ul>

        <form novalidate class="mt-8 space-y-6" x-data="{ pliego: false }">
            <fieldset class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <legend class="sr-only">Aceptación del pliego</legend>

                <label class="flex items-start gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="acepta_pliego" value="1" x-model="pliego" class="mt-0.5 size-4 rounded border-slate-300 text-brand focus:ring-brand">
                    <span>
                        Leí y acepto el
                        <a href="https://www.tresarroyos.gov.ar" target="_blank" rel="noopener noreferrer" class="font-medium text-brand underline underline-offset-2 hover:text-brand-strong">Pliego de Bases y Condiciones</a>.
                    </span>
                </label>
            </fieldset>

            <p class="text-sm text-slate-600">
                Al enviarla, te llega un mail con tu número de inscripción. Después podés seguir el estado desde
                <a href="{{ route('panel') }}" class="font-medium text-brand underline underline-offset-2 hover:text-brand-strong">Mi inscripción</a>.
            </p>

            <div class="flex flex-wrap justify-between gap-3">
                <x-ui.button :href="route('inscripcion.paso', $paso->anterior())" variant="outline">← Anterior</x-ui.button>
                <x-ui.button type="button" x-bind:disabled="! pliego" disabled
                             class="disabled:cursor-not-allowed disabled:opacity-50">Enviar inscripción</x-ui.button>
            </div>
            <p x-show="! pliego" class="text-right text-xs text-slate-500">Aceptá el pliego para poder enviarla.</p>
        </form>
    </x-inscripcion.marco>
</x-app-layout>
