document.addEventListener('DOMContentLoaded', () => {

    console.log('hello world!');

    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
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

        formData.append('front_document', document.getElementById('front_document').files[0]);
        formData.append('back_document', document.getElementById('back_document').files[0]);

        return formData;
    }

    // Llena el form con los datos del perfil del estudiante
    function fillForm(data) {
        document.getElementById('profile_id').value = data.id ?? '';
        document.getElementById('phone').value = data.phone ?? '';
        document.getElementById('birthday').value = data.birthday ?? '';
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

    // Guardar perfil
    async function guardarPerfil(e) {

        e.preventDefault();

        const data = getFormData();
        // para put obtengo id del usuario
        const id = document.getElementById('profile_id').value;

        let url = '/perfil-estudiante';
        let method = 'POST';

        // si tngo id es update, sino store
        if (id) {
            url = `/student-profile/${id}`;
            method = 'PUT';
        }

        try {
            const response = await fetch(url, {
                method: method,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (!response.ok) {
                console.error(result.errors);
                return;
            }

            fillForm(data);
            alert('Guardado correctamente');
            console.log(' Guardado OK', result);
        } catch (error) {

            console.error('Error guardando perfil:', error);
        }
    }

    // 🔹 Obtener perfil (GET)
    async function getProfile() {
        try {
            const response = await fetch('/mi-perfil-estudiante');

            if (!response.ok) {
                throw new Error('Error HTTP: ' + response.status);
            }

            const data = await response.json();

           if (data) {
                fillForm(data);
            }

        } catch (error) {
            console.error('Error cargando perfil:', error);
        }
    }

})
