document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('[data-print-ticket]')?.addEventListener('click', () => window.print());
});
