import { getCsrfToken } from './utils';

// document.addEventListener('DOMContentLoaded', () => {

    console.log('Hello world!');


    window.createInscription = async function (scholarshipId) {
         try {
            const response = await fetch('/api/inscriptions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({
                    scholarship_id: scholarshipId
                    // scholarship_id: scholarshipId
                })
            });

            const result = await response.json();

            //  Respuesta erronea
            if (!response.ok) {
                console.log("Respuesta error: ", result);
                if(result.message) {
                    console.log("Error msj: ", result.message);
                }
                return;
            }

            console.log(result);
            // Respuesta exitosa
            window.location.href = `/inscripciones/${result.data.id}/paso-1`;

        } catch (error) {
            console.error('Error creando inscripción:', error);
        }
    }

// });


