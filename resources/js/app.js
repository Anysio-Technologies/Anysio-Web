import Alpine from 'alpinejs';
import siteBuilder from './builder';
import { initLivePreviews } from './live-preview';

window.Alpine = Alpine;
Alpine.data('siteBuilder', siteBuilder);
Alpine.start();

// After Alpine has drawn the editor, so its first render is not taken for a change.
setTimeout(() => initLivePreviews(), 0);
