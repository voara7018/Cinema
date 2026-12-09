window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    const marqueurs = new URLSearchParams(window.location.search);
    const repriseFormulaire = [...marqueurs.entries()].some(([nom, valeur]) =>
        nom.startsWith('_reprise') && valeur === '1'
    );
    if (repriseFormulaire) {
        window.location.reload();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || event.defaultPrevented) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';
    const submitter = event.submitter
        ?? form.querySelector('button[type="submit"], input[type="submit"]');
    if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
        submitter.disabled = true;
        submitter.dataset.originalLabel = submitter instanceof HTMLButtonElement
            ? submitter.textContent ?? ''
            : submitter.value;
        if (submitter instanceof HTMLButtonElement) {
            submitter.textContent = 'Envoi en cours…';
        } else {
            submitter.value = 'Envoi en cours…';
        }
    }
});
