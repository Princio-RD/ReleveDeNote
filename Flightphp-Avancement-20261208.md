# Suivi d'avancement du binôme : niveau 2 

**Dernière mise à jour** — 8 décembre 2026

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Princio-RD |
| ETU 1 (numéro étudiant du membre 1) |  4239 |
| Membre 2 (user git) | razafindrazakaiavo-pixel |
| ETU 2 (numéro étudiant du membre 2) | 4384 |
| Contexte choisi (gargote, papeterie, autre) | Autre — gestion de la scolarité et des relevés de notes |
| Nom du projet | University — Relevé de notes |
| Adresse du dépôt Git | https://github.com/Princio-RD/ReleveDeNote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [ ] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite de test se recrée à partir des scripts du projet
- [ ] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Le client correspond au dossier étudiant. Connexion et déconnexion présentes. Inscription autonome à valider. La base de test utilise `scripts/sqlit-init.sql`, `scripts/sqlite-migration-iavo.sql` et `scripts/seed_iavo.sql`. Compléter les consignes de lancement dans le README. Sur le poste testé, la commande disponible est `php -S localhost:8000 -t public` depuis la racine du dépôt, puis ouvrir `http://localhost:8000/login`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminer | — |
| 2 | Commandes et lignes de commande | Terminer | — |
| 3 | Tri, recherche et filtres | Terminer | — |
| 4 | Formulaires complets | Terminer | — |
| 5 | Suppression logique et suppression définitive | Terminer | — |
| 6 | Tableau de bord | Terminer | — |
| 7 | Profil et paramètres | Terminer | — |
| 8 | Navigation et retours à l'utilisateur | Terminer | — |
| 9 | Design finalisé | Terminer | — |
| 10 | Jalon final et démonstration | Terminer | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | — | ETU 1 · Tables semestre, matiere et matiere_semestre. |
| Liste des produits avec leur catégorie | [x] | — | ETU 1 · Liste des matières par semestre avec coefficients. |
| Détail d'un produit | [ ] | — | Fiche dédiée à confirmer. Les données sont visibles dans la liste. |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | — | ETU 1 · Création et modification des matières et de leur association au semestre. Le coefficient positif remplace la donnée quantitative du sujet. |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | — | Gestion du référentiel par ADMIN. Étudiant en lecture sur ses propres résultats. |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

La table `matiere_semestre` relie la matière au semestre par clés étrangères. Le couple est unique et le coefficient strictement positif. Une matière peut revenir avec un coefficient différent dans un autre semestre.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 7 déc. 2026 | ETU 2 · Une inscription relie un étudiant à une classe et une année. Une note relie cette inscription à une matière-semestre. |
| Création d'une commande avec plusieurs lignes | [x] | 7 déc. 2026 | ETU 2 · Saisie en lot de plusieurs notes pour une classe et une matière-semestre. |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | — | Le calcul utilise le coefficient actuel. La note ne conserve pas de copie historique. |
| Total de la commande recalculé à chaque modification des lignes | [x] | 8 déc. 2026 | ETU 2 · Les moyennes sont recalculées à la consultation depuis les notes et coefficients. |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ] | — | Admis, ajourné et en attente sont des résultats calculés. Le cycle de validation et d’annulation reste à définir. |
| Liste et détail d'une commande avec le client et les lignes | [x] | 8 déc. 2026 | ETU 2 · Liste des inscriptions et relevé individuel avec les notes. |
| Un utilisateur ne modifie que ses propres commandes | [ ] | — | L’étudiant lit ses résultats. L’enseignant ajoute des notes uniquement dans les matières-semestres attribuées. Les corrections relèvent de l’administrateur. |
| Annulation d'une commande par le gestionnaire | [ ] | — | La suppression de note est confirmée. L’annulation par statut reste ouverte. |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

La moyenne d’une matière est la moyenne de ses notes.\
La moyenne d’un semestre pondère les moyennes disponibles par leurs coefficients, puis la moyenne annuelle agrège les semestres disponibles.\
Le modèle lit le coefficient actuel. Une copie historique serait nécessaire pour figer le calcul.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Sur SQLite, un identifiant ajouté à l’URL ne donne pas accès aux résultats d’un autre étudiant. Une tentative d’accès à son relevé administratif renvoie 403. L’enseignant ne peut pas saisir une note hors affectation.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | — | Ordre SQL fixe présent. Tri interactif par colonne à vérifier. |
| Recherche textuelle avec délai de déclenchement | [ ] | — | Recherche par nom, prénom ou matricule disponible. Délai de déclenchement à vérifier. |
| Filtres (statut, date, catégorie) | [x] | — | Classe et année pour les inscriptions. Classe, semestre et matière pour les notes. |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [ ] | — | Filtres et recherche transmis en GET. Tri interactif à vérifier. |
| Message clair quand aucun résultat ne correspond | [x] | — | Messages de liste vide dans les inscriptions, les notes et le classement. |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire transmet la classe et l’année par GET.\
Le contrôleur valide les paramètres et les transmet au modèle.\
SQLite applique les filtres avec une requête préparée et renvoie la page de résultats.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** À réaliser avec mesure du nombre de lignes et du temps. Les tests documentés utilisent le jeu de démonstration.

---

## Étape 4 : Formulaires complets

- [ ] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Saisie d’une note | Barème de 0 à 20, date valide, type obligatoire et année cohérente. | « La note doit être comprise entre 0 et 20. » |
| Inscription scolaire | Étudiant et classe existants, année académique valide et unicité du couple étudiant–année. | « Cet étudiant est déjà inscrit pour cette année académique. » |
| Saisie enseignant | Rôle enseignant, matière-semestre attribuée et étudiant inscrit pour l’année choisie. | « Choisissez une matière-semestre attribuée à votre compte. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l’administrateur pour les inscriptions et les notes
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La clé étrangère bloque la suppression d’une inscription qui possède des notes. Le formulaire explique le refus. La suppression définitive demande confirmation. L’archivage par `deleted_at` reste ouvert.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | — | Équivalent proposé : inscriptions ou évaluations du jour. Indicateur dédié à faire. |
| Chiffre d'affaires | [ ] | — | Totaux d’étudiants, classes, matières et semestres affichés. L’équivalence avec cet indicateur est à valider. |
| Commandes en attente | [ ] | — | Équivalent proposé : inscriptions sans note. Indicateur dédié à faire. |
| Choix de la période | [x] | — | Sélection de l’année académique. |
| Graphique d'évolution adapté à la donnée | [ ] | — | Comparaison des effectifs par classe disponible. Graphique d’évolution dans le temps à vérifier ou adapter. |
| Totaux identiques à ceux des listes | [ ] | — | Comparer les totaux aux listes pendant la démonstration. |

**Type de graphique choisi et justification :** Barres d’effectifs par classe pour comparer les tailles de classe sur l’année choisie.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT c.libelle, COUNT(i.id_inscription) AS effectif
FROM classe c
LEFT JOIN inscription i ON i.id_classe = c.id_classe
  AND i.anne_academique = :annee
GROUP BY c.id_classe, c.libelle
HAVING COUNT(i.id_inscription) > 0
ORDER BY c.libelle;
```

---

## Étape 7 : Profil et paramètres

- [ ] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Le profil modifie le login et le mot de passe après vérification de l’ancien. Le contrôleur utilise le compte de la session et ne traite aucun champ rôle. Le test d’une requête contenant un rôle reste à consigner.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Accueil public vérifié le 8 décembre 2026.** La route `/` présente Scolaris sans connexion. Les entrées Accueil, Présentation, Les espaces, Fonctionnalités et Aide mènent à des sections publiques. Le bouton « Se connecter » mène à `/login`. Les vérifications de routage ont confirmé le tableau de bord pour ADMIN et l’accès protégé aux inscriptions.

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Les écrans des trois rôles ont été vérifiés avec les données SQLite de test. Chrome en mode sans fenêtre a produit des relevés PDF semestriel et annuel lisibles, avec une page chacun et sans coupe. Les colonnes sont serrées par endroits. Le dialogue interactif d’impression et les essais de retour et de rafraîchissement restent à vérifier.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée à consigner)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :** La page visiteur reprend la maquette plein écran avec le campus, le lettrage Scolaris et le bouton doré. Le fond WebP a été affiné et le menu s’adapte aux écrans étroits. Les liens et leurs cibles ont été vérifiés dans le HTML. La vérification réelle sur téléphone et le test extérieur restent à organiser.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses (à joindre à la remise)

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un dossier étudiant avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Inscrire l’étudiant, puis saisir un lot comportant au moins deux notes pour une classe et une matière-semestre
- [ ] Filtrer la liste des inscriptions par classe et année, puis ouvrir un relevé. Vérifier le tri disponible pendant l’essai.
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : https://github.com/Princio-RD/ReleveDeNote/commit/3d5a6b3a440df24b121b8aa013c7786674aee102**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 à 4 | Codex | Équivalences, développement des inscriptions et notes, validations et tests. | Exécutions sur SQLite de test et vérification des accès. | Logique de saisie dans les contrôleurs et transaction pour la saisie en lot. |
| 6 à 10 | Codex | Moyennes, relevés, classements, espace étudiant et vérification du rendu. | Calculs manuels, tests des trois rôles et suivi dans `suivi-iavo.txt`. | Gestion des notes manquantes, des ex æquo et de l’identité de session. |
| 8 et 9 | Codex et ImageGen | Maquette et image du campus, accueil visiteur et menus publics. | Rendu HTML, correspondance des ancres, lien de connexion et affichage selon le rôle. | Textes et navigation intégrés en HTML, fond WebP plus net et menu adapté aux écrans étroits. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le calcul des moyennes passait les tests SQLite, mais l’écran Moyennes affichait encore une page d’attente. Le test du rendu de la route a révélé l’écart. L’écran a été remplacé par une vue qui affiche les moyennes par matière, semestre et année. Les résultats annuels de 14,50/20 et 8,50/20 ont été vérifiés sur SQLite.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La route oriente la requête. Le contrôleur valide les droits et la saisie. Le modèle interroge la base. La vue présente le résultat.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 7 décembre 2026 | Non relevée | Base de test, inscriptions et notes. | Moyennes, relevés et classement. | Intégration de la connexion en cours à cette étape. |
| 8 décembre 2026 | Non relevée | Moyennes, relevés, classement CSV, espace étudiant, contrôle du rendu d’impression et accueil public. | Scénario de démonstration, documentation et tests restants. | Équivalences du sujet à valider. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Connexion, comptes, profil, référentiels scolaires et tableau de bord. |
| Membre 2 (ETU 2) | Inscriptions, notes, moyennes, relevés, classement, tests SQLite et finalisation de l’espace étudiant. |

---

## Bilan du binôme

**Points réussis :** Inscriptions scolaires, saisie des notes, relevés, classement, isolation des résultats par session et accueil public relié à la connexion.

**Difficultés principales du projet :** Fusion des branches, règles d’accès par rôle et cas des matières et semestres sans notes.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Filtres GET, validations POST, sessions, clés étrangères, transactions SQLite et agrégations.

**Points à reprendre avec l'enseignant :** Valider les équivalences de l’étape Commandes, l’historisation du coefficient et la suppression logique.
