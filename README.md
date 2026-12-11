# Cahier des charges — Application de gestion des notes

**ITUniversity · Décembre 2026 · Travail en binôme**  
**Équipe** — Princio et Iavo  
**Statut** — Version de travail soumise à validation

### Lancement local

Installer PHP 8.1 ou supérieur avec PDO SQLite et Mbstring, Composer et l’utilitaire `sqlite3`. À la racine du dépôt, exécuter `composer install`. Si `app/config/config.php` est absent, copier `app/config/config_sample.php` vers ce chemin.

Préparer une base de démonstration neuve et lancer le serveur. Exemple PowerShell depuis la racine du dépôt.

```powershell
sqlite3 -bail data/demo-scolaris.db ".read scripts/sqlit-init.sql" ".read scripts/migrations/sqlite-migration-iavo.sql" ".read scripts/seeds/seed_iavo.sql" ".read scripts/seeds/emails-demo.sql"
$env:DB_PATH = 'data/demo-scolaris.db'
php -S localhost:8000 -t public
```

Ouvrir [Scolaris](http://localhost:8000). Les comptes fictifs utilisent les adresses `iavo_admin@scolaris.test`, `iavo_enseignant@scolaris.test`, `iavo_etudiant1@scolaris.test` et `iavo_etudiant2@scolaris.test`. Leur mot de passe commun figure dans [le journal de test](suivi-iavo.txt). Pour retrouver la base habituelle après la démonstration, arrêter le serveur et exécuter `Remove-Item Env:DB_PATH`.

Au premier accès à une base existante, Scolaris complète le schéma si nécessaire. La table `utilisateur` contient le nom d’utilisateur dans `nom_utilisateur`, l’adresse dans `email` et son état de vérification dans `email_verified_at`. La table `note` conserve la date d’archivage et le coefficient saisi. La table `inscription` conserve le statut courant et `historique_inscription` enregistre les changements à partir de sa création.

### Démonstration du niveau 3, partie 1

Pour vérifier une adresse de démonstration, se connecter et demander le lien de vérification. Dans `app/log/email-verification.log`, copier la valeur `lien` de la dernière entrée qui correspond à l’adresse et la coller après `http://localhost:8000` dans le navigateur. Cliquer sur **Confirmer l’adresse e-mail**. Le lien expire après 24 heures et ne fonctionne qu’une fois. L’adresse vérifiée reste active jusqu’à la confirmation de sa remplaçante.

Pour tester **Mot de passe oublié**, se déconnecter et demander un lien avec l’adresse vérifiée. Ouvrir le chemin écrit à la fin de la ligne correspondante dans `courriels-reinitialisation.log`, à côté de la base SQLite, en le faisant précéder de `http://localhost:8000`. Le fichier se trouve dans `data/` pour la base de démonstration ci-dessus. Le lien expire après 30 minutes et ne fonctionne qu’une fois. Saisir le nouveau mot de passe puis se reconnecter avec celui-ci. Les demandes sont limitées à 3 par adresse et 10 par IP sur 15 minutes.

Les deux envois sont simulés en local. Les fichiers de courriels simulés contiennent des liens temporaires et restent hors des fichiers à remettre.

Avec un compte administrateur vérifié, ouvrir **Journal des actions** (`/admin/journal`) pour consulter les échecs de connexion, les archivages, les suppressions définitives et les changements de rôle. La liste affiche 25 événements par page et se filtre par action, compte et date. Les changements de rôle se font depuis **Comptes et rôles**.

Dans **Inscriptions**, créer un brouillon et passer son statut à **Validée**. Ouvrir ensuite son détail pour vérifier les événements dans l’ordre, avec la date, l’auteur et les deux statuts. La clôture d’une inscription notée enregistre aussi la moyenne annuelle du moment.

Documents de rendu. [Avancement du niveau 2](Flightphp-Avancement-20261208.md) · [Avancement du niveau 3, partie 1](Avancement_binome_niveau3_partie1.md) · [Charte](CHARTE.md) · [Note de recherche](NOTE-RECHERCHE.md)

## 1. Contexte et objectif

Le service de scolarité d’un établissement souhaite centraliser les dossiers étudiants, les inscriptions et les notes dans une application web. L’administrateur gère les dossiers et les résultats. L’enseignant dispose d’un formulaire lui permettant uniquement d’ajouter des notes. Chaque étudiant consulte ses propres notes, moyennes, relevés et rang depuis un espace personnel.

Une même saisie doit alimenter les moyennes, les relevés et le classement. La recette vérifiera la cohérence des résultats à partir d’un jeu de démonstration dont les résultats attendus auront été calculés à la main.

## 2. Organisation et consignes

| Membre | Responsabilités principales |
|---|---|
| Princio | Authentification, comptes, référentiels, tableau de bord, import des étudiants et mise en page commune. Ajouter le rôle ENSEIGNANT au schéma et à la gestion des comptes. Configurer sa session, sa redirection et son menu. |
| Iavo | Inscriptions, notes, moyennes, relevés, classement, espace étudiant, exports et guide de lancement. Développer le formulaire enseignant et l’autorisation serveur de ses routes. Réutiliser la logique d’ajout des notes et préparer le compte enseignant de démonstration. |
| Binôme | Recherche, maquettes, validation des règles, modèle de données, intégration, recette et démonstration. Tester la création du compte enseignant, la saisie d’une note et le refus de ses autres actions. |

Le binôme partage le schéma SQLite, relit les modifications dans Git et teste ensemble le parcours complet avant la démonstration.

### Choix techniques

- **PHP, FlightPHP et Composer.** Le squelette du dépôt fournit le routage et la structure de l’application. Composer permet à chaque membre d’installer les mêmes dépendances. Dépôt officiel FlightPHP Skeleton
- **PDO et SQLite.** La connexion SQLite est déjà configurée dans `app/config/services.php` et le dépôt fournit un script SQLite. Une base embarquée facilite l’installation locale et la démonstration. La connexion doit activer les clés étrangères et utiliser des requêtes préparées pour les valeurs saisies. PDO · SQLite Foreign Key Support

## 3. Rôles et droits

Le visiteur est une personne sans session. L’étudiant consulte ses résultats. L’enseignant saisit des notes. L’administrateur gère les référentiels, les inscriptions, les résultats et les comptes.

| Écran ou action | Visiteur | Étudiant | Enseignant | Administrateur |
|---|---|---|---|---|
| Connexion et activation de compte étudiant | Oui | Après déconnexion | Après déconnexion | Après déconnexion |
| Déconnexion | — | Oui | Oui | Oui |
| Profil personnel | — | Nom affiché, adresse e-mail et mot de passe | — | Nom affiché, adresse e-mail et mot de passe |
| Étudiants, classes, matières, semestres, coefficients et inscriptions | — | — | — | Création, lecture, modification, suppression |
| Ajout d’une note unitaire | — | — | Oui, pour ses matières-semestres | Oui, via la gestion des notes |
| Liste des notes, modification, suppression et saisie en lot | — | — | — | Oui |
| Tableau de bord, moyennes, relevés et classements collectifs | — | — | — | Lecture et exports autorisés |
| Notes, moyennes, relevé et rang personnels | — | Lecture de ses données | — | — |
| Gestion des comptes et attribution des rôles | — | — | — | Oui |

Le serveur vérifie le rôle pour chaque action. Une requête sans session vers un écran protégé redirige vers la connexion. Un utilisateur connecté qui tente une action interdite reçoit une réponse HTTP 403. L’identifiant de l’étudiant dans son espace personnel provient de la session. Une route inexistante ou une ressource absente sur une route autorisée renvoie une réponse HTTP 404.

## 4. Fonctionnalités attendues

### Comptes et navigation

- **Authentification.** Connexion (`/login`), déconnexion (`/logout`), création et réinitialisation des comptes par l’administrateur. La déconnexion est une action POST protégée par CSRF. Les échecs de connexion sont limités à cinq par couple adresse IP/identifiant et vingt par adresse IP sur une fenêtre de quinze minutes. Pour couvrir l’inscription demandée par le modèle, proposer l’activation d’un compte étudiant à partir d’une invitation à usage unique liée à un dossier existant. L’administrateur crée les comptes du personnel.
- **Autorisation.** Appliquer la matrice de droits à chaque écran, formulaire, export et accès à un dossier. Régénérer l’identifiant de session à la connexion puis orienter chaque utilisateur vers son espace.
- **Navigation.** Afficher un menu adapté au rôle et une adresse par écran. Prévoir des pages 403 et 404 avec un retour vers un écran accessible.
- **Profil et paramètres.** Sur `/profil`, l’étudiant et l’administrateur peuvent modifier leur nom affiché, leur adresse e-mail et leur mot de passe. Le serveur identifie le compte depuis la session, vérifie le mot de passe actuel et stocke le nouveau mot de passe sous forme de hachage. Le changement d’adresse prend effet après confirmation du lien. Tout rôle disposant d’une adresse vérifiée peut utiliser « Mot de passe oublié ». Les informations du dossier scolaire se modifient dans les référentiels.

### Gestion de la scolarité

- **Listes.** Afficher les étudiants, classes, matières, semestres, inscriptions et notes. Prévoir tri et pagination côté serveur pour les listes principales. Rechercher un étudiant par nom, prénom ou matricule. Filtrer les inscriptions par classe et année académique, et les notes par classe, semestre ou matière. Les listes de notes et d’inscriptions sont paginées côté serveur, à raison de 25 éléments par page, et leurs filtres restent dans l’URL.
- **Détail.** Afficher la fiche étudiant avec ses inscriptions. Le détail administratif d’une inscription présente l’historique chronologique de ses statuts, l’utilisateur responsable et une copie de la moyenne annuelle à chaque événement. Afficher la maquette du semestre avec matières, coefficients et somme des coefficients. Afficher le détail d’un relevé avec notes et moyennes.
- **Formulaires.** Permettre la création et la modification des référentiels, inscriptions et notes selon le rôle. Prévoir la saisie en lot des notes d’une classe pour une matière-semestre et l’import CSV des étudiants avec rapport des lignes rejetées. Valider chaque saisie côté serveur.
- **Suppression.** Demander confirmation en nommant l’élément concerné. Refuser les suppressions incompatibles avec les relations existantes et indiquer la dépendance qui bloque l’action.

### Notes et résultats

- **Saisie enseignant.** L’enseignant choisit une matière-semestre qui lui est attribuée, un étudiant inscrit, une date et un type d’évaluation, puis saisit une note. Le serveur vérifie l’affectation du compte connecté avant chaque enregistrement.
- **Moyennes, relevés et classements.** Calculer les moyennes de matière, de semestre et d’année. Produire un relevé individuel semestriel et annuel imprimable en PDF. Afficher le classement semestriel ou annuel par classe, les listes des admis et ajournés et l’export CSV du classement.
- **Espace étudiant.** Présenter le nom, la classe, l’année et la dernière moyenne. Donner accès aux notes par matière et semestre, avec date et type d’évaluation, au relevé et au rang personnel. L’accès aux résultats est en lecture seule.

### Tableau de bord et messages

- **Tableau de bord.** Afficher les totaux d’étudiants, classes, matières et semestres. Ajouter un graphique en barres des effectifs par classe pour l’année sélectionnée, calculés sur les inscriptions.
- **Retour utilisateur.** Afficher les états chargement, succès, erreur et liste vide. Signaler explicitement une absence d’inscription ou de notes. Fournir des erreurs de saisie par champ et des messages compréhensibles en cas de conflit de données.

Les notes sont comprises entre 0 et 20. Le calcul proposé pondère les moyennes des matières selon leur coefficient. Le seuil d’admission, les arrondis et le traitement des notes manquantes restent à valider. Les règles détaillées figurent en annexe.

## 5. Données

Une inscription rattache un étudiant à une classe pour une année. Chaque note correspond à une inscription et à une matière enseignée pendant un semestre. L’administrateur attribue les matières-semestres aux enseignants. Le dictionnaire des données figure en annexe.

### Schéma relationnel de la base

**Lecture du schéma.** PK désigne la clé primaire, FK une clé étrangère et UK un champ unique. Les tables présentent leurs champs principaux. Une invitation à la fois peut être délivrée à un dossier étudiant.

Les termes entre parenthèses indiquent les équivalents proposés dans le sujet.

```mermaid
erDiagram
    ETUDIANT["ETUDIANT (Client)"] {
        INTEGER id_etudiant PK
        TEXT matricule UK
    }
    CLASSE["CLASSE (Stock)"] {
        INTEGER id_classe PK
        TEXT libelle UK
    }
    MATIERE["MATIERE (Produit)"] {
        INTEGER id_matiere PK
        TEXT libelle UK
    }
    SEMESTRE["SEMESTRE (Catégorie)"] {
        INTEGER id_semestre PK
        TEXT annee_academique
    }
    ENSEIGNANT {
        INTEGER id_enseignant PK
        TEXT nom
        TEXT prenom
    }
    INSCRIPTION["INSCRIPTION (Commande)"] {
        INTEGER id_inscription PK
        INTEGER id_etudiant FK
        INTEGER id_classe FK
        TEXT anne_academique
        TEXT statut
    }
    HISTORIQUE_INSCRIPTION {
        INTEGER id_historique PK
        INTEGER id_inscription FK
        INTEGER id_utilisateur FK
        TEXT ancien_statut
        TEXT nouveau_statut
        REAL moyenne
        TEXT date_changement
    }
    MATIERE_SEMESTRE["MATIERE_SEMESTRE (Produit rattaché à une catégorie)"] {
        INTEGER id_matiere_semestre PK
        INTEGER id_matiere FK
        INTEGER id_semestre FK
        INTEGER id_enseignant FK
        DECIMAL coefficient
    }
    NOTE["NOTE (Ligne de commande)"] {
        INTEGER id_note PK
        INTEGER id_inscription FK
        INTEGER id_matiere_semestre FK
        DECIMAL note
        DECIMAL coefficient_saisi
        TEXT deleted_at
    }
    UTILISATEUR {
        INTEGER id_utilisateur PK
        INTEGER id_etudiant FK
        INTEGER id_enseignant FK
        TEXT role
        TEXT nom_affiche
        TEXT email
        TEXT email_verified_at
        TEXT pending_email
    }
    INVITATION_COMPTE {
        INTEGER id_etudiant PK, FK
        TEXT empreinte UK
        INTEGER expire_a
    }
    ETUDIANT ||--o{ INSCRIPTION : possède
    CLASSE ||--o{ INSCRIPTION : accueille
    INSCRIPTION ||--o{ HISTORIQUE_INSCRIPTION : historise
    UTILISATEUR o|--o{ HISTORIQUE_INSCRIPTION : effectue
    MATIERE ||--o{ MATIERE_SEMESTRE : figure_dans
    SEMESTRE ||--o{ MATIERE_SEMESTRE : contient
    INSCRIPTION ||--o{ NOTE : reçoit
    MATIERE_SEMESTRE ||--o{ NOTE : concerne
    ENSEIGNANT o|--o{ MATIERE_SEMESTRE : enseigne
    ENSEIGNANT o|--o| UTILISATEUR : compte
    ETUDIANT o|--o| UTILISATEUR : compte
    ETUDIANT ||--o| INVITATION_COMPTE : peut_recevoir
```

**Moyenne pondérée (calcul du total)** — Les notes et les coefficients servent à calculer les moyennes utilisées dans les relevés et les classements.

La moyenne inscrite dans `historique_inscription` est une copie de la moyenne annuelle calculée à cet instant; elle ne remplace pas le calcul courant fondé sur les notes.

**Effectifs par classe (tableau de bord)** — Le graphique compare les inscriptions validées et clôturées pour l’année sélectionnée. Le tableau affiche aussi les évaluations du jour, le volume par mois et les dossiers en attente de note.

**Places disponibles dans une classe (stock)** — Proposition à implémenter. Pour chaque année académique, le nombre de places restantes correspond à la capacité maximale de la classe moins le nombre d’étudiants inscrits.

L’intégration doit achever les migrations SQLite, notamment les contraintes liées aux rôles, et vérifier leur exécution sur une base de démonstration.

## 6. Design d’interface

| Besoin | Application au projet |
|---|---|
| Comprendre l’utilisateur | Maquetter le parcours administratif de l’inscription au relevé, la saisie d’une note par l’enseignant et la consultation de la dernière moyenne par l’étudiant. |
| Structurer l’information | Regrouper le menu administratif autour des référentiels, de la scolarité et des résultats. Rendre Notes, Relevé et Rang directement accessibles à l’étudiant. Le menu enseignant comporte « Ajouter une note » et « Se déconnecter ». |
| Identité et mise en forme | Définir typographie, couleurs, espacements et présentation des tableaux et formulaires. Prévoir une grille adaptable et un relevé adapté à l’impression. |
| Accessibilité | Viser WCAG 2.2 AA pour les écrans du projet. Assurer la navigation au clavier, un focus visible et des libellés associés aux champs. Associer les couleurs des résultats aux libellés « Admis » et « Ajourné ». |
| Composants et états | Réutiliser les mêmes tableaux, champs, boutons, alertes et confirmations. Maquetter les états vides, chargement, erreur, succès, désactivation et focus. |
| Prototype et test | Préparer les maquettes de connexion, liste étudiants, fiche, saisie des notes, tableau de bord et relevé. Observer des utilisateurs représentatifs sur des tâches réalistes puis corriger les problèmes observés. |

## 7. Niveaux de réalisation

| Niveau | Contenu |
|---|---|
| 1 — Socle | Activation et connexion, rôles, comptes, gestion des étudiants avec liste, fiche, création, modification et suppression confirmée. |
| 2 — Complet | Référentiels, inscriptions, notes unitaires et en lot pour l’administration, formulaire d’ajout enseignant, moyennes, décisions, relevés PDF, classements CSV, espace étudiant, import CSV, tri, recherche, filtres, profil et tableau de bord avec graphique. |
| 3 — Avancé, partie 1 | Mot de passe oublié, vérification de l’adresse e-mail, journal des actions sensibles, historique des statuts d’inscription et tests de sécurité. |

## 8. Recette

### Scénarios de recette

| Scénario de recette | Résultat attendu |
|---|---|
| Modifier son profil en tant qu’étudiant ou administrateur | Avec le mot de passe actuel correct, le changement s’applique au compte connecté. Un mot de passe actuel incorrect ou un identifiant déjà utilisé entraîne un refus sans modification du compte. L’enseignant reçoit une réponse 403 sur `/profil`. Les résultats scolaires restent en lecture seule pour l’étudiant. |
| Créer un dossier étudiant et activer un compte invité | Le compte ouvre le dossier prévu. Une invitation consommée ne peut pas être réutilisée. |
| Inscrire l’étudiant, saisir ses notes et filtrer la liste | La classe et l’année attendues apparaissent. Une note à 0 ou 20 est acceptée. Une valeur hors barème est rejetée. |
| Consulter moyennes, relevés et classements | Les valeurs correspondent aux calculs manuels. Les ex æquo partagent le rang suivant les règles validées. Le relevé est imprimable en PDF et le classement exportable en CSV. |
| Ajouter une note en tant qu’enseignant | Un compte créé par l’administrateur accède au formulaire enseignant. Une note valide apparaît dans la liste administrative. Une saisie dans une matière-semestre non attribuée est refusée. Une note invalide est rejetée avec un message de saisie. |
| Vérifier les accès | Le visiteur est redirigé vers la connexion. L’étudiant ne consulte que ses résultats et reçoit une réponse 403 sur les routes de gestion, le relevé administratif d’un autre étudiant et le formulaire enseignant. L’enseignant reçoit une réponse 403 s’il tente d’ouvrir la liste des notes, de modifier ou supprimer une note, de saisir en lot ou d’accéder à un autre module. |
| Supprimer un dossier sans lien puis un dossier inscrit | Le premier n’est supprimé qu’après confirmation. La deuxième suppression est refusée et expliquée. |
| Consulter le tableau de bord et les états vides | Les totaux et le graphique correspondent aux données filtrées. Un étudiant sans inscription ou sans note reçoit un message explicite. |

### Démonstration

1. Créer un dossier étudiant et l’inscrire dans une classe.
2. Attribuer une matière-semestre à un enseignant et saisir une note avec son compte.
3. Vérifier le refus d’une saisie dans une autre matière.
4. Activer le compte étudiant selon la procédure retenue et consulter le relevé.
5. Filtrer la liste administrative, supprimer un dossier sans inscription après confirmation et consulter le tableau de bord.

