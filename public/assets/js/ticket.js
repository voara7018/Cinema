document.addEventListener('DOMContentLoaded', () => {
    const ticket = document.querySelector('[data-ticket]');
    const card = ticket?.querySelector('[data-cinema-ticket]');
    const coupon = ticket?.querySelector('[data-ticket-coupon]');
    const handle = ticket?.querySelector('[data-tear-handle]');
    const status = ticket?.querySelector('[data-ticket-status]');
    const fallbackDownload = ticket?.querySelector('[data-ticket-download]');

    if (!ticket || !card || !coupon || !handle || !status || !fallbackDownload) {
        return;
    }

    let progress = 0;
    let pointerStart = 0;
    let progressStart = 0;
    let isDragging = false;
    let downloadStarted = false;
    const url = ticket.dataset.ticketPdfUrl;

    const showStatus = (message, isError = false) => {
        status.hidden = false;
        status.textContent = message;
        status.classList.toggle('ticket-download-error', isError);
    };

    const updateTear = (value) => {
        progress = Math.max(0, Math.min(1, value));
        const compact = window.matchMedia('(max-width: 650px)').matches;
        const couponWidth = coupon.getBoundingClientRect().width;
        card.style.setProperty('--main-shift', `${(compact ? -12 : -28) * progress}px`);
        const couponShift = Math.min(104, couponWidth * (compact ? 0.14 : 0.32));
        card.style.setProperty('--coupon-shift', `${couponShift * progress}px`);
        card.style.setProperty('--coupon-rotation', `${4 * progress}deg`);
        handle.setAttribute('aria-valuenow', String(Math.round(progress * 100)));
        handle.setAttribute('aria-valuetext', progress === 0 ? 'Ticket intact' : `${Math.round(progress * 100)} % déchiré`);
    };

    const triggerDownload = async () => {
        if (downloadStarted) {
            return;
        }
        downloadStarted = true;
        handle.disabled = true;
        card.dataset.torn = '';
        updateTear(1);
        showStatus('Préparation de ton ticket PDF…');

        const isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (isIOS) {
            fallbackDownload.click();
            showStatus('✓ Ticket téléchargé avec succès !');
            return;
        }

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/pdf' },
            });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/pdf')) {
                throw new Error('Le serveur n’a pas pu générer le ticket PDF.');
            }

            const blob = await response.blob();
            if (blob.size < 8 || await blob.slice(0, 5).text() !== '%PDF-') {
                throw new Error('Le fichier reçu n’est pas un PDF valide.');
            }

            const objectUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = objectUrl;
            link.download = `ticket-reservation-${url.match(/reservations\/(\d+)/)?.[1] ?? 'cinema'}.pdf`;
            link.hidden = true;
            document.body.append(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(objectUrl), 30000);
            showStatus('✓ Ticket téléchargé avec succès !');
        } catch (error) {
            downloadStarted = false;
            handle.disabled = false;
            delete card.dataset.torn;
            updateTear(0);
            showStatus(error instanceof Error ? error.message : 'Le téléchargement du ticket a échoué.', true);
        }
    };

    handle.addEventListener('pointerdown', (event) => {
        if (downloadStarted || event.button !== 0) {
            return;
        }
        isDragging = true;
        pointerStart = event.clientX;
        progressStart = progress;
        card.dataset.dragging = '';
        handle.setPointerCapture(event.pointerId);
        event.preventDefault();
    });

    handle.addEventListener('pointermove', (event) => {
        if (!isDragging) {
            return;
        }
        const dragDistance = Math.max(130, Math.min(220, coupon.getBoundingClientRect().width));
        updateTear(progressStart + (event.clientX - pointerStart) / dragDistance);
    });

    const finishDrag = () => {
        if (!isDragging) {
            return;
        }
        isDragging = false;
        delete card.dataset.dragging;
        if (progress >= 0.82) {
            triggerDownload();
        } else {
            updateTear(0);
        }
    };

    handle.addEventListener('pointerup', finishDrag);
    handle.addEventListener('pointercancel', () => {
        if (!isDragging) {
            return;
        }
        isDragging = false;
        delete card.dataset.dragging;
        updateTear(0);
    });

    handle.addEventListener('keydown', (event) => {
        if (downloadStarted) {
            return;
        }
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            updateTear(progress + 0.15);
            if (progress >= 1) {
                triggerDownload();
            }
        } else if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            triggerDownload();
        } else if (event.key === 'Escape') {
            updateTear(0);
        }
    });
});
