
/* ---------------------------------------------------------------------------------------------
-------------------------------------------- PASO 2 --------------------------------------------
--------------------------------------------------------------------------------------------- */
import { getCsrfToken, goToStep, showErrors, openSuccessModal, showSuccessInBtn, showNetworkError } from './utils.js';


document.addEventListener('DOMContentLoaded', () => {

    const backBtn = document.getElementById('btnBack');
    if (backBtn) {
        backBtn.addEventListener('click', () => {
            goToStep(CURRENT_STEP - 1);
        });
    }

    const formStep2 = document.getElementById('academicForm');
    if (formStep2) {
        formStep2.addEventListener('submit', saveData);
        //  Cargar datos academicos y input files, al ingresar al paso 2
        getAcademicData();
        getRequiredFiles(2, 'inicial');
    }

    // GET: Obtener datos académicos desde API
    async function getAcademicData() {
        console.log ('entra a get academic data');
        try {
            const response = await fetch(`/api/inscriptions/${INSCRIPTION_ID}/academic`, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('Error HTTP: ' + response.status);
            }

            const result = await response.json();

            if (result && result.data) {

                console.log('resultado getAcademicData' + result);
                fillForm(result.data);
            }

        } catch (error) {
            console.error('Error cargando datos académicos:', error);
            showNetworkError('Error cargando datos académicos.');
        }
    }

    // Guardar datos academicos (Paso 2)
    async function saveData(e) {

        e.preventDefault();

        // Recopilo datos del formulario (paso 2)
        const data = getFormData();

        // Hacer insert/update (el service decide)
        try {
            const response = await fetch(`/api/inscriptions/${INSCRIPTION_ID}/academic`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body:data
            });

            const result = await response.json();

            //  Prosesar/mostrar respuesta erronea
            if (!response.ok) {
                console.log("Respuesta error: ", result);
                if(response.status === 422  &&  result.errors) {
                    showErrors(result.errors)
                } else {
                    console.log("Error inesperado: ", result.message);
                }
                return;
            }

            // Respuesta exitosa
            fillForm(result.data);
           //  openSuccessModal( id ? 'Datos académicos actualizados correctamente' : 'Perfil académico creado correctamente');
            console.log(' Guardado OK', result);
            goToStep(3);

        } catch (error) {
            console.error('Error de red al guardar datos academicos:', error);
            showNetworkError();
        }
    }


    // Llenar el form con los datos del perfil del estudiante
    function fillForm(data) {
       // document.getElementById('profile_id').value = data.id ?? '';

       function setVal(id, valor) {
            const el = document.getElementById(id);
            if (el) el.value = valor ?? '';
        }

        setVal('career', data.career);
        setVal('career_year', data.career_year);
        setVal('establishment', data.establishment);
        setVal('establishment_city', data.establishment_city);
        setVal('ticket_price', data.ticket_price);

        fillSelectValue('living_place', data.living_place);
        fillSelectValue('owns_car', data.owns_car);

        // Lo de los archivos se llama desde el inicio
    }

    function fillSelectValue(id, value) {
        const select = document.getElementById(id);
        if (!select || value === null || value === undefined) return;

        // Si llega true/false (boolean de JSON), convertir a "1"/"0"
        let strValue;
        if (value === true)       strValue = "1";
        else if (value === false) strValue = "0";
        else                      strValue = String(value);

        const option = [...select.options].find(o => o.value === strValue);
        if (option) select.value = strValue;
    }


    // Recopilar datos del formulario
    function getFormData() {
        const formData = new FormData();

        const campos = ['career', 'career_year', 'establishment', 'establishment_city',
                        'ticket_price', 'living_place', 'owns_car'];

        campos.forEach(campo => {
            formData.append(campo, document.getElementById(campo)?.value ?? '');
        });

        formData.append('period', 'inicial');

        /* Archivos: Los agrego al formData para enviarlos en el POST */
        archivosRequeridos.forEach(archivo => {
            let input = document.getElementById('file_' + archivo.file_type_id);
            // chequeo que el usuario haya cargado un archivo para cada input
            if (input && input.files[0]) {
                // Agrego el archivo como file_typeId
                formData.append('file_' + archivo.file_type_id, input.files[0]);
            }
        });

        return formData;
    }


/* ------------------------------------- ARCHIVOS REQUERIDOS ------------------------------------- */

    let archivosRequeridos = [];

    // GET REQUIRED FILES
    async function getRequiredFiles(step, period) {
        console.log('entra a getFiles');
        try {
            const response = await fetch(`/api/inscriptions/${INSCRIPTION_ID}/required-files?step=${step}&period=${period}`, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                alert('No se pudieron cargar los campos de archivos. Recargá la página.');
                //return;
                // ver si dejo os aco esto
                throw new Error('Error HTTP: ' + response.status);

            }

            archivosRequeridos = await response.json();

            showInputsRequiredFiles(archivosRequeridos);

        } catch (error) {
            console.error('Error cargando archivos requeridos:', error);
            showNetworkError('Error cargando archivos requeridos. Por favor comunicarse con soporte.');
        }
    }

    // Crea los inputs para los archivos requeridos en este paso
    function showInputsRequiredFiles(listaDeArchivos) {
        if (!listaDeArchivos || !Array.isArray(listaDeArchivos)) return;
        let contenedor = document.getElementById('contenedorDeArchivos');
        contenedor.innerHTML = '';

        listaDeArchivos.forEach(archivo => {
            // Acá se crea el bloque HTML de cada archivo
            // archivo.file_type_id  → id del tipo (ej: 1 = certificado alumno reg)
            // archivo.label         → texto p label (ej: "Certificado de alumno regular")
            // archivo.description   → si es necesaria, explicación extra
            // archivo.is_required   → true/false
            // archivo.uploaded_url  → si ya subió uno antes, la URL para verlo

            let bloque = document.createElement('div');
            bloque.style.marginBottom = '20px';

            // Label
            let label = document.createElement('label');
            label.textContent = archivo.label;
            if (archivo.is_required) {
                label.textContent += ' *';
            }
            label.style.display = 'block';
            label.style.fontWeight = 'bold';

            // Descripción (solo si tiene)
            let descripcion = document.createElement('p');
            descripcion.textContent = archivo.description ?? '';
            descripcion.style.fontSize = '0.85em';
            descripcion.style.color = '#666';

            // Input
            // id = "file_1", id="file_2".. según el file_type_id
            let input = document.createElement('input');
            input.type = 'file';
            input.id   = 'file_' + archivo.file_type_id;
            input.name = 'file_' + archivo.file_type_id;
            input.accept = '.pdf,.jpg,.jpeg,.png'; // ver si acepto solo pdf o img tmb
            input.classList = "cursor-pointer rounded-lg bg-neutral-secondary-medium border border border-gray-300 text-heading text-sm focus:border-primary-500 focus:ring-primary-500 block w-full placeholder:text-body"

            // TODO: Ver si los pongo como requeridos o le dejo avanzar y completarlos luego!
            // Si es requerido Y no tiene ninguno subido todavía le pong required
            /*  if (archivo.is_required && !archivo.uploaded_url) {
                    input.required = true;
                }
            */

            // Aviso si ya tiene un archivo subido
            let avisoYaSubido = document.createElement('p');
            if (archivo.uploaded_url) {
                avisoYaSubido.innerHTML =
                    'Ya tenés un archivo subido. ' +
                    '<a href="' + archivo.uploaded_url + '" target="_blank">Ver archivo</a>' +
                    ' — podés reemplazarlo subiendo uno nuevo.';
                avisoYaSubido.style.color = 'green';
                avisoYaSubido.style.fontSize = '0.85em';
            }

            // Para mostrar archivos subidos
            let preview = document.createElement('div');
            preview.id = 'preview_' + archivo.file_type_id;
            preview.style.marginTop = '8px';

            // Si ya tiene un archivo guardado, muestra preview de la URL existente
            if (archivo.uploaded_url) {
                mostrarPreview(preview, archivo.uploaded_url, null);
            }

            // Cuando el usuario elige un archivo nuevo, mostrar su preview
            // input.addEventListener('change', function () {
            //     if (this.files[0]) {
            //         mostrarPreview(preview, null, this.files[0]);
            //     }
            // });


            // Div para mostrar errores de este campo
            let errorDiv = document.createElement('p');
            errorDiv.id = 'error_file_' + archivo.file_type_id;
            errorDiv.style.color = 'red';
            errorDiv.style.fontSize = '0.85em';

            // Armo el bloque con todos los elementos
            bloque.appendChild(label);
            bloque.appendChild(descripcion);
            bloque.appendChild(input);
            bloque.appendChild(avisoYaSubido);
            bloque.appendChild(errorDiv);

            contenedor.appendChild(bloque);

        });
    }


    // Muestra la previsualización de un archivo (imagen o PDF)
// - contenedor: el div donde renderizar
// - url: si ya hay un archivo guardado en el servidor
// - archivo: objeto File si el usuario eligió uno nuevo
function mostrarPreview(contenedor, url, archivo) {
    contenedor.innerHTML = '';

    if (archivo) {
        // Archivo nuevo: leerlo con FileReader para obtener la URL temporal
        const reader = new FileReader();
        reader.onload = (e) => renderizarPreview(contenedor, e.target.result, archivo.type);
        reader.readAsDataURL(archivo);
    } else if (url) {
        // Archivo ya guardado: determinar tipo por extensión
        const esPdf = url.toLowerCase().endsWith('.pdf');
        renderizarPreview(contenedor, url, esPdf ? 'application/pdf' : 'image/jpeg');
    }
}

// Crea el elemento visual según el tipo de archivo
function renderizarPreview(contenedor, src, tipo) {
    if (tipo === 'application/pdf') {
        let iframe = document.createElement('iframe');
        iframe.src = src;
        iframe.style.width = '100%';
        iframe.style.height = '200px';
        iframe.style.borderRadius = '8px';
        iframe.style.border = '1px solid #d1d5db';

        let texto = document.createElement('p');
        texto.textContent = 'Vista previa del PDF';
        texto.style.fontSize = '0.75em';
        texto.style.color = '#6b7280';
        texto.style.marginTop = '4px';

        contenedor.appendChild(iframe);
        contenedor.appendChild(texto);
    } else {
        let img = document.createElement('img');
        img.src = src;
        img.style.maxHeight = '200px';
        img.style.borderRadius = '8px';
        img.style.border = '1px solid #d1d5db';
        img.style.objectFit = 'contain';

        contenedor.appendChild(img);
    }
}



    /* *** MODALES *** */

    // modificar function, q llame por un id
    // Cerrar modal exito
    window.closeSuccessModal = function() {
        const modal = document.getElementById('successModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };

})


