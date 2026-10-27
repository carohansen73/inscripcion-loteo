/* ---------------------------------------------------------------------------------------------
    ------------------------------ PASO 3 y 4, "extiendo" profile ------------------------------
    --------------------------------------------------------------------------------------------- */

import { createProfileForm } from './profile';

// Armo el config para pasarle a profile
createProfileForm({
    formId: 'parentProfileForm',
    getUrl: `/api/inscriptions/${INSCRIPTION_ID}/parent-profile`,
    saveUrl: `/api/inscriptions/${INSCRIPTION_ID}/parent-profile`,
    fields: [
        'name', 'lastname', 'dni', 'cuil',
        'birthday', 'phone', 'marital_state',
        'occupation', 'income',
        'street', 'number', 'floor', 'apartment', 'city', 'postcode',
    ],
    fileFields: ['front_document', 'back_document'],

    // Select de relación
    onFillExtra: (data) => {
        const rel = document.getElementById('relationship');
        if (rel && data.relationship) rel.value = data.relationship;
    },

    // Al enviar, agregar el campo relationship al FormData
    onDataExtra: (formData) => {
        const rel = document.getElementById('relationship');
        if (rel) formData.append('relationship', rel.value);
    },

})
