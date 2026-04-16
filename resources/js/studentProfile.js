document.addEventListener('DOMContentLoaded', () => {

    console.log('hello world!');

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    console.log(csrfToken);
    console.log(document.cookie);
    // Eventos
    document.getElementById('studentProfileForm').addEventListener('submit', guardarPerfil);
    // 🔹 Init
    getProfile();

    // Obtiene datos del form
    function getFormData() {
        const formData = new FormData();
              formData.append('birthday', document.getElementById('birthday').value);
        formData.append('phone', document.getElementById('phone').value);
        formData.append('marital_state', document.getElementById('marital_state').value);
        formData.append('occupation', document.getElementById('occupation').value);
        formData.append('income', document.getElementById('income').value);
        formData.append('street', document.getElementById('street').value);
        formData.append('number', document.getElementById('number').value);
        formData.append('floor', document.getElementById('floor').value);
        formData.append('apartment', document.getElementById('apartment').value);
        formData.append('city', document.getElementById('city').value);
        formData.append('postcode', document.getElementById('postcode').value);
        formData.append('cuil', document.getElementById('cuil').value);

       const frontFile = document.getElementById('front_document').files[0];
        if (frontFile) {
            formData.append('front_document', frontFile);
        }

        const backFile = document.getElementById('back_document').files[0];
        if (backFile) {
            formData.append('back_document', backFile);
        }

        return formData;
    }

    // Llena el form con los datos del perfil del estudiante
    function fillForm(data) {
        document.getElementById('profile_id').value = data.id ?? '';
        document.getElementById('phone').value = data.phone ?? '';
        document.getElementById('birthday').value = data.birthday
            ? data.birthday.split('T')[0]
            : '';
        document.getElementById('marital_state').value = data.marital_state ?? '';
        document.getElementById('occupation').value = data.occupation ?? '';
        document.getElementById('income').value = data.income ?? '';
        document.getElementById('street').value = data.street ?? '';
        document.getElementById('number').value = data.number ?? '';
        document.getElementById('floor').value = data.floor ?? '';
        document.getElementById('apartment').value = data.apartment ?? '';
        document.getElementById('city').value = data.city ?? '';
        document.getElementById('postcode').value = data.postcode ?? '';

        document.getElementById('cuil').value = data.cuil ?? '';
        if (data.front_document_url) {
            document.getElementById('front_preview').src = data.front_document_url;
        }
        if (data.back_document_url) {
            document.getElementById('back_preview').src = data.back_document_url;
        }
    }

    // 🔹 Obtener perfil (GET)
    async function getProfile() {
        console.log ('entra a get profile');
        try {
            const response = await fetch('/mi-perfil-estudiante');

            if (!response.ok) {
                throw new Error('Error HTTP: ' + response.status);
            }

            const result = await response.json();

           if (result) {
            console.log(result);
                fillForm(result);
            }

        } catch (error) {
            console.error('Error cargando perfil:', error);
        }
    }

    // Guardar perfil
    async function guardarPerfil(e) {

        e.preventDefault();

        const data = getFormData();
        // para put obtengo id del usuario
        const id = document.getElementById('profile_id').value;

        let url = '/perfil-estudiante';
        let method = 'POST';

        // si tngo id es update, sino store
        // if (id) {
        //     url = `/student-profile/${id}`;
        //     method = 'POST';
        //     data.append('_method', 'PUT');
        //     //Hago post y cambio a put xq sino no lo acepta laravel
        // }

        try {
            const response = await fetch(url, {
                method: method,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body:data
            });

            const result = await response.json();

            if (!response.ok) {

                console.log("Respuesta error: ", result);

                if(response.status === 422  &&  result.errors) {
                    showErrors(result.errors)
                } else {
                    // alert(result.message || 'Error inesperado');
                    console.log("Error inesperado: ", result.message);
                }

                return;
            }

            fillForm(result.data);
            openSuccessModal( id ? 'Perfil actualizado correctamente' : 'Perfil creado correctamente');
            console.log(' Guardado OK', result);
        } catch (error) {

            console.error('Error guardando perfil:', error);
        }
    }

    // Muestra errores en carga de datos al form
    function showErrors(errors) {

        if (!errors) return;

        // limpia errores previos
        document.querySelectorAll('[id^="error-"]').forEach(el => el.textContent = '');

        // recorre errores
        Object.keys(errors).forEach(field => {
            const errorElement = document.getElementById(`error-${field}`);

            if (errorElement) {
                errorElement.textContent = errors[field][0]; // primer error
            }
        });
    }

    // modal exito
    function openSuccessModal(message = 'operación realizada correctamente') {
        const modal = document.getElementById('successModal');
         const text = document.getElementById('successMessage');

        text.textContent = message;
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        setTimeout(() => {
            closeSuccessModal();
        }, 5000);
    }

    window.closeSuccessModal = function() {
        const modal = document.getElementById('successModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };



    /* MODAL PARA AGRANDAR LA IMG DEL DNI */
    window.setImage = function (container) {
        const img = container.querySelector("img");
        const modalImg = document.getElementById("modalImg");

        modalImg.src = img.src;
    };

    document.getElementById('dniImageModal').addEventListener('hidden.tw.modal', () => {
        document.activeElement.blur();
    });
    /* --END --MODAL PARA AGRANDAR LA IMG DEL DNI */

})


