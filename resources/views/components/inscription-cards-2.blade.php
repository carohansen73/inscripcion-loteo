
<section class="bg-slate-100 py-12">
    <div class="max-w-5xl mx-auto text-center p-4">
        <h1 class="text-3xl font-black text-slate-800 mb-3"> ¿Que trámite necesitas realizar? </h1>
        <p class="text-gray-300 text-slate-600 mb-6">Selecciona la opción que corresponda a tu situación actual. El proceso es rápido y guiado paso a paso</p>
        <div class="w-20 h-1 bg-indigo-500 mx-auto rounded-full"></div>
    </div>


    {{-- cards 2 blancas con img --}}
    <div class="my-6 grid grid-cols-12 gap-4 px-12 ">

        <div class="col-span-12 sm:col-span-4">
          {{-- Card: Beca Estudio --}}
            <div  onclick="createInscription(1)" class="relative overflow-hidden cursor-pointer rounded-2xl p-6 flex flex-col justify-between min-h-52 bg-slate-50 border-l-4 border-indigo-300 hover:shadow-lg">
                <div class="relative z-10">
                    <a class="mb-4">
                        <img class="rounded-base h-48 w-96 object-cover" src="{{ asset('/img/estudio.png') }}" alt="" />
                    </a>
                    <span class="inline-block text-xs font-medium px-3 py-1 rounded-full bg-indigo-100 text-indigo-600 mb-2 mt-4">
                        Universitarios / Terciarios
                    </span>
                    <h5 class="text-xl font-semibold text-slate mb-1">Beca estudio</h5>
                    <p class="text-sm text-slate/75 mb-4">Apoyo económico para estudios superiores</p>
                    <p class="text-xs text-slate/60">Período de inscripción</p>
                    <p class="text-sm font-medium text-slate/90 mb-4">15/12/2026 — 15/03/2027</p>
                    {{-- <button onclick="createInscription({{ $scholarship->id }})"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-white bg-white/20 border border-white/30 rounded-lg px-4 py-2 hover:bg-white/30 transition cursor-pointer">
                        Inscribirme
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </button> --}}
                </div>
                {{-- Ícono decorativo: birrete (Heroicons academic-cap) --}}
                <div class="absolute -bottom-3 -right-3 -rotate-12  pointer-events-none">
                    <svg class="w-28 h-28 text-indigo-300" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M11.7 2.805a.75.75 0 0 1 .6 0A60.65 60.65 0 0 1 22.83 8.72a.75.75 0 0 1-.231 1.337 49.948 49.948 0 0 0-9.902 3.912l-.003.002-.014.007-.004.002h-.002l-.002-.001-.014-.006-9.916-3.915a.75.75 0 0 1-.23-1.337A60.653 60.653 0 0 1 11.7 2.805Z"/>
                        <path d="M13.06 15.473a48.45 48.45 0 0 1 7.666-3.282c.134 1.414.22 2.843.255 4.284a.75.75 0 0 1-.46.712 47.87 47.87 0 0 0-8.105 4.342.75.75 0 0 1-.832 0 47.87 47.87 0 0 0-8.104-4.342.75.75 0 0 1-.461-.71c.035-1.442.121-2.87.255-4.286.921.304 1.83.634 2.726.99v1.27a1.5 1.5 0 0 0-.14 2.508c-.09.38-.222.753-.397 1.11.452.213.901.434 1.346.661a6.73 6.73 0 0 0 .551-1.608 1.5 1.5 0 0 0 .14-2.67v-.645a48.549 48.549 0 0 1 3.44 1.667 2.25 2.25 0 0 0 2.12 0Z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-span-12 sm:col-span-4">
        {{-- Card: Beca Transporte --}}
            <div  onclick="createInscription(2)" class="cursor-pointer relative overflow-hidden rounded-2xl p-6 flex flex-col justify-between min-h-52 bg-slate-50 border-l-4 border-pink-300 hover:shadow-lg">
                <div class="relative z-10">
                    <a class="mb-4 cursor-pointer" >
                        <img class="rounded-base h-48 w-96 object-cover" src="{{ asset('/img/transporte.png') }}" alt="" />
                    </a>
                    <span class="inline-block text-xs font-medium px-3 py-1 rounded-full bg-pink-100 text-pink-600 mb-2 mt-4">
                        Todos los niveles
                    </span>
                    <h5 class="text-xl font-semibold text-slate mb-1">Beca transporte</h5>
                    <p class="text-sm text-slate/75 mb-4">Subsidio para movilidad al establecimiento</p>
                    <p class="text-xs text-slate/60">Período de inscripción</p>
                    <p class="text-sm font-medium text-slate/90 mb-4">15/12/2026 — 15/03/2027</p>
                    {{-- <button onclick="createInscription({{ $scholarship->id }})"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-white bg-white/20 border border-white/30 rounded-lg px-4 py-2 hover:bg-white/30 transition cursor-pointer">
                        Inscribirme
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </button> --}}
                </div>
                {{-- Ícono decorativo: colectivo (Heroicons truck) --}}
                <div class="absolute -bottom-3 -right-3 -rotate-12 pointer-events-none">
                    <svg class="w-28 h-28 text-pink-300" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3.375 4.5C2.339 4.5 1.5 5.34 1.5 6.375V13.5h12V6.375c0-1.036-.84-1.875-1.875-1.875h-8.25ZM13.5 15h-12v2.625c0 1.035.84 1.875 1.875 1.875H3a3 3 0 1 0 6 0h3.75a3 3 0 1 0 6 0h.375a1.875 1.875 0 0 0 1.875-1.875v-1.5c0-1.036-.84-1.875-1.875-1.875H15a1.5 1.5 0 0 1-1.5-1.5V15Z"/>
                        <path d="M8.25 19.5a1.5 1.5 0 1 0-3 0 1.5 1.5 0 0 0 3 0ZM17.25 19.5a1.5 1.5 0 1 0-3 0 1.5 1.5 0 0 0 3 0ZM15 6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75h4.943a.75.75 0 0 0 .692-1.035l-1.233-2.859A1.5 1.5 0 0 0 18.017 7.5H15.75A.75.75 0 0 0 15 6.75Z"/>
                    </svg>
                </div>
            </div>
        </div>


        {{-- Card: Seguimiento Académico --}}
         <div class="col-span-12 sm:col-span-4">
        <div class="relative overflow-hidden cursor-pointer rounded-2xl p-6 flex flex-col justify-between min-h-52 bg-slate-50 border-l-4 border-gray-300 hover:shadow-lg">
            <div class="relative z-10">
                <a class="mb-4 " href="#">
                    <img class="rounded-base h-48 w-96 object-cover" src="{{ asset('/img/seguimiento.png') }}" alt="" />
                </a>
                <span class="inline-block text-xs font-medium px-3 py-1 rounded-full bg-slate-500/20 text-slate-600 mb-2 mt-4">
                    Becarios de estudio
                </span>
                <h5 class="text-xl font-semibold mb-1">Seguimiento académico</h5>
                <p class="text-sm text-slate-800/75 mb-4">Control de rendimiento y continuidad</p>
                <p class="text-xs text-slate-800/60">Período de inscripción</p>
                <p class="text-sm font-medium text-slate-800/90 mb-4">15/12/2026 — 15/03/2027</p>
                {{-- <button onclick="createInscription({{ $scholarship->id }})"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-white bg-white/20 border border-white/30 rounded-lg px-4 py-2 hover:bg-white/30 transition cursor-pointer">
                    Ver detalle
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/></svg>
                </button> --}}
            </div>
            {{-- Ícono decorativo: clipboard-check (Heroicons) --}}
            <div class="absolute -bottom-3 -right-3 -rotate-12 pointer-events-none">
                <svg class="w-28 h-28 text-gray-300" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0 1 18 9.375v9.375a3 3 0 0 0 3-3V6.108c0-1.505-1.125-2.811-2.664-2.94a48.972 48.972 0 0 0-.673-.05A3 3 0 0 0 15 1.5h-1.5a3 3 0 0 0-2.663 1.618c-.225.015-.45.032-.673.05C8.662 3.295 7.554 4.542 7.502 6ZM13.5 3A1.5 1.5 0 0 0 12 4.5h4.5A1.5 1.5 0 0 0 15 3h-1.5Z" clip-rule="evenodd"/>
                    <path fill-rule="evenodd" d="M3 9.375C3 8.339 3.84 7.5 4.875 7.5h9.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-9.75A1.875 1.875 0 0 1 3 20.625V9.375Zm9.586 4.594a.75.75 0 0 0-1.172-.938l-2.476 3.096-.908-.907a.75.75 0 0 0-1.06 1.06l1.5 1.5a.75.75 0 0 0 1.116-.062l3-3.75Z" clip-rule="evenodd"/>
                </svg>
            </div>
        </div>
         </div>

    </div>
</section>
