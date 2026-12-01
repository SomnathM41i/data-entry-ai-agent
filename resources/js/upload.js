// Upload page: drag & drop, show the chosen file, enable the button
// only when a file is picked and consent is given.

export function initUploadForm(form) {
    const input = form.querySelector('[data-file-input]');
    const dropzone = form.querySelector('[data-dropzone]');
    const consent = form.querySelector('[data-consent]');
    const submit = form.querySelector('[data-submit]');

    const refresh = () => {
        const file = input.files[0];
        form.querySelector('[data-empty-state]').classList.toggle('hidden', !!file);
        const selected = form.querySelector('[data-selected-state]');
        selected.classList.toggle('hidden', !file);
        selected.classList.toggle('flex', !!file);

        if (file) {
            form.querySelector('[data-file-name]').textContent = file.name;
            form.querySelector('[data-file-size]').textContent = formatSize(file.size);
        }
        submit.disabled = !(file && consent.checked);
    };

    ['dragenter', 'dragover'].forEach((type) =>
        dropzone.addEventListener(type, (e) => {
            e.preventDefault();
            dropzone.classList.add('border-brand-500', 'bg-brand-50/40');
        }),
    );
    ['dragleave', 'drop'].forEach((type) =>
        dropzone.addEventListener(type, () => dropzone.classList.remove('border-brand-500', 'bg-brand-50/40')),
    );
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            refresh();
        }
    });

    input.addEventListener('change', refresh);
    consent.addEventListener('change', refresh);

    form.addEventListener('submit', () => {
        submit.disabled = true;
        form.querySelector('[data-submit-label]').textContent = 'Uploading…';
        form.querySelector('[data-spinner]').classList.remove('hidden');
    });

    refresh();
}

function formatSize(bytes) {
    return bytes < 1024 * 1024 ? `${Math.round(bytes / 1024)} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
