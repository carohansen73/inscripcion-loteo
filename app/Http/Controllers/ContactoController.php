<?php

namespace App\Http\Controllers;

use App\Mail\ContactInquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactoController extends Controller
{
    public function enviar(Request $request)
    {
        $validated = $request->validate([
            'nombre'   => 'required|string|max:100',
            'apellido' => 'required|string|max:100',
            'email'    => 'required|email|max:200',
            'telefono' => 'nullable|string|max:30',
            'mensaje'  => 'required|string|max:2000',
        ], [
            'nombre.required'   => 'El nombre es obligatorio.',
            'apellido.required' => 'El apellido es obligatorio.',
            'email.required'    => 'El email es obligatorio.',
            'email.email'       => 'El email no tiene un formato válido.',
            'mensaje.required'  => 'Por favor escribí tu consulta.',
        ]);

        Mail::to('becas@tresarroyos.gov.ar')->send(new ContactInquiry(
            nombre:   $validated['nombre'],
            apellido: $validated['apellido'],
            email:    $validated['email'],
            telefono: $validated['telefono'] ?? '',
            mensaje:  $validated['mensaje'],
        ));

        return back()->with('contacto_ok', true);
    }
}
