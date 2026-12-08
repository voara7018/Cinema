document.querySelectorAll('[data-reservation-search]').forEach((form) => {
    const search = form.querySelector('input[name="q"]');
    if (!(search instanceof HTMLInputElement)) {
        return;
    }

    let timer;
    search.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => form.requestSubmit(), 400);
    });
});
