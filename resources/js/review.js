// Review page: mark fields the user changed, filter dependent selects
// (caste by religion, district by state), and the mobile preview toggle.

export function initReviewForm(form) {
    form.querySelectorAll('[data-field]').forEach((wrapper) => {
        const input = wrapper.querySelector('input, select, textarea');
        const original = input.value;

        input.addEventListener('input', () => {
            const edited = input.value !== original;
            wrapper.querySelector('[data-badge]').classList.toggle('hidden', edited);
            wrapper.querySelector('[data-edited-badge]').classList.toggle('hidden', !edited);
            wrapper.querySelector('[data-hint]')?.classList.toggle('hidden', edited);
            input.classList.toggle('border-amber-400', !edited && wrapper.dataset.state === 'unsure');
            input.classList.toggle('ring-2', !edited && wrapper.dataset.state === 'unsure');
        });
    });

    form.querySelectorAll('select[data-parent]').forEach((child) => {
        const parent = form.querySelector(`select[name="${child.dataset.parent}"]`);
        const filter = () => {
            for (const option of child.options) {
                if (!option.value) continue;
                const visible = !parent.value || option.dataset.parentValue === parent.value;
                option.hidden = !visible;
                option.disabled = !visible;
            }
            if (child.selectedOptions[0]?.disabled) {
                child.value = '';
                child.dispatchEvent(new Event('input'));
            }
        };
        parent.addEventListener('change', filter);
        filter();
    });

    const toggle = form.querySelector('[data-preview-toggle]');
    const preview = form.querySelector('[data-preview]');
    toggle?.addEventListener('click', () => {
        const open = preview.classList.toggle('hidden') === false;
        toggle.setAttribute('aria-expanded', open);
        toggle.textContent = open ? 'Hide original biodata' : 'Show original biodata';
    });
}
