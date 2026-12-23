# Inscripción "Mi Lote – Mi Casa" – Tres Arroyos

Sistema web para inscribirse al sorteo de lotes municipales con fines sociales. Los vecinos se registran, cargan sus datos, su grupo familiar y la documentación requerida, y la oficina de Desarrollo Territorial revisa cada inscripción y arma el listado de aprobados para el sorteo.

El proyecto está en desarrollo.

## Funcionalidades

- Registro y acceso de los vecinos, con verificación de email.
- Inscripción por pasos, que se guardan de a uno: datos personales, grupo familiar, ingresos y fiador, declaraciones juradas y envío.
- Carga segura de documentos, con acceso privado solo para el personal autorizado.
- Panel de administración para revisar inscripciones, pedir correcciones, aceptar o rechazar, y cargar inscripciones presenciales.
- Exportación de listados.
- Avisos por mail al ciudadano en cada cambio de estado.

## Stack técnico

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Vistas | Blade, Tailwind CSS 4, Flowbite y JavaScript, compilados con Vite |
| Base de datos | MySQL |
| Autenticación y permisos | Laravel Breeze y Spatie Laravel Permission |
| Imágenes y exportaciones | Intervention Image y OpenSpout |
| Tests y formato | PHPUnit y Laravel Pint |

## Requisitos

- PHP 8.4, con las extensiones `pdo_mysql`, `mbstring`, `fileinfo`, `gd` y `zip`
- Composer
- Node.js 20.19 o superior, y npm
- MySQL

## Instalación

1. Instalar las dependencias:

   ```bash
   composer install
   npm install
   ```

2. Crear el archivo de entorno y la clave de la aplicación:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Crear dos bases de datos en MySQL: `inscripcion_loteo` y `inscripcion_loteo_test` (la segunda es para los tests).

4. Configurar la conexión en `.env`:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inscripcion_loteo
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Crear las tablas y los datos iniciales (roles, convocatoria y tipos de documento):

   ```bash
   php artisan migrate --seed
   ```

6. Levantar el sitio, cada comando en su terminal:

   ```bash
   php artisan serve
   npm run dev
   ```

   Queda disponible en `http://localhost:8000`.

Con `MAIL_MAILER=log` (el valor por defecto) los mails no se envían: quedan en `storage/logs/laravel.log`, incluido el enlace de verificación de email.

## Comandos útiles

```bash
php artisan loteo:crear-administrador correo@ejemplo.com                    # crear un administrador
php artisan loteo:crear-administrador correo@ejemplo.com --rol=superadmin   # crear un superadmin
php artisan test                                                            # correr los tests
vendor/bin/pint app                                                         # formatear el código
npm run build                                                               # compilar para producción
```

## Estructura

| Carpeta o archivo | Contenido |
|---|---|
| `config/loteo.php` | Reglas de la inscripción, textos y datos de contacto |
| `app/Models` | Modelos |
| `app/Enums` | Estados, roles, permisos y opciones |
| `app/Services` | Lógica reutilizable (registro, archivos, exportaciones) |
| `resources/views` | Vistas Blade y componentes |
| `resources/js` | JavaScript |

## Documentación

| Archivo | Contenido |
|---|---|
| `docs/PROYECTO.md` | Objetivo, arquitectura y épicas de desarrollo |
| `docs/Desarrollo urbanistico`  | Pliego de bases y condiciones (a confirmar)|
