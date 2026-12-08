for (const formulaire of document.querySelectorAll('[data-recherche-differee]')) {
    const recherche = formulaire.querySelector('input[type="search"]');
    let delai;

    recherche.addEventListener('input', (evenement) => {
        clearTimeout(delai);
        if (!evenement.isComposing) {
            delai = setTimeout(() => formulaire.requestSubmit(), 450);
        }
    });
    recherche.addEventListener('compositionend', () => {
        clearTimeout(delai);
        delai = setTimeout(() => formulaire.requestSubmit(), 450);
    });
    formulaire.addEventListener('submit', () => clearTimeout(delai));
}

const envois = new Map();
for (const formulaire of document.querySelectorAll('form[method="post" i]')) {
    formulaire.addEventListener('submit', (evenement) => {
        if (formulaire.hasAttribute('aria-busy')) {
            evenement.preventDefault();
            return;
        }
        const bouton = evenement.submitter;
        envois.set(formulaire, bouton && !bouton.name ? bouton : null);
        formulaire.setAttribute('aria-busy', 'true');
        if (bouton && !bouton.name) {
            bouton.disabled = true;
        }
    });
}

window.addEventListener('pageshow', (evenement) => {
    if (!evenement.persisted) {
        return;
    }
    for (const [formulaire, bouton] of envois) {
        formulaire.removeAttribute('aria-busy');
        if (bouton) {
            bouton.disabled = false;
        }
    }
    envois.clear();
});
