<?php

namespace App\Services;

use App\Models\DocumentType;
use App\Models\Inscripcion;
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
 *  - Formatos permitidos y tope de los PDF de cada documento: tabla `document_types`.
 *  - Qué formatos se entienden: FORMATOS.
 */
class ArchivoSeguroService
{
    /** extensión permitida en `document_types.allowed_formats` => tipo real (MIME) */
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
     * @return array{disk: string, path: string, mime: string, size_kb: int}
     *
     * @throws ValidationException con el error en el campo `archivo`
     */
    public function guardar(UploadedFile $archivo, DocumentType $tipo, ?int $ladoMaxFoto = null, string $subcarpeta = ''): array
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
     * @return array{disk: string, path: string, mime: string, size_kb: int}
     */
    private function guardarPdf(UploadedFile $archivo, DocumentType $tipo, string $subcarpeta): array
    {
        $tamanioKb = (int) ceil($archivo->getSize() / 1024);

        if ($tamanioKb > $tipo->max_kb) {
            $this->rechazar('El PDF pesa demasiado: el máximo es '.$this->enMegas($tipo->max_kb).'.');
        }

        $disco = $this->disco();
        $carpeta = $this->carpeta($subcarpeta);
        $ruta = $carpeta.'/'.Str::uuid().'.pdf';

        Storage::disk($disco)->putFileAs($carpeta, $archivo, basename($ruta));

        return ['disk' => $disco, 'path' => $ruta, 'mime' => 'application/pdf', 'size_kb' => $tamanioKb];
    }

    /**
     * @return array{disk: string, path: string, mime: string, size_kb: int}
     */
    private function guardarFoto(string $rutaTemporal, DocumentType $tipo, ?int $ladoMaxFoto, string $subcarpeta): array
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

        Storage::disk($disco)->put($ruta, $contenido);

        return ['disk' => $disco, 'path' => $ruta, 'mime' => 'image/jpeg', 'size_kb' => (int) ceil(strlen($contenido) / 1024)];
    }

    /**
     * Los tipos reales (MIME) que acepta este documento, según `allowed_formats` ("pdf,jpg,png").
     *
     * @return list<string>
     */
    private function mimesPermitidos(DocumentType $tipo): array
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
    private function extensionesPermitidas(DocumentType $tipo): array
    {
        return array_values(array_filter(array_map('trim', explode(',', strtolower($tipo->allowed_formats)))));
    }

    private function formatosPermitidos(DocumentType $tipo): string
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
