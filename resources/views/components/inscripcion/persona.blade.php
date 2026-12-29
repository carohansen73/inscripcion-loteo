{{--
    Campos de una persona (solicitante, integrante o fiador). Los nombres coinciden con las columnas de `personas`.
    `prefijo` y `sufijo` evitan nombres repetidos (ej. "fiador_dni" o "integrantes[0][dni]"). Con `domicilio` pide además dónde vive.
--}}
@props(['prefijo' => '', 'sufijo' => '', 'domicilio' => true, 'cuentaBloqueada' => false])

<fieldset class="grid gap-4 sm:grid-cols-2">
    <legend class="mb-4 font-display text-lg font-bold text-secondary sm:col-span-2">Datos personales</legend>

    <x-ui.field :name="$prefijo.'dni'.$sufijo" label="DNI" required hint="Solo números, sin puntos.">
        <x-ui.input :id="$prefijo.'dni'.$sufijo" :name="$prefijo.'dni'.$sufijo" inputmode="numeric" maxlength="10" :disabled="$cuentaBloqueada" :bloqueado="$cuentaBloqueada" />
    </x-ui.field>

    <x-ui.field :name="$prefijo.'cuil'.$sufijo" label="CUIL" required hint="Con o sin guiones. Tiene que coincidir con el DNI.">
        <x-ui.input :id="$prefijo.'cuil'.$sufijo" :name="$prefijo.'cuil'.$sufijo" inputmode="numeric" maxlength="13" placeholder="20-12345678-6" />
    </x-ui.field>

    <x-ui.field :name="$prefijo.'nombre'.$sufijo" label="Nombre" required>
        <x-ui.input :id="$prefijo.'nombre'.$sufijo" :name="$prefijo.'nombre'.$sufijo" maxlength="100" />
    </x-ui.field>

    <x-ui.field :name="$prefijo.'apellido'.$sufijo" label="Apellido" required>
        <x-ui.input :id="$prefijo.'apellido'.$sufijo" :name="$prefijo.'apellido'.$sufijo" maxlength="100" />
    </x-ui.field>

    <x-ui.field :name="$prefijo.'fecha_nacimiento'.$sufijo" label="Fecha de nacimiento" required>
        <x-ui.input :id="$prefijo.'fecha_nacimiento'.$sufijo" :name="$prefijo.'fecha_nacimiento'.$sufijo" type="date" />
    </x-ui.field>

    <x-ui.field :name="$prefijo.'nacionalidad'.$sufijo" label="Nacionalidad" required>
        <x-ui.input :id="$prefijo.'nacionalidad'.$sufijo" :name="$prefijo.'nacionalidad'.$sufijo" maxlength="100" />
    </x-ui.field>

    <x-ui.field :name="$prefijo.'estado_civil'.$sufijo" label="Estado civil" required>
        <x-ui.select :id="$prefijo.'estado_civil'.$sufijo" :name="$prefijo.'estado_civil'.$sufijo">
            <option value="">Seleccioná una opción</option>
            @foreach (\App\Enums\EstadoCivil::cases() as $estado)
                <option value="{{ $estado->value }}">{{ $estado->etiqueta() }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.field>

    <x-ui.field :name="$prefijo.'telefono'.$sufijo" label="Teléfono" required hint="Con código de área y sin 0 ni 15.">
        <x-ui.input :id="$prefijo.'telefono'.$sufijo" :name="$prefijo.'telefono'.$sufijo" type="tel" maxlength="20" />
    </x-ui.field>

    <x-ui.field :name="$prefijo.'email'.$sufijo" label="Email" class="sm:col-span-2">
        <x-ui.input :id="$prefijo.'email'.$sufijo" :name="$prefijo.'email'.$sufijo" type="email" maxlength="255" :disabled="$cuentaBloqueada" :bloqueado="$cuentaBloqueada" />
    </x-ui.field>
</fieldset>

@if ($domicilio)
    <fieldset class="grid gap-4 border-t border-slate-200 pt-6 sm:grid-cols-6">
        <legend class="float-left mb-0 font-display text-lg font-bold text-secondary sm:col-span-6">Domicilio</legend>

        <x-ui.field :name="$prefijo.'calle'.$sufijo" label="Calle" required class="sm:col-span-4">
            <x-ui.input :id="$prefijo.'calle'.$sufijo" :name="$prefijo.'calle'.$sufijo" maxlength="150" />
        </x-ui.field>

        <x-ui.field :name="$prefijo.'numero'.$sufijo" label="Número" required class="sm:col-span-2">
            <x-ui.input :id="$prefijo.'numero'.$sufijo" :name="$prefijo.'numero'.$sufijo" maxlength="20" placeholder="S/N si no tiene" />
        </x-ui.field>

        <x-ui.field :name="$prefijo.'piso'.$sufijo" label="Piso" class="sm:col-span-1">
            <x-ui.input :id="$prefijo.'piso'.$sufijo" :name="$prefijo.'piso'.$sufijo" maxlength="10" />
        </x-ui.field>

        <x-ui.field :name="$prefijo.'departamento'.$sufijo" label="Depto." class="sm:col-span-1">
            <x-ui.input :id="$prefijo.'departamento'.$sufijo" :name="$prefijo.'departamento'.$sufijo" maxlength="10" />
        </x-ui.field>

        <x-ui.field :name="$prefijo.'localidad'.$sufijo" label="Localidad" required class="sm:col-span-4">
            <x-ui.input :id="$prefijo.'localidad'.$sufijo" :name="$prefijo.'localidad'.$sufijo" maxlength="100" />
        </x-ui.field>
    </fieldset>
@endif
