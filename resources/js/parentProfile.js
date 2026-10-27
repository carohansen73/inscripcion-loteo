/* ---------------------------------------------------------------------------------------------
    ------------------------------ PASO 3 y 4, "extiendo" profile ------------------------------
    --------------------------------------------------------------------------------------------- */

import { createProfileForm } from './profile';

/**
 * PARENT_TYPE ('mother' | 'father') lo define el blade del paso.
 * El progenitor puede estar ausente: en ese caso se oculta el formulario personal
 * y se piden motivo y certificado.
 */

const isAbsentCheckbox = () => document.getElementById('is_absent');

// Muestra u oculta cada sección. Los campos ocultos dejan de ser "required" para no bloquear el submit
function toggleAbsent(isAbsent) {
    const profileSection = document.getElementById('profile_section');
    const absentSection  = document.getElementById('absent_section');

    profileSection?.classList.toggle('hidden', isAbsent);
    absentSection?.classList.toggle('hidden', !isAbsent);

    profileSection?.querySelectorAll('input, select').forEach(el => {
        if (el.dataset.wasRequired === undefined) el.dataset.wasRequired = el.required ? '1' : '';
        el.required = !isAbsent && el.dataset.wasRequired === '1';
    });
}

document.addEventListener('DOMContentLoaded', () => {
    isAbsentCheckbox()?.addEventListener('change', e => toggleAbsent(e.target.checked));
});

// Armo el config para pasarle a profile
createProfileForm({
    formId: 'parentProfileForm',
    getUrl: `/api/inscriptions/${INSCRIPTION_ID}/parent-profile?type=${PARENT_TYPE}`,
    saveUrl: `/api/inscriptions/${INSCRIPTION_ID}/parent-profile`,
    fields: [
        'name', 'lastname', 'dni', 'cuil',
        'birthday', 'phone', 'marital_state',
        'occupation', 'income',
        'street', 'number', 'floor', 'apartment', 'city', 'postcode',
    ],

    // Al cargar datos existentes: estado de ausencia
    onFillExtra: (data) => {
        const checkbox = isAbsentCheckbox();
        if (checkbox) checkbox.checked = !!data.is_absent;

        const reason = document.getElementById('absence_reason');
        if (reason) reason.value = data.absence_reason ?? '';

        toggleAbsent(!!data.is_absent);
    },

    // Al enviar: tipo de progenitor, ausencia, motivo y certificado
    onDataExtra: (formData) => {
        const absent = !!isAbsentCheckbox()?.checked;

        formData.append('parent_type', PARENT_TYPE);
        formData.append('is_absent', absent ? '1' : '0');

        if (absent) {
            formData.append('absence_reason', document.getElementById('absence_reason')?.value ?? '');

            const certificate = document.getElementById('absence_certificate')?.files[0];
            if (certificate) formData.append('absence_certificate', certificate);
        }
    },
});
