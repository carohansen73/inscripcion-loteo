<?php

namespace App\Enums;

/** Los pasos del formulario de inscripción, en el orden en que se completan. El valor es la dirección: /inscripcion/{valor}. */
enum PasoInscripcion: string
{
    case Datos = 'datos';
    case GrupoFamiliar = 'grupo-familiar';
    case Ingresos = 'ingresos';
    case Fiador = 'fiador';
    case Declaraciones = 'declaraciones';
    case Revisar = 'revisar';

    public function titulo(): string
    {
        return match ($this) {
            self::Datos => 'Tus datos',
            self::GrupoFamiliar => 'Grupo familiar',
            self::Ingresos => 'Ingresos',
            self::Fiador => 'Fiador',
            self::Declaraciones => 'Declaraciones',
            self::Revisar => 'Revisar y enviar',
        };
    }

    /** Nombre del ícono en resources/views/components/icons. */
    public function icono(): string
    {
        return match ($this) {
            self::Datos => 'usuario',
            self::GrupoFamiliar => 'usuarios',
            self::Ingresos => 'clipboard-check',
            self::Fiador => 'check-circle',
            self::Declaraciones => 'pencil-square',
            self::Revisar => 'document-plus',
        };
    }

    public function numero(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public function siguiente(): ?self
    {
        return self::cases()[$this->numero()] ?? null;
    }

    public function anterior(): ?self
    {
        return self::cases()[$this->numero() - 2] ?? null;
    }
}
