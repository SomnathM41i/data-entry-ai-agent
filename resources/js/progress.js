// Processing screen: polls the job status and updates the step list.

// State of each step (uploaded, reading, matching, ready) for every job status.
const STEP_STATES = {
    uploaded: ['done', 'active', 'pending', 'pending'],
    processing: ['done', 'active', 'pending', 'pending'],
    matching: ['done', 'done', 'active', 'pending'],
    extracted: ['done', 'done', 'done', 'done'],
    confirmed: ['done', 'done', 'done', 'done'],
    duplicate: ['done', 'done', 'done', 'done'],
    split: ['done', 'done', 'done', 'done'],
    failed: ['done', 'failed', 'pending', 'pending'],
};
const POLL_MS = 2500;

export function initJobProgress(root) {
    let status = root.dataset.status;
    render(root, status);

    const poll = async () => {
        try {
            const res = await fetch(root.dataset.statusUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            const data = await res.json();
            status = data.status;
            render(root, status, data.error);
            if (data.review_url) {
                // Short pause so the user sees the last step tick
                setTimeout(() => window.location.assign(data.review_url), 800);
                return;
            }
            if (data.done) return;
        } catch {
            // Network hiccup: just try again on the next tick.
        }
        setTimeout(poll, POLL_MS);
    };

    if (!['extracted', 'failed', 'confirmed', 'duplicate'].includes(status)) {
        setTimeout(poll, POLL_MS);
    }
}

function render(root, status, error) {
    const states = STEP_STATES[status] ?? STEP_STATES.uploaded;
    root.querySelectorAll('[data-step]').forEach((el, i) => setState(el, states[i]));

    const failed = status === 'failed';
    root.querySelector('[data-error]').classList.toggle('hidden', !failed);

    if (failed) {
        root.querySelector('[data-heading]').textContent = 'Something went wrong';
        root.querySelector('[data-error-text]').textContent =
            error || 'The file may be blurry, password-protected or not a biodata.';
    } else if (status === 'extracted') {
        root.querySelector('[data-heading]').textContent = 'Your profile is ready';
    }
}

const STYLES = {
    done: { icon: 'border-brand-600 bg-brand-600 text-white', title: 'text-slate-900', text: 'text-slate-500' },
    active: { icon: 'border-brand-600 bg-white text-brand-600', title: 'text-slate-900', text: 'text-slate-600' },
    failed: { icon: 'border-red-500 bg-red-50 text-red-600', title: 'text-red-700', text: 'text-slate-500' },
    pending: { icon: 'border-slate-200 bg-white text-slate-400', title: 'text-slate-400', text: 'text-slate-400' },
};
const ALL = (key) => Object.values(STYLES).flatMap((s) => s[key].split(' '));

function setState(el, state) {
    el.dataset.state = state;
    const s = STYLES[state];
    const icon = el.querySelector('[data-icon]');
    icon.classList.remove(...ALL('icon'));
    icon.classList.add(...s.icon.split(' '));

    const title = el.querySelector('[data-title]');
    title.classList.remove(...ALL('title'));
    title.classList.add(...s.title.split(' '));

    const text = el.querySelector('[data-text]');
    text.classList.remove(...ALL('text'));
    text.classList.add(...s.text.split(' '));

    el.querySelector('[data-num]').classList.toggle('hidden', state === 'done' || state === 'active');
    el.querySelector('[data-check]').classList.toggle('hidden', state !== 'done');
    el.querySelector('[data-spin]').classList.toggle('hidden', state !== 'active');

    const line = el.querySelector('[data-line]');
    if (line) line.classList.toggle('bg-brand-600', state === 'done');
}
