import './bootstrap';

import Alpine from 'alpinejs';
import 'trix';
import 'trix/dist/trix.css';
import registerAdmin from './admin';

// This app has no file-upload endpoint wired up for the rich text editor —
// featured image / gallery uploads are separate dedicated fields — so
// dropping or pasting a file into the editor is rejected outright rather
// than silently embedding an unpersisted attachment.
document.addEventListener('trix-file-accept', (event) => {
    event.preventDefault();
});

window.Alpine = Alpine;

registerAdmin(Alpine);

Alpine.start();
