import './bootstrap';
import { initUploadForm } from './upload';

document.querySelectorAll('[data-upload-form]').forEach(initUploadForm);
