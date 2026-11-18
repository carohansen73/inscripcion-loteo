{{--
    Tu DNI: se puede corregir acá (por si lo escribiste mal al registrarte) mientras no hayas enviado una inscripción.
    Después solo lo cambia la administración. Reglas: App\Services\CambioDeDniService. Recibe `$user` y `$puedeCambiarElDni`.
--}}
<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">Tu DNI</h2>

        @if ($puedeCambiarElDni)
            <p class="mt-1 text-sm text-gray-600">
                Si lo escribiste mal al registrarte, corregilo acá. Solo se puede hasta que envíes una inscripción.
                Al cambiarlo, vas a tener que volver a cargar tu CUIL en el paso 1 de la inscripción.
            </p>
        @else
            <p class="mt-1 text-sm text-gray-600">
                Ya enviaste una inscripción, así que no lo podés cambiar vos. Si está mal, escribinos a
                <a href="mailto:{{ config('becas.mails.contacto') }}" class="font-medium text-brand-strong underline">{{ config('becas.mails.contacto') }}</a>
                y lo corregimos.
            </p>
        @endif
    </header>

    @if ($puedeCambiarElDni)
        <form method="post" action="{{ route('profile.dni.update') }}" class="mt-6 space-y-6">
            @csrf
            @method('patch')

            <div>
                <x-input-label for="dni" value="DNI" />
                <x-text-input id="dni" name="dni" type="text" inputmode="numeric" maxlength="10" class="mt-1 block w-full" :value="old('dni', $user->person?->document_number)" required />
                <x-input-error class="mt-2" :messages="$errors->get('dni')" />
            </div>

            <div class="flex items-center gap-4">
                <x-primary-button>Guardar DNI</x-primary-button>

                @if (session('status') === 'dni-updated')
                    <p
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        x-init="setTimeout(() => show = false, 3000)"
                        class="text-sm text-gray-600"
                    >Listo: cambiamos tu DNI.</p>
                @endif
            </div>
        </form>
    @else
        <div class="mt-6">
            <x-input-label for="dni" value="DNI" />
            <x-text-input id="dni" type="text" class="mt-1 block w-full bg-gray-100 text-gray-500 cursor-not-allowed" :value="$user->person?->document_number" disabled />
        </div>
    @endif
</section>
