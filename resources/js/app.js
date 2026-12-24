import Alpine from 'alpinejs';
import { initLivePreviews } from './live-preview';

window.Alpine = Alpine;
Alpine.start();

// After Alpine has drawn the editor's lists, so their first render is not taken for a change.
setTimeout(() => initLivePreviews(), 0);
