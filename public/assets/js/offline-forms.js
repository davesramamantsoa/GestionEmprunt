(() => {
    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    status.hidden = true;
    status.className = 'network-status';
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.textContent = 'Réessayer';
    retry.hidden = true;
    status.append('Connexion indisponible. Vos champs sont conservés. ', retry);
    document.body.append(status);

    const updateConnection = () => {
        if (!navigator.onLine) {
            status.textContent = 'Vous êtes hors ligne. Votre saisie reste dans le formulaire.';
            status.hidden = false;
        } else if (!retry.hidden) {
            status.textContent = 'Connexion rétablie. Vous pouvez réessayer l’envoi.';
            status.append(' ', retry);
        } else {
            status.hidden = true;
        }
    };
    window.addEventListener('offline', updateConnection);
    window.addEventListener('online', updateConnection);

    let pendingForm = null;
    let sending = false;
    const send = async (form) => {
        if (sending) return;
        if (!navigator.onLine) {
            pendingForm = form;
            retry.hidden = false;
            status.textContent = 'Connexion indisponible. Vos champs sont conservés. ';
            status.append(retry);
            status.hidden = false;
            return;
        }
        sending = true;
        pendingForm = form;
        const submitter = form.querySelector('[type="submit"]');
        if (submitter) submitter.disabled = true;
        status.textContent = 'Envoi en cours…';
        status.hidden = false;
        try {
            const response = await fetch(form.action, {
                method: (form.method || 'GET').toUpperCase(),
                body: new FormData(form),
                credentials: 'same-origin',
                redirect: 'follow',
            });
            if (!response.ok) throw new Error('request');
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            const contentType = response.headers.get('content-type') || '';
            if (contentType.includes('text/html')) {
                document.open();
                document.write(await response.text());
                document.close();
                return;
            }
            status.textContent = 'Envoi terminé.';
            status.hidden = false;
        } catch (error) {
            retry.hidden = false;
            status.textContent = 'La requête n’a pas reçu de réponse. Vérifiez votre espace avant de réessayer. ';
            status.append(retry);
            status.hidden = false;
        } finally {
            sending = false;
            if (submitter) submitter.disabled = false;
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toUpperCase() !== 'POST') return;
        const confirmation = form.dataset.confirm;
        if (confirmation && !window.confirm(confirmation)) {
            event.preventDefault();
            return;
        }
        event.preventDefault();
        send(form);
    });
    retry.addEventListener('click', () => {
        if (pendingForm) send(pendingForm);
    });
    updateConnection();
})();
