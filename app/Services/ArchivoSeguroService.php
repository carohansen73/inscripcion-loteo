<?php

namespace App\Services;

use App\Models\Inscripcion;
use App\Models\TipoDocumento;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Guarda un archivo subido por el ciudadano de forma segura. No sabe nada de inscripciones: recibe el
 * archivo y el tipo de documento, y devuelve dónde quedó.
 *
 *  - El formato se decide por el CONTENIDO real del archivo, no por la extensión ni por lo que
 *    diga el navegador (un .exe renombrado a .pdf no pasa).
 *  - Se guarda en un disco privado, con nombre al azar (sin datos personales en el nombre), dentro de una carpeta por
 *    convocatoria y solicitante: `documentos/{id de la convocatoria}/{id de la persona}/` (ver `carpetaDe`). Es el ID interno, no el DNI,
 *    porque el DNI se puede corregir y el ID no cambia nunca.
 *  - Las fotos se achican y se vuelven a codificar como JPEG: así no ocupan de más y se pierden
 *    los datos EXIF (ubicación, cámara). Los PDF se guardan tal cual.
 *
 * Dónde tocar:
 *  - Tamaños, calidad, disco y carpeta base: config/loteo.php (clave `documentos`). Cómo se arman las subcarpetas: `carpetaDe`.
 *  - Formatos permitidos y tope de los PDF de cada documento: tabla `tipos_documento`.
 *  - Qué formatos se entienden: FORMATOS.
 */
class ArchivoSeguroService
{
    /** extensión permitida en `tipos_documento.formatos` => tipo real (MIME) */
    private const FORMATOS = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    /**
     * Valida y guarda el archivo.
     *
     * @param  int|null  $ladoMaxFoto  lado mayor (px) al que se achican las fotos de este archivo; si no se pasa,
     *                                 el de `config/loteo.php` (`documentos.foto_lado_max`)
     * @param  string  $subcarpeta  dónde va dentro de la carpeta base (ver `carpetaDe`); vacío = directo en la base
     * @return array{disco: string, ruta: string, mime: string, tamano_kb: int}
     *
     * @throws ValidationException con el error en el campo `archivo`
     */
    public function guardar(UploadedFile $archivo, TipoDocumento $tipo, ?int $ladoMaxFoto = null, string $subcarpeta = ''): array
    {
        $ruta = $archivo->getRealPath();

        if (! $archivo->isValid() || $ruta === false) {
            $this->rechazar('No pudimos recibir el archivo. Probá de nuevo.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);

        if (! in_array($mime, $this->mimesPermitidos($tipo), true)) {
            $this->rechazar('Ese formato no sirve para este documento. Subí un archivo '.$this->formatosPermitidos($tipo).'.');
        }

        return $mime === 'application/pdf'
            ? $this->guardarPdf($archivo, $tipo, $subcarpeta)
            : $this->guardarFoto($ruta, $tipo, $ladoMaxFoto, $subcarpeta);
    }

    /**
     * @return array{disco: string, ruta: string, mime: string, tamano_kb: int}
     */
    private function guardarPdf(UploadedFile $archivo, TipoDocumento $tipo, string $subcarpeta): array
    {
        $tamanioKb = (int) ceil($archivo->getSize() / 1024);

        if ($tamanioKb > $tipo->max_kb) {
            $this->rechazar('El PDF pesa demasiado: el máximo es '.$this->enMegas($tipo->max_kb).'.');
        }

        $disco = $this->disco();
        $carpeta = $this->carpeta($subcarpeta);
        $ruta = $carpeta.'/'.Str::uuid().'.pdf';

        $this->rechazarPdfConContenidoActivo((string) $archivo->getRealPath());

        if (! Storage::disk($disco)->putFileAs($carpeta, $archivo, basename($ruta))) {
            $this->rechazar('No pudimos guardar el archivo. Probá de nuevo.');
        }

        return ['disco' => $disco, 'ruta' => $ruta, 'mime' => 'application/pdf', 'tamano_kb' => $tamanioKb];
    }

    /**
     * Un comprobante escaneado no necesita programas ni archivos adentro: si los trae, se rechaza.
     * Es un control básico (no ve lo que esté comprimido dentro del PDF) y no reemplaza a un antivirus.
     */
    private function rechazarPdfConContenidoActivo(string $ruta): void
    {
        if (preg_match('~/(JavaScript|Launch|EmbeddedFile)\b~', (string) file_get_contents($ruta))) {
            $this->rechazar('Ese PDF tiene contenido que no está permitido. Volvé a escanearlo o imprimilo como PDF.');
        }
    }

    /**
     * @return array{disco: string, ruta: string, mime: string, tamano_kb: int}
     */
    private function guardarFoto(string $rutaTemporal, TipoDocumento $tipo, ?int $ladoMaxFoto, string $subcarpeta): array
    {
        $tamanioKb = (int) ceil(filesize($rutaTemporal) / 1024);
        $maximoKb = (int) config('loteo.documentos.foto_max_kb');

        if ($tamanioKb > $maximoKb) {
            $this->rechazar('La foto pesa demasiado: el máximo es '.$this->enMegas($maximoKb).'.');
        }

        $medidas = @getimagesize($rutaTemporal);

        if ($medidas === false || (int) config('loteo.documentos.foto_max_pixeles') < $medidas[0] * $medidas[1]) {
            $this->rechazar('No pudimos leer la imagen o es demasiado grande. Probá con otra foto.');
        }

        try {
            $lado = $ladoMaxFoto ?? (int) config('loteo.documentos.foto_lado_max');

            // `read` ya endereza la foto según su EXIF; al volver a codificar el EXIF se pierde.
            $contenido = (new ImageManager(new Driver))
                ->read($rutaTemporal)
                ->scaleDown(width: $lado, height: $lado)
                ->toJpeg(quality: (int) config('loteo.documentos.foto_calidad'))
                ->toString();
        } catch (Throwable) {
            $this->rechazar('No pudimos leer la imagen. Probá con otra foto.');
        }

        $disco = $this->disco();
        $ruta = $this->carpeta($subcarpeta).'/'.Str::uuid().'.jpg';

        if (! Storage::disk($disco)->put($ruta, $contenido)) {
            $this->rechazar('No pudimos guardar el archivo. Probá de nuevo.');
        }

        return ['disco' => $disco, 'ruta' => $ruta, 'mime' => 'image/jpeg', 'tamano_kb' => (int) ceil(strlen($contenido) / 1024)];
    }

    /**
     * Los tipos reales (MIME) que acepta este documento, según `formatos` ("pdf,jpg,png").
     *
     * @return list<string>
     */
    private function mimesPermitidos(TipoDocumento $tipo): array
    {
        $mimes = [];

        foreach ($this->extensionesPermitidas($tipo) as $extension) {
            if (isset(self::FORMATOS[$extension])) {
                $mimes[] = self::FORMATOS[$extension];
            }
        }

        return array_values(array_unique($mimes));
    }

    /**
     * @return list<string>
     */
    private function extensionesPermitidas(TipoDocumento $tipo): array
    {
        return array_values(array_filter(array_map('trim', explode(',', strtolower($tipo->formatos)))));
    }

    private function formatosPermitidos(TipoDocumento $tipo): string
    {
        $nombres = array_map(
            fn (string $extension) => $extension === 'jpeg' ? 'JPG' : strtoupper($extension),
            $this->extensionesPermitidas($tipo),
        );

        return implode(', ', array_unique($nombres));
    }

    private function enMegas(int $kb): string
    {
        return round($kb / 1024, 1).' MB';
    }

    private function disco(): string
    {
        return (string) config('loteo.documentos.disco');
    }

    /**
     * La subcarpeta de los archivos de una inscripción: `{id de la convocatoria}/{id del solicitante}`.
     * Lo llaman quienes guardan archivos (documentos y cuenta de cobro) para pasarla a `guardar`.
     */
    public static function carpetaDe(Inscripcion $inscripcion): string
    {
        return $inscripcion->convocatoria_id.'/'.$inscripcion->solicitante_id;
    }

    private function carpeta(string $subcarpeta): string
    {
        return trim(config('loteo.documentos.carpeta').'/'.$subcarpeta, '/');
    }

    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['archivo' => $mensaje]);
    }
}
