<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class ContactoController extends Controller
{
    public function enviar(ContactRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        Mail::to('carolina.hansen@tresarroyos.gov.ar')->send(new ContactInquiry(
            nombre: $datos['nombre'],
            email: $datos['email'],
            telefono: $datos['telefono'],
            mensaje: $datos['mensaje'],
        ));

        return redirect(url()->previous().'#contacto')->with('contacto_ok', true);
    }
}
