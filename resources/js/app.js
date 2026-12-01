import './bootstrap';
import { initUploadForm } from './upload';
import { initJobProgress } from './progress';

document.querySelectorAll('[data-upload-form]').forEach(initUploadForm);
document.querySelectorAll('[data-job-progress]').forEach(initJobProgress);
