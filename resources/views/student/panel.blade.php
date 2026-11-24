{{-- "Mi panel": la home del alumno con sesión. La versión sin sesión es student/home. --}}
<x-app-layout>
    <x-ui.section class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 py-10">
        <p class="text-sm font-medium text-brand">Mi panel</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-800">Hola, {{ auth()->user()->display_name }}</h1>
        <p class="mt-2 text-slate-600">{{ $headline }}</p>
    </x-ui.section>

    @if (session('status') || session('error'))
        <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">
            <p role="status" @class([
                'rounded-xl px-4 py-3 text-sm',
                'bg-indigo-50 text-indigo-700' => session('status'),
                'bg-red-50 text-red-700' => session('error'),
            ])>{{ session('status') ?? session('error') }}</p>
        </div>
    @endif

    {{-- Cuenta de cobro: solo si le aprobaron una beca. --}}
    @if ($cuenta)
        {{-- Si la cuenta fue rechazada, el cartel se pinta de rojo (borde, fondo, ícono y botón) para que se note que hay que corregirla. --}}
        @php($cuentaRechazada = $cuenta['estado'] === \App\Enums\AccountStatus::Rechazada)
        <section class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 mb-8" aria-labelledby="cuenta-titulo">
            <div @if ($cuentaRechazada) role="alert" @endif @class([
                    'rounded-2xl p-6 sm:flex sm:items-center sm:justify-between sm:gap-6',
                    'border-2 border-red-500 bg-red-50' => $cuentaRechazada,
                    'border border-brand/20 bg-white' => ! $cuentaRechazada,
                ])>
                <div class="flex gap-3">
                    @if ($cuentaRechazada)
                        <svg class="mt-0.5 h-6 w-6 shrink-0 text-red-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    @endif
                <div>
                    <h2 id="cuenta-titulo" @class(['text-lg font-semibold', 'text-red-800' => $cuentaRechazada, 'text-slate-800' => ! $cuentaRechazada])>
                        @if ($cuenta['estado'] === \App\Enums\AccountStatus::Rechazada)
                            Tenés que volver a cargar tu cuenta de cobro
                        @else
                            {{ $cuenta['cargada'] ? 'Tu cuenta de cobro está cargada' : 'Cargá tu cuenta de cobro' }}
                        @endif
                    </h2>
                    <p @class(['mt-1 text-sm', 'text-red-900' => $cuentaRechazada, 'text-slate-600' => ! $cuentaRechazada])>
                        @if ($cuentaRechazada)
                            Revisamos la cuenta que cargaste (CBU terminado en {{ $cuenta['ultimos_digitos'] }}) y hay que corregirla.
                            @if ($cuenta['motivo_rechazo'])
                                <span class="block mt-1 font-semibold">Motivo: {{ $cuenta['motivo_rechazo'] }}</span>
                            @endif
                        @elseif ($cuenta['cargada'])
                            CBU terminado en {{ $cuenta['ultimos_digitos'] }}@if ($cuenta['titular']), titular {{ $cuenta['titular'] }}@endif.
                            @if ($cuenta['estado'] === \App\Enums\AccountStatus::Verificada)
                                Ya la revisamos y está todo bien.
                            @endif
                        @else
                            Te aprobaron una beca. Para poder pagártela, cargá el CBU de tu cuenta del Banco Provincia.
                        @endif
                    </p>
                </div>
                </div>
                <x-ui.button :href="route('cuenta')" :variant="$cuentaRechazada ? 'danger' : ($cuenta['cargada'] ? 'outline' : 'primary')" class="mt-4 sm:mt-0 shrink-0">
                    {{ $cuenta['estado'] === \App\Enums\AccountStatus::Rechazada ? 'Cargar la cuenta de nuevo' : ($cuenta['cargada'] ? 'Cambiar mi cuenta' : 'Cargar mi cuenta') }}
                </x-ui.button>
            </div>
        </section>
    @endif

    <x-scholarship-cards :cards="$cards" />

    {{-- Contacto (reutilizable en otras vistas) --}}
    <x-contact-form />
</x-app-layout>
