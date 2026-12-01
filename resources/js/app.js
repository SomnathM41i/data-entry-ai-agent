import './bootstrap';
import { initUploadForm } from './upload';
import { initJobProgress } from './progress';
import { initReviewForm } from './review';

document.querySelectorAll('[data-upload-form]').forEach(initUploadForm);
document.querySelectorAll('[data-job-progress]').forEach(initJobProgress);
document.querySelectorAll('[data-review-form]').forEach(initReviewForm);

// Deploy page: stop double-clicks on slow actions like migrations
document.querySelectorAll('[data-busy-form]').forEach((form) =>
    form.addEventListener('submit', () => {
        const button = form.querySelector('button');
        button.disabled = true;
        button.textContent = 'Running…';
    }),
);

// Copy buttons: <button data-copy="#input-id">
document.querySelectorAll('[data-copy]').forEach((button) =>
    button.addEventListener('click', async () => {
        const field = document.querySelector(button.dataset.copy);
        await navigator.clipboard.writeText(field.value);
        const label = button.textContent;
        button.textContent = 'Copied';
        setTimeout(() => (button.textContent = label), 2000);
    }),
);
