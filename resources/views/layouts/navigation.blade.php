{{--
    Menú del alumno. En celular el menú se abre como un panel flotante sobre la página.
--}}
<nav x-data="{ open: false }"
     x-effect="document.body.classList.toggle('overflow-hidden', open)"
     @keydown.escape.window="open = false"
     @resize.window="if (window.innerWidth >= 640) open = false"
     class="relative z-50 bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ auth()->user()->tieneRolDeAdministracion() ? route('admin.dashboard') : route('panel') }}">
                        <x-brand-logo />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @unless (auth()->user()->tieneRolDeAdministracion())
                        <x-nav-link :href="route('panel')" :active="request()->routeIs('panel')">
                            Mi panel
                        </x-nav-link>
                    @endunless
                    @can(\App\Enums\UserPermission::AccederAlPanel->value)
                        <x-nav-link :href="route('admin.dashboard')" :active="false">
                            Administración
                        </x-nav-link>
                    @endcan
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-lg focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand transition ease-in-out duration-150 {{ request()->routeIs('profile.*') ? 'bg-indigo-50 text-brand-strong' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                            <div>{{ Auth::user()->display_name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" :aria-expanded="open.toString()" aria-label="Menú" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-hidden focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Fondo desenfocado: empieza debajo de la barra, así la barra queda a la vista. Al tocarlo se cierra el menú. -->
    <div x-show="open" x-cloak @click="open = false"
         x-transition.opacity.duration.200ms
         class="fixed inset-x-0 top-16 bottom-0 z-30 bg-slate-900/30 backdrop-blur-sm sm:hidden" aria-hidden="true"></div>

    <!-- Responsive Navigation Menu: flota sobre la página, pegado debajo de la barra -->
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="absolute inset-x-0 top-full z-40 max-h-[calc(100vh-4rem)] overflow-y-auto bg-white border-b border-gray-100 shadow-lg sm:hidden">
        <div class="p-2 space-y-1">
            @unless (auth()->user()->tieneRolDeAdministracion())
                <x-responsive-nav-link :href="route('panel')" :active="request()->routeIs('panel')">
                    Mi panel
                </x-responsive-nav-link>
            @endunless
            @can(\App\Enums\UserPermission::AccederAlPanel->value)
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="false">
                    Administración
                </x-responsive-nav-link>
            @endcan
        </div>

        <!-- Responsive Settings Options -->
        <div class="p-2 border-t border-gray-100">
            <div class="px-3 pt-2">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->display_name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-2 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
