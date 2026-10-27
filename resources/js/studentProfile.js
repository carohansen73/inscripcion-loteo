/* ---------------------------------------------------------------------------------------------
    ---------------------------------- PASO 1, "extiendo" profile --------------------------------
    --------------------------------------------------------------------------------------------- */

import { createProfileForm } from './profile';

// Armo el config para pasarle a profile
createProfileForm({
    formId: 'studentProfileForm',
    getUrl: `/api/inscriptions/${INSCRIPTION_ID}/student-profile/me`,
    saveUrl: `/api/inscriptions/${INSCRIPTION_ID}/student-profile`,
    fields: [
        'name', 'lastname', 'cuil',
        'birthday', 'phone', 'marital_state',
        'occupation', 'income',
        'street', 'number', 'floor', 'apartment', 'city', 'postcode',
    ],
    fileFields: ['front_document', 'back_document']
})
