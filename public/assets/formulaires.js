const etatDesFormulaires = new WeakMap();
const formulairesPostInitialises = new WeakSet();
const recherchesInitialisees = new WeakSet();

function actualiserEtatReseau() {
    const horsLigne = navigator.onLine === false;

    for (const indicateur of document.querySelectorAll('[data-etat-reseau]')) {
        indicateur.hidden = !horsLigne;
        indicateur.textContent = horsLigne
            ? 'Connexion indisponible. Les formulaires saisis restent conservés sur cette page.'
            : '';
    }
}

function creerJetonRequete() {
    const octets = new Uint8Array(16);
    if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
        window.crypto.getRandomValues(octets);
        return Array.from(octets, (octet) => octet.toString(16).padStart(2, '0')).join('');
    }

    return `${Date.now().toString(16)}${Math.random().toString(16).slice(2).padEnd(24, '0')}`.slice(0, 32);
}

function champCache(formulaire, nom, valeur) {
    let champ = formulaire.querySelector(`input[name="${nom}"]`);
    if (!champ) {
        champ = document.createElement('input');
        champ.type = 'hidden';
        champ.name = nom;
        formulaire.append(champ);
    }
    champ.value = valeur;
    return champ;
}

function afficherErreur(formulaire, etat, message, autoriserReessai = true) {
    let alerte = etat.alerte;
    if (!alerte) {
        alerte = document.createElement('div');
        alerte.className = 'alert alert--error';
        alerte.setAttribute('role', 'alert');
        alerte.dataset.erreurReseau = '';

        const texte = document.createElement('span');
        texte.dataset.messageReseau = '';
        alerte.append(texte);

        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'btn btn--ghost';
        bouton.textContent = 'Réessayer';
        bouton.addEventListener('click', () => envoyerFormulaire(formulaire, etat));
        alerte.append(bouton);
        formulaire.insertAdjacentElement('afterend', alerte);
        etat.alerte = alerte;
        etat.boutonReessai = bouton;
    }

    alerte.querySelector('[data-message-reseau]').textContent = message;
    etat.boutonReessai.hidden = !autoriserReessai;
    if (autoriserReessai) {
        etat.boutonReessai.disabled = false;
        etat.boutonReessai.textContent = 'Réessayer';
    }
}

function actualiserFormulaires(root = document) {
    for (const formulaire of root.querySelectorAll('form[method="post" i]')) {
        if (formulairesPostInitialises.has(formulaire)) {
            continue;
        }
        formulairesPostInitialises.add(formulaire);
        etatDesFormulaires.set(formulaire, {
            envoiEnCours: false,
            cle: null,
            donnees: null,
            alerte: null,
            boutonReessai: null,
            boutonsDesactives: [],
        });

        formulaire.addEventListener('submit', (evenement) => {
            evenement.preventDefault();
            const etat = etatDesFormulaires.get(formulaire);
            if (etat.envoiEnCours) {
                return;
            }

            if (etat.cle === null) {
                etat.cle = creerJetonRequete();
            }
            champCache(formulaire, '_request_token', etat.cle);
            champCache(formulaire, '_request_return', `${window.location.pathname}${window.location.search}`);

            const donnees = new FormData(formulaire);
            if (evenement.submitter && evenement.submitter.name) {
                donnees.append(evenement.submitter.name, evenement.submitter.value);
            }
            envoyerFormulaire(formulaire, etat, donnees);
        });
    }
}

function remettreFormulaireDisponible(formulaire, etat) {
    etat.envoiEnCours = false;
    formulaire.removeAttribute('aria-busy');
    for (const [bouton, etaitDesactive] of etat.boutonsDesactives) {
        bouton.disabled = etaitDesactive;
    }
    etat.boutonsDesactives = [];
}

async function envoyerFormulaire(formulaire, etat, donnees = null) {
    if (etat.envoiEnCours) {
        return;
    }

    if (donnees) {
        etat.donnees = donnees;
    }
    if (!etat.donnees) {
        return;
    }

    etat.envoiEnCours = true;
    formulaire.setAttribute('aria-busy', 'true');
    etat.boutonsDesactives = Array.from(formulaire.querySelectorAll('button[type="submit"], input[type="submit"]'))
        .map((bouton) => {
            const etaitDesactive = bouton.disabled;
            bouton.disabled = true;
            return [bouton, etaitDesactive];
        });
    if (etat.boutonReessai) {
        etat.boutonReessai.disabled = true;
        etat.boutonReessai.textContent = 'Envoi en cours…';
    }

    let reponse;
    try {
        reponse = await fetch(formulaire.action || window.location.href, {
            method: 'POST',
            body: etat.donnees,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
    } catch {
        remettreFormulaireDisponible(formulaire, etat);
        afficherErreur(
            formulaire,
            etat,
            navigator.onLine === false
                ? 'La connexion est interrompue. Vos données sont conservées; rétablissez la connexion puis réessayez.'
                : 'La requête a échoué faute de réseau. Vos données sont conservées; vous pouvez réessayer sans créer de doublon.'
        );
        return;
    }

    if (!reponse.ok) {
        remettreFormulaireDisponible(formulaire, etat);
        afficherErreur(
            formulaire,
            etat,
            `Le serveur a répondu avec une erreur (${reponse.status}). Vos données sont conservées. Actualisez la page avant tout nouvel envoi.`,
            false
        );
        return;
    }

    const urlReponse = new URL(reponse.url, window.location.href);
    if (urlReponse.origin !== window.location.origin) {
        window.location.assign(urlReponse.href);
        return;
    }

    const contenu = await reponse.text();
    const nouveauDocument = new DOMParser().parseFromString(contenu, 'text/html');
    if (!nouveauDocument.body || contenu.trim() === '') {
        window.location.assign(urlReponse.href);
        return;
    }

    document.title = nouveauDocument.title;
    document.body.replaceWith(nouveauDocument.body);
    window.history.replaceState(null, '', urlReponse.href);
    actualiserFormulaires();
    actualiserEtatReseau();
}

function initialiserRechercheDifferee() {
    for (const formulaire of document.querySelectorAll('[data-recherche-differee]')) {
        if (recherchesInitialisees.has(formulaire)) {
            continue;
        }
        recherchesInitialisees.add(formulaire);
        const recherche = formulaire.querySelector('input[type="search"]');
        if (!recherche) {
            continue;
        }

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
}

function initialiserFormulaires() {
    actualiserFormulaires();
    initialiserRechercheDifferee();
    actualiserEtatReseau();
}

window.addEventListener('online', actualiserEtatReseau);
window.addEventListener('offline', actualiserEtatReseau);
window.addEventListener('pageshow', (evenement) => {
    if (evenement.persisted) {
        for (const formulaire of document.querySelectorAll('form[method="post" i]')) {
            const etat = etatDesFormulaires.get(formulaire);
            if (etat) {
                remettreFormulaireDisponible(formulaire, etat);
            }
        }
    }
    actualiserEtatReseau();
});

initialiserFormulaires();
