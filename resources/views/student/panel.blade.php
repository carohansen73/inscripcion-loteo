{{-- "Mi panel": la home del alumno con sesión. La versión sin sesión es student/home. --}}
<x-app-layout>
    <x-ui.section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <p class="text-sm font-medium text-brand">Mi panel</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-800">Hola, {{ auth()->user()->display_name }}</h1>
        <p class="mt-2 text-slate-600">{{ $headline }}</p>
    </x-ui.section>

    @if (session('status') || session('error'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p role="status" @class([
                'rounded-xl px-4 py-3 text-sm',
                'bg-indigo-50 text-indigo-700' => session('status'),
                'bg-red-50 text-red-700' => session('error'),
            ])>{{ session('status') ?? session('error') }}</p>
        </div>
    @endif

    {{-- Cuenta de cobro: solo si le aprobaron una beca. Es una sola cuenta para todas sus becas. --}}
    @if ($cuenta)
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-8" aria-labelledby="cuenta-titulo">
            <div class="rounded-2xl border border-brand/20 bg-white p-6 sm:flex sm:items-center sm:justify-between sm:gap-6">
                <div>
                    <h2 id="cuenta-titulo" class="text-lg font-semibold text-slate-800">
                        @if ($cuenta['estado'] === \App\Enums\AccountStatus::Rechazada)
                            Tenés que volver a cargar tu cuenta de cobro
                        @else
                            {{ $cuenta['cargada'] ? 'Tu cuenta de cobro está cargada' : 'Cargá tu cuenta de cobro' }}
                        @endif
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">
                        @if ($cuenta['estado'] === \App\Enums\AccountStatus::Rechazada)
                            Revisamos la cuenta que cargaste (CBU terminado en {{ $cuenta['ultimos_digitos'] }}) y hay que corregirla.
                            @if ($cuenta['motivo_rechazo'])
                                <span class="block mt-1 font-medium text-slate-800">Motivo: {{ $cuenta['motivo_rechazo'] }}</span>
                            @endif
                        @elseif ($cuenta['cargada'])
                            CBU terminado en {{ $cuenta['ultimos_digitos'] }}@if ($cuenta['titular']), titular {{ $cuenta['titular'] }}@endif.
                            @if ($cuenta['estado'] === \App\Enums\AccountStatus::Verificada)
                                Ya la revisamos y está todo bien.
                            @endif
                            Es una sola cuenta para todas tus becas aprobadas.
                        @else
                            Te aprobaron una beca. Para poder pagártela, cargá el CBU de tu cuenta del Banco Provincia.
                            Es una sola cuenta para todas tus becas aprobadas.
                        @endif
                    </p>
                </div>
                <x-ui.button :href="route('cuenta')" :variant="$cuenta['cargada'] && $cuenta['estado'] !== \App\Enums\AccountStatus::Rechazada ? 'outline' : 'primary'" class="mt-4 sm:mt-0 shrink-0">
                    {{ $cuenta['estado'] === \App\Enums\AccountStatus::Rechazada ? 'Cargar la cuenta de nuevo' : ($cuenta['cargada'] ? 'Cambiar mi cuenta' : 'Cargar mi cuenta') }}
                </x-ui.button>
            </div>
        </section>
    @endif

    <x-scholarship-cards :cards="$cards" />

    {{-- Contacto (reutilizable en otras vistas) --}}
    <x-contact-form />
</x-app-layout>
