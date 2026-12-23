{{-- Cualquier otro error 5xx sin pantalla propia: el código sale de la excepción. --}}
<x-error-page :codigo="$exception->getStatusCode()" titulo="Algo salió mal" mensaje="Tuvimos un problema de nuestro lado. Ya quedó registrado; probá de nuevo en unos minutos."></x-error-page>
