<section class="py-12">
    <div class="my-6 grid grid-cols-12  items-stretch">

        <div class="col-span-12 sm:col-span-6">
             <img class="object-cover h-full" src="{{ asset('/img/estudio.png') }}" alt="" />
        </div>
        <div class="col-span-12 sm:col-span-6 bg-white h-full  p-6">

            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold  mb-3">¿Tenés dudas?</h2>
                <p class=" text-base mb-6">Escribinos y te respondemos a la brevedad</p>
                <div class="w-20 h-1 bg-sky-500 mx-auto rounded-full"></div>
            </div>

            {{-- Mensaje de éxito --}}
            @if(session('contacto_ok'))
                <div class="mb-6 p-4 rounded-lg bg-green-500/20 border border-green-500/40 text-green-300 text-sm">
                    ✓ Tu consulta fue enviada correctamente. Te respondemos pronto.
                </div>
            @endif

            {{-- Errores de validación --}}
            @if($errors->any())
                <div class="mb-6 p-4 rounded-lg bg-red-500/20 border border-red-500/40 text-red-300 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('contacto.enviar') }}" method="POST" class="space-y-6">
                @csrf

                {{-- Nombre y apellido --}}
                <div class="grid md:grid-cols-2 gap-6">
                    <div class="relative z-0 w-full group">
                        <input
                            type="text"
                            name="nombre"
                            id="nombre"
                            value="{{ old('nombre') }}"
                            class="block py-2.5 px-0 w-full text-sm text-white bg-transparent border-0 border-b-2 border-gray-500 appearance-none focus:outline-none focus:ring-0 focus:border-sky-500 peer"
                            placeholder=" "
                            required
                        />
                        <label for="nombre" class="absolute text-sm text-gray-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:text-sky-400 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">
                            Nombre
                        </label>
                    </div>
                    <div class="relative z-0 w-full group">
                        <input
                            type="text"
                            name="apellido"
                            id="apellido"
                            value="{{ old('apellido') }}"
                            class="block py-2.5 px-0 w-full text-sm text-white bg-transparent border-0 border-b-2 border-gray-500 appearance-none focus:outline-none focus:ring-0 focus:border-sky-500 peer"
                            placeholder=" "
                            required
                        />
                        <label for="apellido" class="absolute text-sm text-gray-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:text-sky-400 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">
                            Apellido
                        </label>
                    </div>
                </div>

                {{-- Email y teléfono --}}
                <div class="grid md:grid-cols-2 gap-6">
                    <div class="relative z-0 w-full group">
                        <input
                            type="email"
                            name="email"
                            id="email"
                            value="{{ old('email') }}"
                            class="w-full
                                rounded-2xl
                                border border-slate-200
                                bg-white
                                px-4 py-3
                                focus:ring-4
                                focus:ring-sky-100
                                focus:border-sky-500
                                transition"
                            placeholder=" "
                            required
                        />
                        <label for="email" class="absolute text-sm text-gray-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:text-sky-400 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">
                            Email
                        </label>
                    </div>
                    <div class="relative z-0 w-full group">
                        <input
                            type="tel"
                            name="telefono"
                            id="telefono"
                            value="{{ old('telefono') }}"
                            class="block py-2.5 px-0 w-full text-sm text-white bg-transparent border-0 border-b-2 border-gray-500 appearance-none focus:outline-none focus:ring-0 focus:border-sky-500 peer"
                            placeholder=" "
                        />
                        <label for="telefono" class="absolute text-sm text-gray-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:text-sky-400 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">
                            Teléfono (opcional)
                        </label>
                    </div>
                </div>

                {{-- Mensaje --}}
                <div class="relative z-0 w-full group">
                    <textarea
                        name="mensaje"
                        id="mensaje"
                        rows="4"
                        class="block py-2.5 px-0 w-full text-sm text-white bg-transparent border-0 border-b-2 border-gray-500 appearance-none resize-none focus:outline-none focus:ring-0 focus:border-sky-500 peer"
                        placeholder=" "
                        required
                    >{{ old('mensaje') }}</textarea>
                    <label for="mensaje" class="absolute text-sm text-gray-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:text-sky-400 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">
                        Tu consulta
                    </label>
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center gap-2 text-sm font-medium text-white bg-sky-600 hover:bg-sky-700 focus:ring-4 focus:ring-sky-800 rounded-lg px-6 py-2.5 transition focus:outline-none"
                >
                    Enviar consulta
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/>
                    </svg>
                </button>

            </form>
        </div>

    </div>













    {{-- cards 2 blancas con img --}}
    <div class="my-6 grid grid-cols-12 items-stretch gap-4 p-6">

        <div class="col-span-12 sm:col-span-4 ">
            <div class="bg-neutral-primary-soft h-full max-w-sm p-6 rounded-2xl shadow-xs relative overflow-hidden flex flex-col items-center justify-center text-center">
                <a href="#"  class="mb-3">
                    <svg class="w-28 h-28 text-sky-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                </a>
                <a href="#" >
                    <h5 class=" mb-4 text-2xl font-semibold tracking-tight text-heading">Correo electrónico</h5>
                </a>
                <p class="font-bold text-body">becas@tresarroyos.gov.ar</p>
            </div>
        </div>

       <div class="col-span-12 sm:col-span-4 ">
            <div class="bg-neutral-primary-soft h-full max-w-sm p-6 rounded-2xl shadow-xs relative overflow-hidden flex flex-col items-center justify-center text-center">
                <a href="#" class="mb-3">
                    <svg class="w-28 h-28 text-sky-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                    </svg>
                </a>
                <a href="#" >
                    <h5 class=" mb-4 text-2xl font-semibold tracking-tight text-heading">Telefono</h5>
                </a>
                <p class="font-bold text-body ">2983-555555</p>
            </div>
        </div>

        <div class="col-span-12 sm:col-span-4 ">
            <div class="bg-neutral-primary-soft h-full  max-w-sm p-6 rounded-2xl shadow-xs relative overflow-hidden flex flex-col items-center justify-center text-center">
                <a href="#"  class="mb-3">
                    <svg class="w-28 h-28 text-pink-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </a>
                <a href="#" >
                    <h5 class=" mb-4 text-2xl font-semibold tracking-tight text-heading">Horario de atención</h5>
                </a>
                <p class="font-bold text-body ">Lunes a viernes, de 8:00 a 13:00hs.</p>

            </div>
        </div>

    </div>


    </section>
