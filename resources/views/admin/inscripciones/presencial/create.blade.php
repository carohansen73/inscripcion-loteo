<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('admin.inscripciones.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                ← Volver a Inscripciones
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Cargar inscripción presencial
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto px-5 sm:px-6 lg:px-8">
            <form method="POST"
                  action="{{ route('admin.inscripciones.presencial.store') }}"
                  enctype="multipart/form-data"
                  class="p-6 bg-white shadow-sm rounded-lg space-y-6">
                @csrf

                @if ($errors->any())
                    <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">DNI *</label>
                        <input type="text" name="dni" value="{{ old('dni') }}" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">CUIL</label>
                        <input type="text" name="cuil" value="{{ old('cuil') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nombre *</label>
                        <input type="text" name="nombre" value="{{ old('nombre') }}" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Apellido *</label>
                        <input type="text" name="apellido" value="{{ old('apellido') }}" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Fecha de nacimiento</label>
                        <input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                        <input type="text" name="telefono" value="{{ old('telefono') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Localidad</label>
                        <input type="text" name="localidad" value="{{ old('localidad') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Calle</label>
                        <input type="text" name="calle" value="{{ old('calle') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Número</label>
                        <input type="text" name="numero" value="{{ old('numero') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 border-t border-gray-200 pt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nacionalidad</label>
                        <input type="text" name="nacionalidad" value="{{ old('nacionalidad', 'Argentina') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Estado civil</label>
                        <input type="text" name="estado_civil" value="{{ old('estado_civil') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Piso</label>
                        <input type="text" name="piso" value="{{ old('piso') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Departamento</label>
                        <input type="text" name="departamento" value="{{ old('departamento') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>
                </div>

                <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg space-y-3"
                     x-data="{ crearUsuario: {{ old('crear_usuario') ? 'true' : 'false' }} }">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-800">
                        <input type="checkbox" name="crear_usuario" value="1" x-model="crearUsuario" class="rounded border-gray-300">
                        Crear cuenta web para el ciudadano y vincularle esta inscripción
                    </label>

                    <div x-show="crearUsuario" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Contraseña inicial (opcional)</label>
                            <input type="text" name="password_inicial" value="{{ old('password_inicial') }}"
                                   placeholder="Si queda vacío, se usa el DNI"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <p class="text-xs text-gray-500 self-end pb-2">
                            Se creará con rol Ciudadano usando el Email cargado arriba y el correo ya verificado.
                        </p>
                    </div>
                </div>

                <div class="space-y-3 border-t border-gray-200 pt-4">
                    <h3 class="font-medium text-gray-900">Garante (opcional)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <input type="text" name="garante[dni]" value="{{ old('garante.dni') }}" placeholder="DNI"
                               class="rounded-md border-gray-300 shadow-sm text-sm">
                        <input type="text" name="garante[cuil]" value="{{ old('garante.cuil') }}" placeholder="CUIL"
                               class="rounded-md border-gray-300 shadow-sm text-sm">
                        <input type="text" name="garante[telefono]" value="{{ old('garante.telefono') }}" placeholder="Teléfono"
                               class="rounded-md border-gray-300 shadow-sm text-sm">
                        <input type="text" name="garante[nombre]" value="{{ old('garante.nombre') }}" placeholder="Nombre"
                               class="rounded-md border-gray-300 shadow-sm text-sm">
                        <input type="text" name="garante[apellido]" value="{{ old('garante.apellido') }}" placeholder="Apellido"
                               class="rounded-md border-gray-300 shadow-sm text-sm">
                        <input type="email" name="garante[email]" value="{{ old('garante.email') }}" placeholder="Email"
                               class="rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                </div>

              @if ($tiposDocumento->isNotEmpty())
                    <div class="space-y-3 border-t border-gray-200 pt-4">
                        <h3 class="font-medium text-gray-900">Documentación adjunta (PDF o imagen, máx. 10 MB)</h3>
                        @foreach ($tiposDocumento as $tipo)
                            <div>
                                <label class="block text-sm text-gray-700">
                                    {{ $tipo->nombre ?? 'Documento #'.$tipo->id }}
                                </label>
                                <input type="file" name="documentos[{{ $tipo->id }}]" accept=".pdf,.jpg,.jpeg,.png"
                                       class="mt-1 block w-full text-sm text-gray-600">
                            </div>
                        @endforeach
                    </div>
                @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700">Observaciones de oficina</label>
                    <textarea name="mensaje_oficina" rows="3"
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('mensaje_oficina') }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition">
                        Guardar inscripción
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
