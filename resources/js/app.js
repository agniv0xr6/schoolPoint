import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-500.css';
import '@fontsource/inter/latin-600.css';
import '@fontsource/inter/latin-700.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Camera-friendly photo fields: resize large phone photos before upload and
// show a local preview. Keeping the upload small avoids PHP's default 2 MB
// upload limit without asking people to edit their photos first.
const MAX_PHOTO_EDGE = 1600;
const KEEP_PHOTO_BYTES = 1.5 * 1024 * 1024;
const MAX_UPLOAD_BYTES = 1.9 * 1024 * 1024;

function photoError(input, message) {
    const form = input.closest('form');
    let error = form?.querySelector('[data-photo-error]');

    if (!error && form) {
        error = document.createElement('div');
        error.className = 'invalid-feedback';
        error.dataset.photoError = '';
        input.after(error);
    }

    if (!error) return;

    error.textContent = message;
    error.className = message === '' ? 'invalid-feedback' : 'invalid-feedback d-block';
}

async function resizePhoto(file) {
    if (!file.type.startsWith('image/') || file.type === 'image/svg+xml') return file;

    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
    } catch {
        return file;
    }

    const scale = Math.min(1, MAX_PHOTO_EDGE / Math.max(bitmap.width, bitmap.height));

    if (scale === 1 && file.size <= KEEP_PHOTO_BYTES) {
        bitmap.close?.();
        return file;
    }

    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.86));

    if (!blob) return file;

    const name = (file.name || 'photo').replace(/\.[^.]+$/, '') + '.jpg';

    return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
}

document.addEventListener('change', async (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.matches('[data-photo-preview]')) return;

    const preview = document.querySelector(input.dataset.photoPreview);
    if (!preview) return;

    const file = input.files?.[0];
    if (!file) return;

    const submit = input.closest('form')?.querySelector('button[type="submit"]');
    if (submit) submit.disabled = true;

    try {
        const prepared = await resizePhoto(file);

        if (prepared !== file) {
            const transfer = new DataTransfer();
            transfer.items.add(prepared);
            input.files = transfer.files;
        }

        if (prepared.size > MAX_UPLOAD_BYTES) {
            input.value = '';
            preview.hidden = true;
            photoError(input, 'This photo is still too large after resizing. Choose a JPG or PNG photo.');
            return;
        }

        photoError(input, '');
        preview.src = URL.createObjectURL(prepared);
        preview.hidden = false;
    } finally {
        if (submit) submit.disabled = false;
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
