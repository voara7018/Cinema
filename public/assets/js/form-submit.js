const connectionStatus = document.querySelector('#connection-status');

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

function showConnectionStatus() {
    if (!connectionStatus) {
        return;
    }

    connectionStatus.hidden = navigator.onLine;
    const anglais = document.documentElement.lang === 'en';
    connectionStatus.textContent = navigator.onLine
        ? ''
        : anglais
            ? '⚠ Offline: check your connection. You can keep editing forms.'
            : '⚠ Hors ligne : vérifie ta connexion. Les formulaires restent modifiables.';
}

window.addEventListener('online', showConnectionStatus);
window.addEventListener('offline', showConnectionStatus);
showConnectionStatus();

function submitterOf(form, event) {
    return event.submitter
        ?? form.querySelector('button[type="submit"], input[type="submit"]');
}

function setSubmitterEnabled(submitter, enabled) {
    if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
        submitter.disabled = !enabled;
    }
}

function showFormError(form, message) {
    let status = form.querySelector('[data-network-error]');
    if (!status) {
        status = document.createElement('p');
        status.dataset.networkError = 'true';
        status.className = 'alerte danger';
        status.setAttribute('role', 'alert');
        form.prepend(status);
    }
    status.textContent = message;
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    if (form.hasAttribute('data-network-resilient')) {
        event.preventDefault();
        const submitter = submitterOf(form, event);
        if (!navigator.onLine) {
            showFormError(form, document.documentElement.lang === 'en'
                ? 'Connection unavailable. Your entries are saved; retry when you are online.'
                : 'Connexion indisponible. Ta saisie est conservée ; réessaie quand tu seras en ligne.');
            return;
        }

        form.dataset.submitting = 'true';
        setSubmitterEnabled(submitter, false);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form, submitter instanceof HTMLElement ? submitter : undefined),
                credentials: 'same-origin',
                redirect: 'follow',
            });
            if (!response.ok) {
                form.dataset.submitting = 'false';
                setSubmitterEnabled(submitter, true);
                showFormError(
                    form,
                    `Le serveur a répondu avec l’erreur ${response.status}. Ta saisie est conservée ; réessaie.`
                );
                return;
            }
            if (response.redirected) {
                window.location.assign(response.url);
            } else {
                window.location.reload();
            }
        } catch (error) {
            console.error('Échec de l’envoi du formulaire :', error);
            form.dataset.submitting = 'false';
            setSubmitterEnabled(submitter, true);
            showFormError(form, document.documentElement.lang === 'en'
                ? 'Network error. Your entries are saved; please retry.'
                : 'Envoi impossible à cause du réseau. Ta saisie est conservée ; réessaie.');
        }
        return;
    }

    form.dataset.submitting = 'true';
    const submitter = submitterOf(form, event);
    setSubmitterEnabled(submitter, false);
    if (submitter instanceof HTMLButtonElement) {
        submitter.dataset.originalLabel = submitter.textContent ?? '';
        submitter.textContent = 'Envoi en cours…';
    } else if (submitter instanceof HTMLInputElement) {
        submitter.dataset.originalLabel = submitter.value;
        submitter.value = 'Envoi en cours…';
    }
});
