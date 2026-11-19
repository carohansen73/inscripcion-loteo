<nav class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <a href="{{ route('home') }}">
                <x-brand-logo />
            </a>

            <div class="flex items-center gap-3">
                <x-ui.button :href="route('login')" variant="outline">Ingresar</x-ui.button>
                <x-ui.button :href="route('register')">Registrarme</x-ui.button>
            </div>
        </div>
    </div>
</nav>
