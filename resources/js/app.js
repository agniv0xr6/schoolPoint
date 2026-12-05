import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-500.css';
import '@fontsource/inter/latin-600.css';
import '@fontsource/inter/latin-700.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Camera-friendly photo fields: show a local preview before saving.
document.addEventListener('change', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.matches('[data-photo-preview]')) return;
    const preview = document.querySelector(input.dataset.photoPreview);
    if (!preview) return;
    const file = input.files?.[0];
    if (file) {
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
    }
});

// Photo picker buttons: one opens the gallery/file picker, one opens the
// camera on phones. Setting capture just before the click is the only way to
// offer both from a single file input.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-photo-pick]');
    if (!button) return;

    const input = document.querySelector(button.dataset.photoPick);
    if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;

    if (button.dataset.capture === 'camera') {
        input.setAttribute('capture', 'environment');
    } else {
        input.removeAttribute('capture');
    }

    input.click();
});
