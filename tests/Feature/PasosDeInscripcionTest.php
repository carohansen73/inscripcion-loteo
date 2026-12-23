<?php

namespace Tests\Feature;

use App\Enums\PasoInscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasosDeInscripcionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_paso_se_muestra(): void
    {
        $usuario = User::factory()->create();

        foreach (PasoInscripcion::cases() as $paso) {
            $this->actingAs($usuario)->get(route('inscripcion.paso', $paso))
                ->assertOk()
                ->assertSee($paso->titulo());
        }
    }

    public function test_sin_sesion_va_al_ingreso(): void
    {
        $this->get(route('inscripcion.paso', PasoInscripcion::Datos))->assertRedirect(route('login'));
    }
}
