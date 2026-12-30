{{--
    Campos de una persona (solicitante, integrante o fiador). Los nombres coinciden con las columnas de `personas`.
    `prefijo` y `sufijo` evitan nombres repetidos (ej. "fiador_dni" o "integrantes[0][dni]"). Con `domicilio` pide además dónde vive.
    `persona`: si se pasa, los campos se precargan con sus datos.
    `bloqueados`: campos que se muestran pero no se editan (por ahora 'dni' y/o 'email', que vienen del registro).
    Los bloqueados llevan data-no-enviar: no viajan con el formulario.
--}}
@props([
    'prefijo' => '',
    'sufijo' => '',
    'domicilio' => true,
    'persona' => null,
    'bloqueados' => [],
])

@php
    $listaBloqueados = is_array($bloqueados) ? $bloqueados : [];

    $nombre = fn (string $campo): string => $prefijo.$campo.$sufijo;

    $bloqueado = fn (string $campo): bool => in_array($campo, $listaBloqueados, true);

    $claveOld = fn (string $campo): string => trim(
        str_replace(['][', '[', ']'], ['.', '.', ''], $nombre($campo)),
        '.'
    );

    $valor = fn (string $campo) => old($claveOld($campo), $persona?->{$campo});

    // Hubo cargas con el estado civil escrito a mano ("Casada"): se reconoce la opción que corresponde.
    $estadoCivil = mb_strtolower((string) $valor('estado_civil'));
    $estadoCivil = ['soltera' => 'soltero', 'casada' => 'casado', 'viuda' => 'viudo'][$estadoCivil] ?? $estadoCivil;

    // Tope de números de DNI (8) y CUIL (11). No es un maxlength porque cortaría un CUIL pegado con guiones.
    $soloNumeros = fn (int $maximo): string => "const v = this.value.replace(/\\D/g, '').slice(0, {$maximo}); if (v !== this.value) this.value = v";

    $avisoBloqueado = 'Este campo no se puede modificar desde este formulario.';

    $fechaRaw = $persona?->fecha_nacimiento;
    $fecha = $fechaRaw instanceof \Carbon\CarbonInterface
        ? $fechaRaw->format('Y-m-d')
        : (is_string($fechaRaw) ? substr($fechaRaw, 0, 10) : null);
@endphp


<fieldset class="grid gap-4 sm:grid-cols-2">
    <legend class="mb-4 font-display text-lg font-bold text-secondary sm:col-span-2">Datos personales</legend>

    @if ($bloqueado('dni'))
        <x-ui.field :name="$nombre('dni')" label="DNI" required :hint="$avisoBloqueado">
            <div class="relative">
                <x-ui.input :id="$nombre('dni')" :name="$nombre('dni')" :value="$valor('dni')" bloqueado readonly data-no-enviar
                    :aria-describedby="$nombre('dni').'-hint'" class="pr-10" />
                <x-icons.candado class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            </div>
        </x-ui.field>
    @else
        <x-ui.field :name="$nombre('dni')" label="DNI" required hint="Hasta 8 números, sin puntos.">
            <x-ui.input :id="$nombre('dni')" :name="$nombre('dni')" :value="$valor('dni')" inputmode="numeric" :oninput="$soloNumeros(8)" />
        </x-ui.field>
    @endif

    <x-ui.field :name="$nombre('cuil')" label="CUIL" required hint="11 números, sin guiones. Tiene que coincidir con el DNI.">
        <x-ui.input :id="$nombre('cuil')" :name="$nombre('cuil')" :value="$valor('cuil')" inputmode="numeric" :oninput="$soloNumeros(11)" placeholder="20123456786" />
    </x-ui.field>

    <x-ui.field :name="$nombre('nombre')" label="Nombre" required>
        <x-ui.input :id="$nombre('nombre')" :name="$nombre('nombre')" :value="$valor('nombre')" maxlength="100" autocomplete="given-name" />
    </x-ui.field>

    <x-ui.field :name="$nombre('apellido')" label="Apellido" required>
        <x-ui.input :id="$nombre('apellido')" :name="$nombre('apellido')" :value="$valor('apellido')" maxlength="100" autocomplete="family-name" />
    </x-ui.field>

    <x-ui.field :name="$nombre('fecha_nacimiento')" label="Fecha de nacimiento" required>
       <x-ui.input :id="$nombre('fecha_nacimiento')" :name="$nombre('fecha_nacimiento')" :value="old($claveOld('fecha_nacimiento'), $fecha)" type="date" />
    </x-ui.field>

    <x-ui.field :name="$nombre('nacionalidad')" label="Nacionalidad" required>
        <x-ui.input :id="$nombre('nacionalidad')" :name="$nombre('nacionalidad')" :value="$valor('nacionalidad')" maxlength="100" />
    </x-ui.field>

    <x-ui.field :name="$nombre('estado_civil')" label="Estado civil" required>
        <x-ui.select :id="$nombre('estado_civil')" :name="$nombre('estado_civil')">
            <option value="">Seleccioná una opción</option>
            @foreach (\App\Enums\EstadoCivil::cases() as $estado)
                <option value="{{ $estado->value }}" @selected($estadoCivil === $estado->value)>{{ $estado->etiqueta() }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.field>

    <x-ui.field :name="$nombre('telefono')" label="Teléfono" required hint="Con código de área y sin 0 ni 15.">
        <x-ui.input :id="$nombre('telefono')" :name="$nombre('telefono')" :value="$valor('telefono')" type="tel" maxlength="20" autocomplete="tel" />
    </x-ui.field>

    @if ($bloqueado('email'))
        <x-ui.field :name="$nombre('email')" label="Email" class="sm:col-span-2" :hint="$avisoBloqueado">
            <div class="relative">
                <x-ui.input :id="$nombre('email')" :name="$nombre('email')" :value="$valor('email')" type="email" bloqueado readonly data-no-enviar
                    :aria-describedby="$nombre('email').'-hint'" class="pr-10" />
                <x-icons.candado class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            </div>
        </x-ui.field>
    @else
        <x-ui.field :name="$nombre('email')" label="Email" class="sm:col-span-2">
            <x-ui.input :id="$nombre('email')" :name="$nombre('email')" :value="$valor('email')" type="email" maxlength="255" />
        </x-ui.field>
    @endif
</fieldset>

@if ($domicilio)
    <fieldset class="grid gap-4 border-t border-slate-200 pt-6 sm:grid-cols-6">
        <legend class="float-left mb-0 font-display text-lg font-bold text-secondary sm:col-span-6">Domicilio</legend>

        <x-ui.field :name="$nombre('calle')" label="Calle" required class="sm:col-span-4">
            <x-ui.input :id="$nombre('calle')" :name="$nombre('calle')" :value="$valor('calle')" maxlength="150" />
        </x-ui.field>

        <x-ui.field :name="$nombre('numero')" label="Número" required class="sm:col-span-2">
            <x-ui.input :id="$nombre('numero')" :name="$nombre('numero')" :value="$valor('numero')" maxlength="20" placeholder="S/N si no tiene" />
        </x-ui.field>

        <x-ui.field :name="$nombre('piso')" label="Piso" class="sm:col-span-1">
            <x-ui.input :id="$nombre('piso')" :name="$nombre('piso')" :value="$valor('piso')" maxlength="10" />
        </x-ui.field>

        <x-ui.field :name="$nombre('departamento')" label="Depto." class="sm:col-span-1">
            <x-ui.input :id="$nombre('departamento')" :name="$nombre('departamento')" :value="$valor('departamento')" maxlength="10" />
        </x-ui.field>

        <x-ui.field :name="$nombre('localidad')" label="Localidad" required class="sm:col-span-4">
            <x-ui.input :id="$nombre('localidad')" :name="$nombre('localidad')" :value="$valor('localidad')" maxlength="100" />
        </x-ui.field>
    </fieldset>
@endif
