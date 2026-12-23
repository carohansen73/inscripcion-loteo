{{-- 401: hace falta ingresar. --}}
<x-error-page codigo="401" titulo="Tenés que ingresar" mensaje="Para ver esta página necesitás iniciar sesión.">
    <x-slot:acciones>
        <x-ui.button size="lg" :href="url('/login')">Ingresar</x-ui.button>
        <x-ui.button size="lg" variant="outline" :href="url('/')">Ir al inicio</x-ui.button>
    </x-slot:acciones>
</x-error-page>
