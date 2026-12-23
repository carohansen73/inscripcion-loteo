<nav class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <a href="{{ route('home') }}">
                <x-brand-logo :texto-en-celular="false" />
            </a>

            {{-- En celular los botones van más compactos para que entren al lado de la estrella del logo. --}}
            <div class="flex items-center gap-2 sm:gap-3">
                <x-ui.button :href="route('login')" variant="outline" class="max-sm:px-3 max-sm:py-2">Ingresar</x-ui.button>
                <x-ui.button :href="route('register')" class="max-sm:px-3 max-sm:py-2">Registrarme</x-ui.button>
            </div>
        </div>
    </div>
</nav>
