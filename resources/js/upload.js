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

    const estimateBox = form.querySelector('[data-estimate]');
    if (estimateBox) {
        const updateEstimate = () => showEstimate(form, estimateBox, input.files[0]);
        input.addEventListener('change', updateEstimate);
        dropzone.addEventListener('drop', updateEstimate);
        form.querySelectorAll('[data-model-input]').forEach((radio) => radio.addEventListener('change', updateEstimate));
    }

    form.addEventListener('submit', () => {
        submit.disabled = true;
        form.querySelector('[data-submit-label]').textContent = 'Uploading…';
        form.querySelector('[data-spinner]').classList.remove('hidden');
    });

    refresh();
}

/**
 * Rough price for the chosen file and model. Mirrors the server's own
 * estimate: a fixed prompt, plus the file, plus the AI's reply.
 */
async function showEstimate(form, box, file) {
    const title = box.querySelector('[data-estimate-title]');
    const note = box.querySelector('[data-estimate-note]');
    const tech = box.querySelector('[data-estimate-tech]');

    if (!file) {
        title.textContent = 'Pick a file to see what it will cost.';
        note.textContent = 'The price depends on the type of file and the number of pages.';
        tech.textContent = '';
        return;
    }

    const { models, tokens, effort, inr } = JSON.parse(box.dataset.estimate);
    const model = models[form.querySelector('[data-model-input]:checked')?.value];
    const [inPrice, outPrice] = model.prices;

    let fileTokens;
    let what;
    if (file.type === 'application/pdf') {
        const pages = await countPdfPages(file);
        fileTokens = tokens.pdf_page * pages;
        what = pages === 1 ? '1-page PDF' : `${pages}-page PDF`;
    } else if (file.type.startsWith('image/')) {
        fileTokens = tokens.image;
        what = 'photo';
    } else {
        fileTokens = tokens.docx;
        what = 'Word file';
    }

    const [outLow, outHigh] = tokens.output[effort] ?? tokens.output.low;
    const input = tokens.prompt + fileTokens;
    const cost = (out) => (input * inPrice + out * outPrice) / 1_000_000;
    const [low, high] = [cost(outLow), cost(outHigh)];
    const rupees = (usd) => `₹${(usd * inr).toFixed(usd * inr < 1 ? 2 : 1)}`;

    title.textContent = `This ${what} will cost about ${rupees(low)}–${rupees(high)} with ${model.name}.`;
    note.textContent = `That's $${low.toFixed(3)}–$${high.toFixed(3)}. Uploading the same file again later is free.`;
    tech.textContent =
        `How it's worked out: the AI reads in small pieces of text called tokens. ` +
        `This upload sends about ${input.toLocaleString()} tokens (${tokens.prompt.toLocaleString()} for our instructions + ` +
        `${fileTokens.toLocaleString()} for your file) at $${inPrice} per million, and writes back about ` +
        `${outLow.toLocaleString()}–${outHigh.toLocaleString()} tokens at $${outPrice} per million.`;
}

// Counts "/Type /Page" objects. Good enough for an estimate; the server
// checks the real page limit.
async function countPdfPages(file) {
    const bytes = new Uint8Array(await file.arrayBuffer());
    const text = new TextDecoder('latin1').decode(bytes);
    return Math.max(1, (text.match(/\/Type\s*\/Page(?!s)/g) || []).length);
}

function formatSize(bytes) {
    return bytes < 1024 * 1024 ? `${Math.round(bytes / 1024)} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
