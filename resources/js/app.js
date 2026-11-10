

import './bootstrap';

// Alpine disediakan otomatis oleh bundle Livewire 4.
// Gunakan guard agar tidak terjadi double-initialization pada browser.
if (typeof window.Alpine === 'undefined') {
    import('alpinejs').then(({ default: Alpine }) => {
        window.Alpine = Alpine;
        Alpine.start();
    });
}
