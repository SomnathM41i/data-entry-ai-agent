import './bootstrap';
import { initUploadForm } from './upload';
import { initJobProgress } from './progress';
import { initReviewForm } from './review';

document.querySelectorAll('[data-upload-form]').forEach(initUploadForm);
document.querySelectorAll('[data-job-progress]').forEach(initJobProgress);
document.querySelectorAll('[data-review-form]').forEach(initReviewForm);
