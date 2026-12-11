# TODO — Projet Gestion des Notes

**Stack** : FlightPHP (PHP) + SQLite (base `relevenote.db`)
**Équipe** : Princio · Iavo

---

## 1. Principe de répartition (pour rester indépendants)
- tout les fichier de base de donnee se trouve dans le dossier `scripts`
- **Le schéma SQL (`init.sql` + `migration.sql`) est le contrat commun.** Chacun code contre les tables, pas contre le code de l'autre.
- **Chaque personne a ses propres fichiers** (controllers, models, views, fichier de routes) → aucun conflit Git.
- **Aucun appel entre les modèles de l'un et de l'autre.** Si Iavo a besoin du nom d'un étudiant, il fait un `JOIN` SQL, il n'appelle pas `EtudiantModel`.
- **Chacun a son propre jeu de données de test** (`seed_princio.sql` / `seed_iavo.sql`) pour tester sans attendre l'autre.
- **chacun creer un fichier migration** : creer chacun `migration-XX-prenom.sql` si il y a des changement dans la base de donnees.
- **Branches Git** : `feature/princio-*` et `feature/iavo-*`, merge dans `dev` via pull request.
- **Verification Git** : a la fin on verifie le `dev` et le test avant de puller vers le `main`

| | Princio | Iavo |
|---|---|---|
| **Domaine** | Authentification, comptes (dont ENSEIGNANT), droits et référentiels de l’espace **administrateur** | Inscriptions, notes, calculs, relevés, classement, espace **étudiant** et formulaire d’ajout de notes **enseignant** |
| **Routes** | `/login` `/logout` `/utilisateurs` `/etudiants` `/classes` `/matieres` `/semestres` `/matieres-semestres` | `/inscriptions` `/notes` `/enseignant/notes/ajouter` `/moyennes` `/releves` `/classement` `/mon-espace` |
| **Fichier de routes** | `app/routes/princio.php` | `app/routes/iavo.php` |
| **Préfixe des fichiers** | `Auth*`, `Utilisateur*`, `Etudiant*`, `Classe*`, `Matiere*`, `Semestre*` | `Inscription*`, `Note*`, `Moyenne*`, `Releve*`, `Espace*` |

### Rôles : qui voit quoi

Les comptes ont trois rôles : **ADMIN**, **ENSEIGNANT** et **ETUDIANT**. Le visiteur est une personne sans session.

| Module | Visiteur | ETUDIANT | ENSEIGNANT | ADMIN |
|---|---|---|---|---|
| Connexion | ✅ | ✅ | ✅ | ✅ |
| Déconnexion | ❌ | ✅ | ✅ | ✅ |
| Profil personnel (identifiant de connexion et mot de passe) | ❌ | ✅ son compte | ❌ | ✅ son compte |
| Référentiels et comptes utilisateurs | ❌ | ❌ | ❌ | ✅ CRUD |
| Inscriptions | ❌ | ❌ | ❌ | ✅ CRUD |
| Gestion des notes (`/notes`) | ❌ | ❌ | ❌ | ✅ CRUD |
| Formulaire enseignant (`/enseignant/notes/ajouter`) | ❌ | ❌ | ✅ ajout uniquement | ❌ |
| Moyennes, relevés et classement collectifs | ❌ | ❌ | ❌ | ✅ lecture |
| Espace personnel (`/mon-espace`) | ❌ | ✅ ses résultats en lecture seule | ❌ | ❌ |

### Contrat d'authentification (à respecter par les deux)

Princio développe la connexion. Iavo n'a pas à l'attendre : il s'appuie seulement sur ce contrat.

- Après connexion, la session contient : `$_SESSION['user'] = ['id' => int, 'role' => 'ADMIN' | 'ENSEIGNANT' | 'ETUDIANT', 'id_etudiant' => int | null]`
- Helper `app/config/Auth.php` : `Auth::user()`, `Auth::requireLogin()`, `Auth::requireRole('ADMIN')`
- Chaque route vérifie le rôle **côté serveur** (cacher un bouton dans la vue ne suffit pas).
- En attendant la connexion de Princio, Iavo utilise un `dev_login.php` local (dans `.gitignore`) qui remplit la session à la main.

---

## 2. Règles de gestion

> **(schéma)** = déjà imposée par la base de données.
> **(à valider)** = proposée à partir du contexte, à confirmer avec l'énoncé / l'enseignant.

### Référentiels (Princio)

| Code | Règle |
|---|---|
| RG01 | Un étudiant a un **matricule unique** ; matricule, nom, prénom et date de naissance sont obligatoires. **(schéma)** |
| RG02 | Le libellé d'une **classe** est unique et obligatoire. **(schéma)** |
| RG03 | Le libellé d'une **matière** est unique et obligatoire. **(schéma)** |
| RG04 | Un **semestre** a un libellé et une année académique obligatoires. L'année académique suit le format `AAAA-AAAA` (9 caractères), ex. `2025-2026`. **(schéma)** |
| RG05 | Une matière ne peut être associée **qu'une seule fois** à un même semestre. **(schéma)** |
| RG06 | Le **coefficient** d'une matière dans un semestre est strictement supérieur à 0. **(schéma)** |
| RG07 | On ne peut pas supprimer un étudiant, une classe, une matière ou un semestre déjà utilisé (inscription, matière-semestre, note). **(schéma : clés étrangères)** |

### Opérations (Iavo)

| Code | Règle |
|---|---|
| RG08 | Une **inscription** relie un étudiant à une classe pour une année académique ; l'étudiant et la classe doivent exister. **(schéma)** |
| RG09 | Un étudiant ne peut avoir qu'**une seule inscription par année académique**. **(à valider)** |
| RG10 | Une **note** est comprise entre **0 et 20** (inclus). **(schéma)** |
| RG11 | Une note est rattachée à une **inscription** et à une **matière-semestre** existantes ; date et type d'évaluation obligatoires. **(schéma)** |
| RG12 | L'année académique de l'inscription doit être **la même que celle du semestre** de la note. **(à valider)** |
| RG13 | **Moyenne d'une matière** = moyenne des notes de l'étudiant dans cette matière-semestre. **(à valider : pondération éventuelle selon `type_evaluation`)** |
| RG14 | **Moyenne d'un semestre** = Σ (moyenne matière × coefficient) / Σ coefficients. **(à valider)** |
| RG15 | **Moyenne annuelle** = moyenne des moyennes de semestre de l'année. **(à valider)** |
| RG16 | Un étudiant est **admis** si sa moyenne ≥ 10 ; sinon ajourné. **(à valider)** |
| RG17 | Le **classement** se fait par moyenne décroissante au sein d'une classe et d'une année ; les ex æquo partagent le même rang. **(à valider)** |

### Rôles et accès (Princio pour l'authentification, chacun pour ses propres routes)

| Code | Règle |
|---|---|
| RG18 | Un compte a exactement un rôle parmi **ADMIN**, **ENSEIGNANT** et **ETUDIANT**. |
| RG19 | Le login d'un compte est unique. Le mot de passe est stocké **haché** (`password_hash`), jamais en clair. |
| RG20 | Un compte ETUDIANT est lié à **un seul étudiant**, et un étudiant a **au plus un compte**. Les comptes ADMIN et ENSEIGNANT ont un `id_etudiant` nul. |
| RG21 | Toutes les pages, sauf `/login`, demandent d'être connecté. Sinon, redirection vers `/login`. |
| RG22 | L'**administrateur** a accès à tous les modules : référentiels, comptes, inscriptions, notes, moyennes, relevés, classement. |
| RG23 | L’**étudiant** consulte ses propres notes, moyennes, relevé et rang en lecture seule. Sur son profil personnel, il peut modifier son identifiant de connexion ou son mot de passe après vérification de son mot de passe actuel. Les données du dossier scolaire relèvent de l’administration. |
| RG24 | L'étudiant ne voit jamais les données d'un autre étudiant : son identifiant vient de la **session**, jamais de l'URL ni d'un formulaire. |
| RG25 | Un étudiant qui ouvre une route d'administration, ou un relevé d'un autre étudiant, reçoit une erreur **403**. |
| RG26 | L'étudiant voit **son rang** et le nombre d'étudiants de sa classe, mais pas les notes ni les noms des autres. **(à valider)** |
| RG27 | Il doit toujours rester **au moins un administrateur** : le dernier compte ADMIN ne peut pas être supprimé. **(à valider)** |
| RG28 | L’enseignant peut uniquement créer une note unitaire. Son formulaire affiche les informations nécessaires au choix d’une inscription et d’une matière-semestre. Toute consultation des notes existantes, modification, suppression, saisie en lot ou action sur un autre module renvoie **403**. Les règles RG10 à RG12 s’appliquent à sa saisie. |

**À valider** — Limiter, si nécessaire, le choix des inscriptions et des matières-semestres aux affectations de chaque enseignant. Ces affectations ne figurent pas dans le schéma actuel.

---

## 3. Phase 0 — Mise en place (à faire en parallèle, ~1 séance)

Chaque tâche ne dépend de rien d'autre.

- [x] **Princio** — Créer le squelette FlightPHP : `composer init`, `composer require mikecao/flight`, `public/index.php`, `.htaccess`
- [x] **Princio** — Créer `app/config/config.php` (paramètres DB) et la connexion PDO SQLite partagée
- [x] **Princio** — Créer le layout commun des vues (`app/views/layout.php` : header, menu, footer) et le CSS de base
- [x] **Princio** — Définir la structure des dossiers : `app/controllers`, `app/models`, `app/views`, `app/routes`, et charger `routes/princio.php` + `routes/iavo.php` dans `index.php`
- [x] **Princio** — Écrire la migration d’authentification (table `utilisateur`, rôles et liens de comptes) (RG18 à RG20)
- [ ] **Princio** — Prévoir une migration SQLite qui ajoute ENSEIGNANT à la contrainte de rôle et conserve les comptes existants.
- [ ] **Princio** — Écrire `app/config/Auth.php` selon le contrat d'authentification (`user()`, `requireLogin()`, `requireRole()`) et le merger tôt dans `main`
- [x] **Iavo** — Vérifier la base SQLite avec `scripts/sqlit-init.sql` puis `scripts/sqlite-migration-iavo.sql`.
- [x] **Iavo** — Écrire `seed_iavo.sql` : jeu de données minimal (étudiants, classes, matières, semestres, matières-semestres avec coefficients et notes).
- [x] **Iavo** — Ajouter dans `seed_iavo.sql` 1 compte ADMIN et 2 comptes ETUDIANT liés à des étudiants du jeu de test (mots de passe hachés avec `password_hash`).
- [x] **Iavo** — Ajouter un compte ENSEIGNANT de démonstration au jeu de test.
- [ ] **Iavo** — Tester les sessions pour les trois rôles lors de l’intégration de la connexion.
- [ ] **Iavo** — Écrire le `README.md` : installation, lancement, convention de branches et de commits
- [ ] **Les deux** — Valider ensemble la liste des règles marquées *(à valider)* (RG04, RG09, RG12 à RG17, RG26, RG27) et le contrat d'authentification

> **Remarque sur `init.sql`** : les lignes `CREATE DATABASE` et `\c university;` ne fonctionnent que dans `psql`. À lancer en ligne de commande (`psql -U postgres -f init.sql`) et non via PDO.

---

## 4. Princio — Authentification, comptes et référentiels

### 4.0 Authentification et comptes (`/login`, `/logout`, `/utilisateurs`)
- [x] Page `/login` : formulaire, vérification avec `password_verify`, message d'erreur neutre (RG19)
- [x] Remplir `$_SESSION['user']` exactement comme dans le contrat, et appeler `session_regenerate_id()` à la connexion
- [x] `/logout` : détruire la session
- [x] Redirection après connexion : ADMIN vers le tableau de bord, ETUDIANT vers `/mon-espace`, ENSEIGNANT vers `/enseignant/notes/ajouter`. Afficher uniquement le lien de saisie et la déconnexion dans le menu enseignant. (les cibles Iavo renvoient 404 tant que la section 5 n'est pas faite)
- [x] Filtre `Flight::before('start', ...)` : toute route hors `/login` exige une connexion (RG21)
- [x] Pages d'erreur **403** (accès interdit) et **404** (RG25)
- [x] Gestion des comptes (ADMIN seulement) : lister, créer un compte ETUDIANT lié à un étudiant, créer un compte ADMIN ou ENSEIGNANT, réinitialiser un mot de passe, supprimer (RG18, RG20).
- [x] **Princio** — Ajouter `/profil` pour ADMIN et ETUDIANT. Utiliser l’identifiant du compte en session. Demander le mot de passe actuel pour changer le login ou le mot de passe, refuser un login déjà utilisé et hacher le nouveau mot de passe avant enregistrement. Refuser l’accès au rôle ENSEIGNANT.
- [x] Empêcher la suppression du dernier ADMIN (RG27)
- [x] Gérer les erreurs : login déjà pris (`23505`), étudiant déjà lié à un compte (RG20) — messages adaptés à SQLite
- [x] Compte administrateur initial : `scripts/sqlite-seeder.sql` (données de test, identifiant `admin`)
- [x] Protéger **tous** les CRUD des sections 4.1 à 4.5 avec `Auth::requireRole('ADMIN')` (RG22, RG25)

### 4.1 Étudiants (`/etudiants`)
- [x] Modèle `EtudiantModel` : lister, trouver par id, créer, modifier, supprimer
- [x] Contrôleur `EtudiantController` + vues : liste, fiche, formulaire création/modification
- [x] Validation : champs obligatoires, date de naissance valide et dans le passé (RG01)
- [x] Gérer l'erreur de **matricule déjà existant** avec un message clair (RG01, erreur PostgreSQL `23505`)
- [x] Gérer l'erreur de suppression d'un étudiant déjà inscrit (RG07, erreur `23503`)
- [x] Recherche par nom / prénom / matricule + pagination

### 4.2 Classes (`/classes`)
- [x] Modèle + contrôleur + vues CRUD
- [x] Libellé unique, message d'erreur clair (RG02)
- [x] Blocage de la suppression si la classe a des inscriptions (RG07)

### 4.3 Matières (`/matieres`)
- [x] Modèle + contrôleur + vues CRUD
- [x] Libellé unique, message d'erreur clair (RG03)
- [x] Blocage de la suppression si la matière est rattachée à un semestre (RG07)

### 4.4 Semestres (`/semestres`)
- [x] Modèle + contrôleur + vues CRUD
- [x] Validation du format `AAAA-AAAA` et de la cohérence des deux années (RG04)
- [x] Blocage de la suppression si le semestre a des matières associées (RG07)

### 4.5 Matières par semestre et coefficients (`/matieres-semestres`)
- [x] Modèle + contrôleur + vues : associer une matière à un semestre avec son coefficient
- [x] Empêcher le doublon matière/semestre (RG05)
- [x] Refuser un coefficient ≤ 0 (RG06)
- [x] Vue « maquette du semestre » : liste des matières d'un semestre avec la somme des coefficients
- [x] Blocage de la suppression si des notes existent déjà (RG07)

### 4.6 Finitions Princio
- [x] Page d'accueil / tableau de bord : nombre d'étudiants, de classes, de matières, de semestres
- [x] Import CSV des étudiants (avec rapport des lignes rejetées)
- [x] Écrire `seed_princio.sql` et tester chaque CRUD seul
- [x] Gestion uniforme des erreurs et des messages flash (succès / erreur)

---

## 5. Iavo — Opérations

> Iavo lit les tables référentielles **directement en SQL** (`SELECT` / `JOIN`) : il n'utilise aucune classe de Princio.
>
> **Droits** : `/inscriptions`, `/notes`, `/moyennes`, `/classement` et `/releves/:id_etudiant` sont réservés à l'**ADMIN** (`Auth::requireRole('ADMIN')`, RG22). `/mon-espace` est réservé à l'**ETUDIANT** (RG23).
> `/enseignant/notes/ajouter` est réservé à l’**ENSEIGNANT**, en GET pour le formulaire et en POST pour la création (RG28).

### 5.1 Inscriptions (`/inscriptions`)
- [x] Modèle `InscriptionModel` : lister (avec `JOIN` étudiant + classe), créer, modifier, supprimer
- [x] Contrôleur et vues : liste filtrable par classe et par année, formulaires de création et de modification, écran de confirmation de suppression
- [x] Listes déroulantes étudiants / classes alimentées par ses propres requêtes SQL (RG08)
- [x] Empêcher une 2e inscription du même étudiant sur la même année à la création et à la modification (RG09)
- [x] Blocage de la suppression d'une inscription ayant des notes

### 5.2 Saisie des notes (`/notes`)
- [ ] Modèle `NoteModel` : lister (avec `JOIN` complet), créer, modifier, supprimer
- [ ] Formulaire de saisie : choix de l'inscription, de la matière-semestre, note, date, type d'évaluation (RG11)
- [ ] Validation 0 ≤ note ≤ 20, y compris côté serveur (RG10)
- [ ] Vérifier la cohérence année inscription / année semestre (RG12)
- [ ] Saisie en lot : toutes les notes d'une classe pour une matière-semestre dans un seul tableau
- [ ] **Iavo** — Créer le formulaire enseignant dédié. Protéger l’affichage et l’enregistrement par `Auth::requireRole('ENSEIGNANT')`. Réutiliser la validation et l’insertion d’une note administrateur. Afficher un retour de succès ou d’erreur sans liste de notes.
- [ ] **Iavo** — Tester la création avec une saisie valide et une saisie invalide. Vérifier le refus des accès à la liste, à la modification, à la suppression, à la saisie en lot et aux autres modules. Vérifier qu’un étudiant ne peut pas envoyer le formulaire enseignant.
- [ ] Gérer les erreurs PostgreSQL (`23503` clé étrangère, `23514` contrainte CHECK) avec des messages lisibles

### 5.3 Calcul des moyennes (`/moyennes`)
- [x] Requête SQL de la moyenne par matière et par étudiant (RG13)
- [x] Requête SQL de la moyenne pondérée par semestre (RG14)
- [x] Requête SQL de la moyenne annuelle (RG15)
- [x] Gérer les cas limites : matière sans note, semestre sans matière, division par zéro
- [x] Tests : vérifier les résultats à la main sur 2 ou 3 étudiants du jeu de données

### 5.4 Résultats et relevé de notes (`/releves`)
- [x] Relevé semestriel individuel côté administrateur : notes par matière, coefficients, moyenne de chaque matière, moyenne du semestre
- [x] Décision admis / ajourné (RG16)
- [x] Relevé annuel d'un étudiant (tous les semestres de l'année)
- [x] Version imprimable des relevés semestriel et annuel, avec enregistrement en PDF depuis le navigateur

### 5.5 Classement (`/classement`)
- [x] Classement d'une classe pour un semestre et pour l'année, avec `RANK()` SQL (RG17)
- [x] Liste des admis et des ajournés
- [x] Export CSV du classement

### 5.6 Espace étudiant (`/mon-espace`, rôle ETUDIANT, lecture seule)
- [x] Protéger toutes les routes `/mon-espace/*` avec `Auth::requireRole('ETUDIANT')` (RG23)
- [x] Accueil `/mon-espace` : nom, classe, année académique, dernière moyenne
- [x] `/mon-espace/notes` : ses notes par semestre et par matière, avec date et type d'évaluation
- [x] `/mon-espace/releve` : son relevé, en réutilisant les requêtes du 5.4 avec l'`id_etudiant` pris dans la **session** (RG24)
- [x] `/mon-espace/rang` : son rang et le nombre d'étudiants de sa classe, sans les noms ni les notes des autres (RG26)
- [x] Aucune action de création, modification ou suppression dans ces pages (RG23)
- [x] Étudiant sans inscription ou sans note : afficher un message clair, pas une page vide
- [x] Test d'accès croisé : l'étudiant A essaie `/releves/<id de B>` et les routes admin, il doit obtenir **403** (RG24, RG25)

### 5.7 Finitions Iavo
- [ ] Étendre `seed_iavo.sql` avec assez de notes pour tester tous les calculs
- [ ] Tester chaque module avec son jeu de données en ADMIN, ETUDIANT et ENSEIGNANT selon la matrice des droits.

---

## 6. Phase finale — Intégration (ensemble)

- [ ] Merger les deux branches dans `dev`, résoudre les éventuels conflits de menu
- [ ] Ajouter dans le menu les liens des deux parties
- [ ] Supprimer `dev_login.php` ou le mettre dans le `gitinore` des tests : tout passe maintenant par le vrai `/login` de Princio
- [ ] Test de bout en bout en **ADMIN** : créer un étudiant → l'inscrire → créer son compte → saisir ses notes → consulter son relevé et le classement
- [ ] Test de bout en bout en **ETUDIANT** : se connecter avec le compte créé → voir ses notes, son relevé et son rang
- [ ] Test de bout en bout en **ENSEIGNANT** : créer le compte depuis l’administration, se connecter, ajouter une note et vérifier sa présence depuis l’espace administratif. Vérifier le refus des autres actions.
- [ ] Test des accès : visiteur non connecté, étudiant sur une route admin, étudiant sur les données d'un autre (RG21, RG24, RG25)
- [ ] Tester les règles de gestion une par une (RG01 à RG28) avec des données invalides
- [ ] Relecture du code, nettoyage, mise à jour du README
- [ ] Préparer la démonstration / la remise du projet

---

## 7. Définition de « terminé » pour une tâche

1. Le code est sur la branche personnelle, sans erreur PHP.
2. Les règles de gestion concernées sont testées avec une donnée valide **et** une donnée invalide.
3. Les erreurs de la base sont transformées en messages compréhensibles.
4. L'accès est testé pour chaque rôle selon la matrice des droits, y compris les refus **403**.
5. Une pull request est ouverte et relue par l'autre personne.

---

## 8. Niveau 3, partie 1 — Sécurité du compte et traçabilité

- [x] Mot de passe oublié — ajouter la demande et la saisie du nouveau mot de passe, envoyer un lien par e-mail simulé, utiliser un jeton haché qui expire et ne sert qu’une fois, limiter les demandes et présenter le même message pour toutes les adresses.
  - Le lien expire après 30 minutes. Un nouveau lien remplace le précédent. La limite est de 3 demandes par adresse e-mail et 10 par adresse IP sur 15 minutes.
  - Pour la démonstration, renseigner une adresse unique dans le profil du compte, se déconnecter et demander le lien. Ouvrir le chemin indiqué dans `data/courriels-reinitialisation.log` avec l’adresse du serveur local. Le fichier se trouve à côté de la base SQLite utilisée.
  - Recette HTTP sur une base SQLite temporaire. Réinitialisation, connexion avec le nouveau mot de passe, refus de l’ancien, jeton expiré ou réutilisé, confirmation différente, jeton CSRF invalide, message identique et limites de demandes vérifiés.
- [x] Vérification de l’e-mail — envoyer et permettre de renvoyer un lien de confirmation, limiter les accès avant vérification et conserver l’ancienne adresse jusqu’à la confirmation de la nouvelle.
  - Recette HTTP du 11 décembre 2026 après intégration. Invitation, blocage avant confirmation, renvoi, usage unique, changement d’adresse et réinitialisation sur la nouvelle adresse vérifiée.
- [x] Journal des actions sensibles — enregistrer les échecs de connexion, les suppressions et les changements de rôle. Afficher une liste paginée et filtrable sous `/admin/journal`, réservée à l’administration.
  - Recette HTTP du 11 décembre 2026 sur SQLite temporaire. Échecs connus et inconnus, archivage, suppressions définitives, refus de suppression avec données liées et changements de rôle validés.
  - Filtres par action, compte et date, pagination et refus HTTP 403 pour les comptes étudiant et enseignant vérifiés.
- [ ] Historique des statuts des inscriptions — conserver chaque transition avec les deux statuts, l’auteur et la date, puis afficher cet historique dans le détail de l’inscription. Les transitions sont déjà contrôlées côté serveur.
- [ ] Tests de sécurité — vérifier l’expiration et l’usage unique du jeton, le traitement identique des adresses, la limitation des demandes et les refus d’accès.
- [ ] Jalon de la partie 1 — compléter le rapport, les scripts SQLite et le README, puis préparer la démonstration et relever le commit de remise.
