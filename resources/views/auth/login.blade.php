<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- Aviso fijo: Tienen que volver a registrarse en el nuevo sitio. --}}
    <div class="mb-4 rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="note">
        <p class="font-bold">¡Importante! Estrenamos un nuevo sitio web</p>
        <p class="mt-2">Actualizamos nuestra plataforma y, por este motivo, los usuarios y las contraseñas del sitio anterior ya no están disponibles.</p>
        <p class="mt-2">Si ya tenías una cuenta, deberás <strong>registrarte nuevamente</strong> para poder ingresar al nuevo sitio.</p>
        <p class="mt-2">¡Gracias por tu comprensión!</p>
    </div>

    {{-- Explicación extra cuando las credenciales no existen (error de login fallido - necesitan volver a registrarse). --}}
    @if ($errors->get('email') === [__('auth.failed')])
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
            <p>Si tenías una cuenta en nuestro sitio anterior, tené en cuenta que esta es una nueva plataforma y tus credenciales anteriores ya no son válidas.</p>
            <p class="mt-2">Para acceder, deberás crear una nueva cuenta desde la opción <a href="{{ route('register') }}" class="font-semibold underline">Registrarse</a>.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded-sm border-gray-300 text-indigo-600 shadow-xs focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-hidden focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-6 border-t border-gray-100 pt-4 text-center text-sm text-gray-600">
        ¿Todavía no tenés cuenta?
        <a href="{{ route('register') }}" class="font-semibold text-brand-strong hover:underline">Registrate</a>
    </p>
</x-guest-layout>
