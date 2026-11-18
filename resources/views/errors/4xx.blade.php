{{-- Cualquier otro error 4xx sin pantalla propia (405, 422, etc.): el código sale de la excepción. --}}
<x-error-page :codigo="$exception->getStatusCode()" titulo="No pudimos completar la acción" mensaje="Revisá lo que hiciste y probá de nuevo."></x-error-page>
