# Cahier des charges — Application de gestion des notes

**ITUniversity · Décembre 2026 · Travail en binôme**  
**Équipe** — Princio et Iavo  
**Statut** — Spécification du projet soumise à validation

## 1. Contexte et objectif

Le service de scolarité d’un établissement souhaite centraliser les dossiers étudiants, les inscriptions et les notes dans une application web. L’administrateur gère les dossiers et les résultats. L’enseignant ajoute des notes uniquement pour les matières-semestres qui lui sont attribuées. Chaque étudiant consulte ses propres notes, moyennes, relevés et rang depuis un espace personnel.

Une même saisie doit alimenter les moyennes, les relevés et le classement. La recette vérifiera la cohérence des résultats à partir d’un jeu de démonstration dont les résultats attendus auront été calculés à la main.

## 2. Organisation et consignes

Princio et Iavo participent à la recherche, à la conception et à la démonstration. Chaque piste reçoit une réponse courte sourcée dans l’annexe. Les choix techniques sont justifiés et les valeurs chiffrées sont reliées à une référence métier ou technique. Les décisions ouvertes sont signalées en section 8.

| Membre | Responsabilités principales |
|---|---|
| Princio | Authentification, comptes, référentiels, tableau de bord, import des étudiants et mise en page commune. Gérer les comptes ENSEIGNANT, le profil personnel, la session, la redirection et le menu. Prévoir l’affectation des enseignants aux matières-semestres dans les référentiels. |
| Iavo | Inscriptions, notes, moyennes, relevés, classement, espace étudiant, exports et guide de lancement. Finaliser la migration d’affectation et développer le formulaire enseignant et l’autorisation serveur de ses routes. Réutiliser la logique d’ajout des notes et préparer le compte enseignant de démonstration. |
| Binôme | Recherche, maquettes, validation des règles, modèle de données, intégration, recette et démonstration. Tester la création du compte enseignant, la saisie d’une note et le refus de ses autres actions. |

Les modules partagent le schéma SQL et le contrat de session (`id`, `role`, `id_etudiant`). Chaque membre maintient ses contrôleurs, modèles, vues, routes et son jeu de test. Les données communes sont lues par requêtes SQL. Les modifications de schéma passent par des migrations versionnées dans `scripts/`. Les branches individuelles sont relues et intégrées par pull request dans `dev`. Le passage à `main` suit la recette commune.

- **PHP, FlightPHP et Composer.** Le squelette du dépôt fournit le routage et la structure de l’application. Composer permet à chaque membre d’installer les mêmes dépendances. [Dépôt officiel FlightPHP Skeleton](https://github.com/flightphp/skeleton)
- **PDO et SQLite.** La connexion SQLite est déjà configurée dans `app/config/services.php` et le dépôt fournit un script SQLite. Une base embarquée facilite l’installation locale et la démonstration. La connexion doit activer les clés étrangères et utiliser des requêtes préparées pour les valeurs saisies. [PDO](https://www.php.net/manual/fr/pdo.prepare.php) · [SQLite Foreign Key Support](https://www.sqlite.org/foreignkeys.html)
- **CSV et PDF.** Le CSV convient aux listes et aux échanges avec un tableur. Une vue HTML dédiée à l’impression permet de produire un PDF depuis le navigateur. Le choix d’un moteur de génération côté serveur reste ouvert si un téléchargement direct est exigé. [RFC 4180](https://www.rfc-editor.org/rfc/rfc4180) · [MDN, impression](https://developer.mozilla.org/fr/docs/Web/CSS/CSS_media_queries/Printing)

## 3. Rôles

Le visiteur est une personne sans session. L’étudiant consulte ses résultats. L’enseignant saisit des notes. L’administrateur gère les référentiels, les inscriptions, les résultats et les comptes.

| Écran ou action | Visiteur | Étudiant | Enseignant | Administrateur |
|---|---|---|---|---|
| Connexion et activation de compte étudiant | Oui | Après déconnexion | Après déconnexion | Après déconnexion |
| Déconnexion | — | Oui | Oui | Oui |
| Profil personnel | — | Modification de son identifiant et de son mot de passe | — | Modification de son identifiant et de son mot de passe |
| Étudiants, classes, matières, semestres, coefficients et inscriptions | — | — | — | Création, lecture, modification, suppression |
| Ajout d’une note unitaire | — | — | Oui, pour ses matières-semestres attribuées | Oui, via la gestion des notes |
| Liste des notes, modification, suppression et saisie en lot | — | — | — | Oui |
| Tableau de bord, moyennes, relevés et classements collectifs | — | — | — | Lecture et exports autorisés |
| Notes, moyennes, relevé et rang personnels | — | Lecture de ses données | — | — |
| Gestion des comptes, des rôles et des affectations enseignant | — | — | — | Oui |

Le serveur vérifie le rôle pour chaque action. Une requête sans session vers un écran protégé redirige vers la connexion. Un utilisateur connecté qui tente une action interdite reçoit une réponse HTTP 403. L’identifiant de l’étudiant dans son espace personnel provient de la session. Une route inexistante ou une ressource absente sur une route autorisée renvoie une réponse HTTP 404.

## 4. Fonctionnalités attendues

| Besoin | Fonctionnalités attendues | Pistes de recherche |
|---|---|---|
| Authentification | Connexion (`/login`), déconnexion (`/logout`), création et réinitialisation des comptes par l’administrateur. Pour couvrir l’inscription demandée par le modèle, proposer l’activation d’un compte étudiant à partir d’une invitation à usage unique liée à un dossier existant. L’administrateur crée les comptes du personnel. | Comment stocker un mot de passe ? Session ou jeton, quelle différence ? |
| Autorisation | Appliquer la matrice de droits à chaque écran, formulaire, export et accès à un dossier. Régénérer l’identifiant de session à la connexion puis orienter chaque utilisateur vers son espace. | Quelle différence avec l’authentification ? Où vérifier les droits ? |
| Navigation | Afficher un menu adapté au rôle et une adresse par écran. Prévoir des pages 403 et 404 avec un retour vers un écran accessible. | Qu’est-ce qu’une route ? Comment traiter une URL inexistante ? |
| Listes | Afficher les étudiants, classes, matières, semestres, inscriptions et notes. Prévoir tri et pagination côté serveur pour les listes principales. Rechercher un étudiant par nom, prénom ou matricule. Filtrer les inscriptions par classe et année académique, et les notes par classe, semestre ou matière. | Pourquoi paginer côté serveur ? Comment filtrer et trier sans tout charger ? |
| Détail | Afficher la fiche étudiant avec ses inscriptions. Afficher la maquette du semestre avec matières, coefficients et somme des coefficients. Afficher le détail d’un relevé avec notes et moyennes. | Qu’est-ce que le problème N+1 ? Comment traiter un identifiant inexistant ? |
| Formulaires | Permettre la création et la modification des référentiels, inscriptions et notes selon le rôle. Prévoir la saisie en lot des notes d’une classe pour une matière-semestre et l’import CSV des étudiants avec rapport des lignes rejetées. Valider chaque saisie côté serveur. | Où valider les données ? Comment éviter un double envoi ? |
| Saisie enseignant | Après connexion, ouvrir `/enseignant/notes/ajouter`. Afficher uniquement les matières-semestres attribuées à l’enseignant et les inscriptions de l’année académique correspondante. Enregistrer la note, la date et le type d’évaluation. Au moment de l’enregistrement, le serveur retrouve la fiche enseignant depuis le compte connecté, vérifie son affectation et rejette une matière-semestre non attribuée avec un statut 403. Appliquer les validations communes et afficher le résultat de la saisie. | Voir Autorisation et Formulaires. |
| Suppression | Demander confirmation en nommant l’élément concerné. Refuser les suppressions incompatibles avec les relations existantes et indiquer la dépendance qui bloque l’action. | Suppression logique ou définitive ? Que devient une donnée liée ? |
| Tableau de bord | Afficher les totaux d’étudiants, classes, matières et semestres. Ajouter un graphique en barres des effectifs par classe pour l’année sélectionnée, calculés sur les inscriptions. | Quels indicateurs retenir ? Quel graphique choisir ? |
| Profil et paramètres | Sur `/profil`, l’étudiant et l’administrateur peuvent modifier leur propre identifiant de connexion et leur mot de passe. Le serveur identifie le compte depuis la session, vérifie le mot de passe actuel pour chaque modification, refuse un identifiant déjà utilisé et stocke le nouveau mot de passe sous forme de hachage. Les informations du dossier scolaire se modifient dans les référentiels. La réinitialisation du mot de passe enseignant relève de l’administrateur. | Quelles modifications exigent une nouvelle vérification ? |
| Retour utilisateur | Afficher les états chargement, succès, erreur et liste vide. Signaler explicitement une absence d’inscription ou de notes. Fournir des erreurs de saisie par champ et des messages compréhensibles en cas de conflit de données. | Quels états prévoir ? Comment afficher une erreur sans détail technique ? |
| Moyennes, relevés et classements | Calculer les moyennes de matière, de semestre et d’année. Produire un relevé individuel semestriel et annuel imprimable en PDF. Afficher le classement semestriel ou annuel par classe, les listes des admis et ajournés et l’export CSV du classement. | Voir Détail et Tableau de bord. |
| Espace étudiant | Présenter le nom, la classe, l’année et la dernière moyenne. Donner accès aux notes par matière et semestre, avec date et type d’évaluation, au relevé et au rang personnel. L’accès aux résultats est en lecture seule. | Voir Autorisation et Retour utilisateur. |

### Règles de gestion

Les champs, contraintes et seuils ci-dessous proviennent du [TODO du projet](TODO.md) et du [schéma SQLite](scripts/sqlit-init.sql). Les règles marquées « à valider » nécessitent un accord métier.

| Réf. | Règle |
|---|---|
| RG01–RG03 | Matricule étudiant, libellé de classe et libellé de matière uniques et obligatoires. Nom, prénom et date de naissance sont obligatoires. La date de naissance doit être valide et passée. |
| RG04–RG06 | Un semestre a un libellé et une année académique obligatoires au format `AAAA-AAAA`. La cohérence entre les deux années est à valider. Une matière est associée au plus une fois au même semestre, avec un coefficient strictement positif. |
| RG07 | Bloquer la suppression des référentiels, associations et inscriptions utilisés par d’autres enregistrements. |
| RG08–RG09 | Une inscription relie un étudiant et une classe existants pour une année académique. Le schéma impose une inscription au plus par étudiant et par année. Confirmer cette règle avec la scolarité. |
| RG10–RG12 | Une note va de 0 à 20 inclus. Elle référence une inscription et une matière-semestre existantes, avec une date et un type d’évaluation obligatoires. L’égalité de l’année de l’inscription et de celle du semestre est à valider. |
| RG13–RG15 | **À valider.** Calculer la moyenne de matière à partir des notes, puis la moyenne de semestre par `Σ(moyenne matière × coefficient) / Σ(coefficients retenus)`. La moyenne annuelle est la moyenne des semestres de l’année. Décider de la pondération par type d’évaluation, de l’arrondi et du traitement des données manquantes. Afficher « Non calculée » lorsqu’aucune donnée ne permet le calcul. |
| RG16–RG17 | **À valider.** Le seuil d’admission proposé est de 10 sur 20. Le classement trie les moyennes par ordre décroissant dans une même classe et pour la période choisie. Les ex æquo partagent le même rang, selon `RANK()`. |
| RG18–RG20 | Chaque compte porte un rôle parmi ADMIN, ENSEIGNANT et ETUDIANT, avec un login unique. Le mot de passe est stocké sous forme de hachage. Un compte étudiant est lié à un seul étudiant, à raison d’un compte au plus par étudiant. Les comptes du personnel sont indépendants des dossiers étudiants. |
| RG21–RG25 | Protéger les écrans et actions selon la matrice de droits. Les seuls écrans publics sont la connexion et l’activation d’un compte invité. Les résultats personnels sont en lecture seule et limités à l’étudiant de la session. Toute tentative d’accès interdit reçoit une réponse 403. |
| RG26–RG27 | **À valider.** L’étudiant voit son rang et l’effectif de sa classe uniquement. Le système doit conserver au moins un administrateur, y compris lors d’un éventuel changement de rôle. |
| RG28 | L’enseignant crée uniquement des notes unitaires pour les matières-semestres qui lui sont attribuées, selon RG10 à RG12. Un compte sans fiche enseignant liée ou sans affectation ne peut enregistrer aucune note. Il reçoit une réponse 403 s’il tente de consulter, modifier ou supprimer des notes existantes, d’utiliser la saisie en lot ou d’accéder à un autre module. |

## 5. Données

Le tableau décrit le modèle cible à partir du [schéma SQLite](scripts/sqlit-init.sql), de la [migration des enseignants](scripts/sqlite-migration-iavo.sql) et du [TODO](TODO.md). Les écarts entre les scripts actuels et la cible figurent dans les points ouverts. Toutes les clés primaires sont de type `INTEGER`. Les colonnes sont obligatoires sauf mention contraire. Les types numériques et de date reprennent les déclarations du schéma SQLite. Les formats et les types de saisie sont aussi contrôlés dans l’application.

| Entité | Clé primaire | Attributs et types | Contraintes et relations |
|---|---|---|---|
| `etudiant` | `id_etudiant` | `matricule`, `nom`, `prenom` (`TEXT`), `date_naissance` (`DATE`) | Matricule unique. |
| `classe` | `id_classe` | `libelle` (`TEXT`) | Libellé unique. |
| `matiere` | `id_matiere` | `libelle` (`TEXT`) | Libellé unique. |
| `semestre` | `id_semestre` | `libelle`, `annee_academique` (`TEXT`) | Année au format `AAAA-AAAA` validée par l’application. |
| `inscription` | `id_inscription` | `id_etudiant`, `id_classe` (`INTEGER`), `annee_academique` (`TEXT`) | Clés étrangères vers étudiant et classe. Unicité du couple étudiant et année. Le script utilise actuellement `anne_academique`. |
| `matiere_semestre` | `id_matiere_semestre` | `id_matiere`, `id_semestre`, `id_enseignant` facultatif (`INTEGER`), `coefficient` (`DECIMAL(10,2)`) | Clés étrangères vers matière, semestre et enseignant. Couple matière-semestre unique et coefficient positif. Un enseignant au plus par matière-semestre. |
| `note` | `id_note` | `id_inscription`, `id_matiere_semestre` (`INTEGER`), `note` (`DECIMAL(10,2)`), `date_evaluation` (`DATE`), `type_evaluation` (`TEXT`) | Clés étrangères vers inscription et matière-semestre. Note entre 0 et 20 inclus. |
| `enseignant` | `id_enseignant` | `nom`, `prenom` (`TEXT`), `description`, `adresse` (`TEXT`, facultatifs) | Un enseignant peut être affecté à plusieurs matières-semestres. |
| `utilisateur` | `id_utilisateur` | `nom_utilisateur`, `mdp`, `role` (`TEXT`), `id_etudiant`, `id_enseignant` (`INTEGER`, facultatifs) | Identifiant de connexion unique et mot de passe haché. Lien étudiant obligatoire et unique pour ETUDIANT. Lien enseignant obligatoire et unique dans la cible pour ENSEIGNANT. Les comptes ADMIN sont indépendants de ces fiches. |
| `invitation_compte` (proposée) | `id_invitation` | `id_etudiant` (`INTEGER`), `jeton_hache`, `expire_le` (`TEXT`), `utilise_le` (`TEXT`, nullable) | Clé étrangère vers étudiant. Empreinte unique. L’activation consomme l’invitation en même temps qu’elle crée le compte. Durée et mode de remise à valider. |

```mermaid
erDiagram
    ETUDIANT ||--o{ INSCRIPTION : possède
    CLASSE ||--o{ INSCRIPTION : accueille
    MATIERE ||--o{ MATIERE_SEMESTRE : figure_dans
    SEMESTRE ||--o{ MATIERE_SEMESTRE : contient
    INSCRIPTION ||--o{ NOTE : reçoit
    MATIERE_SEMESTRE ||--o{ NOTE : concerne
    ETUDIANT o|--o| UTILISATEUR : compte
    ENSEIGNANT o|--o| UTILISATEUR : compte
    ENSEIGNANT o|--o{ MATIERE_SEMESTRE : assure
    ETUDIANT ||--o{ INVITATION_COMPTE : peut_recevoir
```

Les moyennes, relevés et rangs sont dérivés des inscriptions, des notes et des coefficients. Pour le niveau avancé, le journal pourrait référencer le compte auteur, l’action, la ressource et la date de l’événement. Les règles de conservation restent à définir.

## 6. Design d’interface

| Besoin de design | Application au projet | Pistes de recherche |
|---|---|---|
| Comprendre l’utilisateur | Décrire la saisie d’une note et la consultation d’un relevé. | Qu’est-ce qu’un persona et un parcours utilisateur ? |
| Structurer l’information | Organiser les menus par rôle et par tâche. | Comment organiser un menu ? Que révèle un tri par cartes ? |
| Identité visuelle | Définir les couleurs, la typographie, les icônes et leurs usages. | Que contient une charte graphique ? |
| Mise en forme | Prévoir une grille adaptable, des espacements communs et une hiérarchie de titres. | Quelles pratiques appliquer aux grilles, espacements et titres ? |
| Couleur et accessibilité | Prévoir les libellés de statut, un focus visible et la navigation clavier. | Quels seuils de contraste et de taille de cible appliquer ? |
| Composants cohérents | Réutiliser les champs, tableaux, boutons et alertes. | Qu’est-ce qu’un design system ? |
| Retour visuel et états | Maquetter les états vides, chargement, erreur, succès et focus. | Quels états faut-il dessiner pour un composant ? |
| Prototyper et tester | Maquetter la connexion, la fiche étudiant, la saisie des notes, le profil et le relevé. | Quels outils utiliser ? Comment tester avec peu de participants ? |

## 7. Niveaux de réalisation

| Niveau | Contenu |
|---|---|
| 1 — Socle | Activation et connexion, rôles, comptes, gestion des étudiants avec liste, fiche, création, modification et suppression confirmée. |
| 2 — Complet | Référentiels, inscriptions, notes unitaires et en lot pour l’administration, formulaire d’ajout enseignant, moyennes, décisions, relevés PDF, classements CSV, espace étudiant, import CSV, tri, recherche, filtres, profil et tableau de bord avec graphique. |
| 3 — Avancé | Mot de passe oublié par e-mail, historique, corbeille et journal des actions. La conservation des données et la possibilité de restauration restent à préciser. |

## 8. Livrables

- Dépôt Git avec README d’installation, lancement, création du premier administrateur et procédure de démonstration.
- Schéma et migrations SQLite exécutables, jeux de test par module et données de démonstration.
- Maquettes d’interface et application fonctionnelle selon le niveau retenu.
- Note de recherche ci-dessous et résultats des tests de recette.

| Scénario de recette | Résultat attendu |
|---|---|
| Modifier son profil en tant qu’étudiant ou administrateur | Avec le mot de passe actuel correct, le changement s’applique au compte connecté. Un mot de passe actuel incorrect ou un identifiant déjà utilisé entraîne un refus sans modification du compte. L’enseignant reçoit une réponse 403 sur `/profil`. Les résultats scolaires restent en lecture seule pour l’étudiant. |
| Créer un dossier étudiant et activer un compte invité | Le compte ouvre le dossier prévu. Une invitation consommée ne peut pas être réutilisée. |
| Inscrire l’étudiant, saisir ses notes et filtrer la liste | La classe et l’année attendues apparaissent. Une note à 0 ou 20 est acceptée. Une valeur hors barème est rejetée. |
| Consulter moyennes, relevés et classements | Les valeurs correspondent aux calculs manuels. Les ex æquo partagent le rang suivant les règles validées. Le relevé est imprimable en PDF et le classement exportable en CSV. |
| Ajouter une note en tant qu’enseignant | Un compte créé par l’administrateur accède au formulaire enseignant. Une note valide dans une matière-semestre attribuée apparaît dans la liste administrative. Une matière-semestre non attribuée est refusée avec un statut 403, y compris si son identifiant est envoyé directement. Une valeur hors barème est rejetée. |
| Vérifier les accès | Le visiteur est redirigé vers la connexion. L’étudiant ne consulte que ses résultats et reçoit une réponse 403 sur les routes de gestion, le relevé administratif d’un autre étudiant et le formulaire enseignant. L’enseignant reçoit une réponse 403 s’il tente d’ouvrir la liste des notes, de modifier ou supprimer une note, de saisir en lot ou d’accéder à un autre module. |
| Supprimer un dossier sans lien puis un dossier inscrit | Le premier n’est supprimé qu’après confirmation. La deuxième suppression est refusée et expliquée. |
| Consulter le tableau de bord et les états vides | Les totaux et le graphique correspondent aux données filtrées. Un étudiant sans inscription ou sans note reçoit un message explicite. |

### Démonstration attendue

1. Créer un dossier étudiant de démonstration, puis activer son compte à partir d’une invitation.
2. Inscrire l’étudiant dans une classe et affecter une matière-semestre à un enseignant.
3. Se connecter comme enseignant et ajouter une note dans cette matière. Tenter ensuite une saisie dans une matière non attribuée et vérifier le refus.
4. Filtrer la liste administrative des inscriptions par classe et année. Consulter le relevé depuis le compte étudiant.
5. Supprimer un dossier temporaire sans inscription après confirmation, puis consulter les indicateurs du tableau de bord.

Les deux membres présentent le parcours et savent expliquer les droits, le schéma et les règles de calcul.

### Décisions ouvertes

- Faire valider par l’encadrant l’adaptation au domaine scolaire, l’activation sur invitation et le niveau de réalisation visé.
- La restriction par matière-semestre est une exigence. Une éventuelle affectation supplémentaire par classe reste à décider et ne figure pas dans le modèle actuel.
- Confirmer les décisions métier RG04, RG09, RG12 à RG17, RG26 et RG27. Préciser les données manquantes dans les moyennes, le moment et la précision de l’arrondi, ainsi que la portée de la décision d’admission.
- Corriger la migration SQLite avant la recette. La table `enseignant` se termine par une virgule, et l’index `idx_note_enseignant` vise une colonne absente de `note`. Vérifier aussi l’unicité du lien compte–enseignant. Décider du mode de remise et de la durée de validité des invitations.

## Annexe — Note de recherche

Les réponses suivent les pistes des sections 4 et 6. Chaque réponse tient en trois lignes et indique ses références.

### Fonctionnalités

**Authentification.** Stocker un hachage adaptatif obtenu avec `password_hash` et le vérifier avec `password_verify`.  
Une session conserve l’état côté serveur et le navigateur transmet son identifiant. Un jeton porteur est transmis à chaque requête et vérifié par le serveur.  
Le projet retient les sessions PHP pour une application web à vues serveur. [PHP, password_hash](https://www.php.net/manual/en/function.password-hash.php) · [OWASP, Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)

**Autorisation.** L’authentification établit l’identité et l’autorisation décide quelles actions cette identité peut effectuer.  
L’application contrôle le rôle et l’accès au dossier côté serveur à chaque requête.  
Les exports suivent les mêmes contrôles que les écrans. [OWASP, Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)

**Navigation.** Une route associe une méthode HTTP et un chemin à un traitement.  
Par exemple, la consultation de `/notes` affiche la liste et un envoi de formulaire déclenche la validation d’une saisie.  
Une URL inconnue reçoit une réponse 404 avec un retour vers un écran accessible. [FlightPHP](https://github.com/flightphp/core) · [MDN, 404 Not Found](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404)

**Listes.** Une pagination côté client suppose que toutes les lignes nécessaires au tri et au filtre ont déjà été chargées.  
La pagination côté serveur transmet uniquement la page demandée. SQLite applique les filtres et le tri avant `LIMIT` et `OFFSET`.  
Un identifiant unique comme dernier critère de tri stabilise l’ordre des lignes de même valeur. [SQLite, SELECT](https://www.sqlite.org/lang_select.html)

**Détail.** Le problème N+1 apparaît lorsqu’une requête charge une liste puis qu’une requête supplémentaire est exécutée pour chaque ligne.  
Les inscriptions s’affichent avec leurs étudiants et classes via une jointure SQL.  
Un identifiant absent sur une route autorisée conduit à une réponse 404. [SQLite, SELECT et jointures](https://www.sqlite.org/lang_select.html) · [MDN, 404 Not Found](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404)

**Formulaires.** La validation côté navigateur aide pendant la saisie, et le serveur vérifie systématiquement les valeurs soumises.  
Après un enregistrement réussi, une redirection 303 affiche le résultat en `GET` et évite qu’un rafraîchissement renvoie le formulaire.  
Pour les opérations sensibles aux répétitions, compléter ce parcours par une contrainte d’unicité ou un identifiant de soumission consommé une seule fois. [OWASP, Input Validation](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) · [MDN, 303 See Other](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/303)

**Suppression.** Une suppression logique conserve la ligne et nécessite de l’exclure des vues et calculs courants. La suppression définitive retire la ligne.  
Le socle prévoit une suppression définitive confirmée pour les dossiers sans dépendance.  
Les clés étrangères bloquent la suppression des éléments utilisés, par exemple une inscription associée à des notes. [SQLite, Foreign Key Support](https://www.sqlite.org/foreignkeys.html)

**Tableau de bord.** Les totaux des référentiels donnent l’état des données disponibles. Les effectifs par classe répondent au besoin de comparer les inscriptions sur une année.  
Un graphique en barres convient à cette comparaison entre catégories.  
Les libellés et un tableau de valeurs permettent de lire les mêmes effectifs avec ou sans graphique. [From Data to Viz](https://www.data-to-viz.com/) · [W3C, images complexes](https://www.w3.org/WAI/tutorials/images/complex/)

**Profil.** Une session ouverte peut subsister sur un poste partagé. Une modification sensible doit donc redemander le mot de passe actuel ou vérifier à nouveau l’identité.  
Le changement de mot de passe suit cette règle.  
Si une adresse électronique sert à l’authentification ou à la récupération, sa modification exige aussi une vérification de la nouvelle adresse. [OWASP, Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)

**Retour utilisateur.** Chaque écran de données prévoit un état rempli, vide, en attente et en erreur. Les formulaires confirment la réussite de l’action.  
Une erreur de saisie indique le champ, la règle et le moyen de corriger la valeur.  
Une erreur interne affiche un message compréhensible et conserve les détails techniques dans les journaux. [GOV.UK Design System, Error message](https://design-system.service.gov.uk/components/error-message/) · [OWASP, Error Handling](https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html)

### Design d’interface

**Comprendre l’utilisateur.** Un persona synthétise les besoins observés d’un groupe d’utilisateurs.  
Un parcours représente les étapes, objectifs et difficultés rencontrées dans une tâche.  
Le binôme peut documenter le parcours de saisie d’un enseignant et celui d’un étudiant qui consulte son relevé. [NN/g, Personas](https://www.nngroup.com/articles/persona/) · [NN/g, Journey Mapping 101](https://www.nngroup.com/articles/journey-mapping-101/)

**Structurer l’information.** Un tri par cartes invite les participants à regrouper des contenus selon leur logique et à proposer des intitulés.  
Faire trier des cartes comme « Notes », « Inscriptions » et « Relevés » permet de vérifier les regroupements du menu.  
Comparer ensuite les propositions avec les parcours et les droits des utilisateurs. [NN/g, Card Sorting](https://www.nngroup.com/articles/card-sorting-definition/)

**Identité visuelle.** La charte décrit la typographie, les couleurs, l’iconographie et les règles d’usage.  
Le projet prévoit un jeu de styles commun aux vues du personnel, à l’espace étudiant et aux relevés.  
La maquette documente aussi l’usage des couleurs de statut et les variantes d’impression. [GOV.UK Design System, Styles](https://design-system.service.gov.uk/styles/)

**Mise en forme.** Une grille aligne les champs et les tableaux, et une échelle d’espacement réutilisée rapproche les éléments associés.  
La hiérarchie typographique distingue titres, sous-titres, libellés et valeurs.  
Sur un écran étroit, les formulaires se lisent en colonne et les tableaux restent consultables. [GOV.UK Design System, Layout](https://design-system.service.gov.uk/styles/layout/) · [GOV.UK Design System, Spacing](https://design-system.service.gov.uk/styles/spacing/)

**Couleur et accessibilité.** WCAG 2.2 AA demande un contraste de 4,5:1 pour le texte courant et de 3:1 pour le grand texte.  
Les cibles interactives visent au moins 24 × 24 pixels CSS, sous réserve des exceptions prévues par le critère.  
Le statut d’admission combine un libellé et une couleur. [W3C, WCAG 2.2, critères 1.4.1, 1.4.3 et 2.5.8](https://www.w3.org/TR/WCAG22/)

**Composants cohérents.** Un design system rassemble styles, composants réutilisables et règles d’usage.  
Le binôme peut appliquer ses principes via les vues et le CSS partagés du dépôt.  
Les maquettes documentent le bouton principal, les champs, les tableaux et les messages. [GOV.UK Design System](https://design-system.service.gov.uk/)

**Retour visuel et états.** Dessiner les états repos, survol, focus, actif, sélectionné et désactivé selon le composant.  
Un formulaire prévoit aussi les états validation, erreur et succès. Une liste prévoit le chargement et l’absence de résultat.  
Les textes et le focus aident à comprendre l’état et à reprendre le parcours. [NN/g, Usability Heuristics](https://www.nngroup.com/articles/ten-usability-heuristics/) · [W3C, WCAG 2.2](https://www.w3.org/TR/WCAG22/)

**Prototyper et tester.** Un croquis papier, Figma ou un prototype HTML permettent de vérifier des parcours avant le développement complet.  
Pour le premier test, le binôme retient des maquettes simples à modifier et des participants proches des rôles ciblés.  
Donner une tâche réaliste sans guider les actions, observer les difficultés, puis réviser la maquette et retester. [NN/g, Usability Testing 101](https://www.nngroup.com/articles/usability-testing-101/)
