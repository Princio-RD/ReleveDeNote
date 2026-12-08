# Suivi d'avancement du binôme : niveau 2 

**Dernière mise à jour** — 8 décembre 2026

**Date de préparation du rendu** — 8 décembre 2026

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

Les dates des lignes cochées correspondent à la réalisation consignée ou à la vérification pour le rendu. La date de fin d’une étape reste ouverte tant qu’une exigence de l’étape reste à valider.

---

## Prérequis : niveau 1 validé

- [x] Inscription sur invitation, connexion et déconnexion vérifiées le 8 décembre 2026 (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite de test se recrée à partir des scripts du projet
- [x] Le `README` permet de lancer le projet avec des comptes fictifs (8 décembre 2026)

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Le client correspond au dossier étudiant. L’administrateur transmet un code d’activation valable 24 heures. Le test du 8 décembre confirme la connexion avec le nouveau compte et le refus d’une deuxième utilisation du code.

**Lancement pour la démonstration** — Depuis la racine du dépôt configuré, lancer `php -S localhost:8000 -t public`, puis ouvrir `http://localhost:8000/login`. Sur une base SQLite de test neuve, charger dans l’ordre `scripts/sqlit-init.sql`, `scripts/sqlite-migration-iavo.sql` et `scripts/seed_iavo.sql`. Les comptes de ce jeu sont `iavo_admin`, `iavo_enseignant`, `iavo_etudiant1` et `iavo_etudiant2`, avec le mot de passe fictif indiqué dans `suivi-iavo.txt`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 8 déc. 2026 |
| 2 | Commandes et lignes de commande | Terminé | 8 déc. 2026 |
| 3 | Tri, recherche et filtres | Terminé | 8 déc. 2026 |
| 4 | Formulaires complets | Terminé | 8 déc. 2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 8 déc. 2026 |
| 6 | Tableau de bord | Terminé | 8 déc. 2026 |
| 7 | Profil et paramètres | Terminé | 8 déc. 2026 |
| 8 | Navigation et retours à l'utilisateur | En cours | — |
| 9 | Design finalisé | En cours | — |
| 10 | Jalon final et démonstration | En cours | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 8 déc. 2026 | ETU 1 · Tables semestre, matiere et matiere_semestre. |
| Liste des produits avec leur catégorie | [x] | 8 déc. 2026 | ETU 1 · Liste des matières par semestre avec coefficients. |
| Détail d'un produit | [x] | 8 déc. 2026 | Fiche matière accessible depuis la liste avec les semestres, les années et les coefficients. Réponses HTTP 404 et 403 vérifiées. |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 8 déc. 2026 | ETU 1 · Création et modification des matières et de leur association au semestre. Le coefficient porte la pondération. La classe correspond au stock dans l’adaptation du sujet. |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 8 déc. 2026 | ETU 1 · Gestion du référentiel par ADMIN. Étudiant en lecture sur ses propres résultats. |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

La table `matiere_semestre` relie la matière au semestre par clés étrangères. Le couple est unique et le coefficient strictement positif. Une matière peut revenir avec un coefficient différent dans un autre semestre.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 7 déc. 2026 | ETU 2 · Une inscription relie un étudiant à une classe et une année. Une note relie cette inscription à une matière-semestre. |
| Création d'une commande avec plusieurs lignes | [x] | 7 déc. 2026 | ETU 2 · Saisie en lot de plusieurs notes pour une classe et une matière-semestre. |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 8 déc. 2026 | Chaque note mémorise le coefficient de sa matière-semestre lors de la saisie. Les notes existantes reprennent le coefficient disponible lors de la migration. |
| Total de la commande recalculé à chaque modification des lignes | [x] | 8 déc. 2026 | ETU 2 · Les moyennes sont recalculées à la consultation depuis les notes et coefficients. |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 8 déc. 2026 | Brouillon, validée, clôturée et annulée. Test des transitions, du filtre par statut et de l’exclusion des brouillons et dossiers clôturés du formulaire de nouvelle note. |
| Liste et détail d'une commande avec le client et les lignes | [x] | 8 déc. 2026 | ETU 2 · Liste des inscriptions et relevé individuel avec les notes. |
| Un utilisateur ne modifie que ses propres commandes | [x] | 8 déc. 2026 | Adaptation scolaire. L’étudiant ne modifie aucune inscription et lit seulement son dossier. L’enseignant saisit des notes uniquement dans ses matières-semestres attribuées. |
| Annulation d'une commande par le gestionnaire | [x] | 8 déc. 2026 | L’administrateur peut annuler un brouillon ou une inscription validée. Le serveur refuse l’annulation dès qu’une note active ou archivée est liée à l’inscription. |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

La moyenne d’une matière est la moyenne de ses notes.\
La moyenne d’un semestre pondère les moyennes disponibles par leurs coefficients, puis la moyenne annuelle agrège les semestres disponibles.\
Le coefficient d’une matière est la moyenne des coefficients mémorisés pour ses notes actives. Modifier la maquette laisse les coefficients déjà saisis inchangés.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Sur SQLite, un identifiant ajouté à l’URL ne donne pas accès aux résultats d’un autre étudiant. Une tentative d’accès à son relevé administratif renvoie 403. L’enseignant ne peut pas saisir une note hors affectation.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 8 déc. 2026 | La liste des inscriptions permet le tri SQL par matricule, étudiant, classe ou année avant pagination. |
| Recherche textuelle avec délai de déclenchement | [x] | 8 déc. 2026 | Sur la liste des étudiants, la recherche par nom, prénom ou matricule est envoyée après 450 ms sans saisie. Le formulaire reste utilisable avec le bouton de recherche. |
| Filtres (statut, date, catégorie) | [x] | 8 déc. 2026 | Classe, année académique et statut pour les inscriptions. Classe, semestre, matière et date d’évaluation pour les notes. |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 8 déc. 2026 | La pagination des inscriptions conserve la classe, l’année, le statut et le tri. La pagination des étudiants conserve la recherche. |
| Message clair quand aucun résultat ne correspond | [x] | 8 déc. 2026 | Messages de liste vide dans les inscriptions, les notes et le classement. |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire transmet la classe et l’année par GET.\
Le contrôleur valide les paramètres et les transmet au modèle.\
SQLite applique les filtres avec une requête préparée et renvoie la page de résultats.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Le 8 décembre 2026, le modèle d’inscriptions a été testé avec 10 000 inscriptions fictives sous SQLite en mémoire. Les filtres de classe, d’année et de statut ont renvoyé 5 000 résultats. La première page triée par matricule contient 25 lignes. Sur 30 mesures, le comptage et la lecture de cette page ont pris 1,50 ms en médiane (1,46 à 1,82 ms), au niveau du modèle PHP.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné dans le formulaire de note administrative (8 décembre 2026)
- [x] Saisie conservée après une erreur
- [x] Blocage d’un deuxième envoi depuis un formulaire POST du site pendant l’envoi initial (8 décembre 2026)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation des formulaires de saisie documentées le 8 décembre 2026

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Saisie d’une note | Barème de 0 à 20, date valide, type obligatoire et année cohérente. | « La note doit être comprise entre 0 et 20. » |
| Inscription scolaire | Étudiant et classe existants, année académique valide et unicité du couple étudiant–année. | « Cet étudiant est déjà inscrit pour cette année académique. » |
| Saisie enseignant | Rôle enseignant, matière-semestre attribuée et étudiant inscrit pour l’année choisie. | « Choisissez une matière-semestre attribuée à votre compte. » |
| Saisie en lot | Classe et matière-semestre valides, notes de 0 à 20, date et type communs, au moins une note. Le lot entier est validé avant écriture. | « Saisissez au moins une note. » |
| Changement de statut | Administrateur, état courant attendu et transition autorisée. Annulation réservée aux dossiers sans note liée. | « Ce changement est impossible. Actualisez la liste. » |
| Dossier étudiant et import CSV | Matricule unique, nom et prénom présents, date de naissance réelle et passée. Le rapport d’import identifie les lignes rejetées. | « Ce matricule est déjà utilisé par un autre étudiant. » |
| Classe, matière et semestre | Libellé obligatoire et unique dans son référentiel. Pour un semestre, l’unicité porte sur son année académique et son libellé. | « Ce semestre existe déjà pour cette année académique. » |
| Maquette du semestre | Matière et semestre existants, association unique, coefficient strictement positif, enseignant éventuellement associé. | Erreur si la matière est déjà associée au semestre. |
| Connexion et activation | Pour la connexion, identifiant et mot de passe valides. Pour l’activation, code valide et inutilisé, identifiant disponible et mot de passe de 8 à 72 octets. | « Identifiant ou mot de passe incorrect. » |
| Comptes et profil | Identifiant unique, mot de passe conforme, dossier étudiant ou enseignant correspondant au rôle. Le profil exige le mot de passe actuel et valide l’e-mail s’il est saisi. | « Le mot de passe actuel est incorrect. » |
| Confirmation de suppression | Rôle autorisé, jeton valide et élément existant. Les liens de données bloquent une suppression physique incompatible. | « Cette inscription possède des notes. Sa suppression est bloquée. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les notes (8 décembre 2026)
- [x] L’archivage d’une note remplit `deleted_at` (8 décembre 2026)
- [x] Les notes archivées sont exclues des listes actives, des relevés, des moyennes et du tableau de bord (8 décembre 2026)
- [x] Suppression définitive réservée à l’administrateur pour les inscriptions et les notes
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La clé étrangère bloque la suppression d’une inscription qui possède des notes, actives ou archivées. L’administrateur peut archiver une note et la supprimer définitivement depuis les archives, avec confirmation à chaque étape. La recette a couvert les deux opérations et le refus d’accès étudiant.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 8 déc. 2026 | Évaluations datées du jour pour l’année sélectionnée, selon le fuseau de Nairobi. |
| Chiffre d'affaires | [x] | 8 déc. 2026 | Équivalent scolaire retenu pour l’activité : volume d’évaluations de l’année. Le tableau de bord conserve les compteurs Étudiants (clients), Classes (stock), Matières (produits) et Semestres (catégories). |
| Commandes en attente | [x] | 8 déc. 2026 | Nombre d’inscriptions sans note active pour l’année sélectionnée. |
| Choix de la période | [x] | 8 déc. 2026 | ETU 1 · Sélection de l’année académique. |
| Graphique d'évolution adapté à la donnée | [x] | 8 déc. 2026 | Évolution mensuelle du nombre d’évaluations, avec le graphique des effectifs par classe. |
| Totaux identiques à ceux des listes | [x] | 8 déc. 2026 | Contrôle sur SQLite avec le jeu de démonstration. Les compteurs et les lignes des référentiels donnent 3 étudiants, 1 classe, 2 matières et 2 semestres. Le graphique affiche 2 inscrits en L3 Informatique pour 2026–2027, comme les données des inscriptions filtrées. |

**Type de graphique choisi et justification :** Barres d’effectifs pour comparer les tailles de classe et barres par mois pour suivre le volume d’évaluations sur l’année choisie.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT c.libelle, COUNT(i.id_inscription) AS effectif
FROM classe c
LEFT JOIN inscription i ON i.id_classe = c.id_classe
  AND i.anne_academique = :annee
  AND i.statut IN ('validee', 'cloturee')
GROUP BY c.id_classe, c.libelle
HAVING COUNT(i.id_inscription) > 0
ORDER BY c.libelle;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom affiché et de l’e-mail (8 décembre 2026)
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil (8 décembre 2026)

**Résultat du test :** La requête de recette a enregistré le nom affiché, l’adresse e-mail et le nouveau mot de passe après vérification de l’ancien. Avec un champ `role=ETUDIANT` ajouté au formulaire, le rôle ADMIN a été conservé dans SQLite et le compte a pu se reconnecter.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [x] Retour visuel et bouton désactivé pendant l’envoi des formulaires POST (8 décembre 2026)
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Accueil public vérifié le 8 décembre 2026.** La route `/` présente Scolaris sans connexion. Les entrées Accueil, Présentation, Les espaces, Fonctionnalités et Aide mènent à des sections publiques. Le bouton « Se connecter » mène à `/login`. Les vérifications de routage ont confirmé le tableau de bord pour ADMIN et l’accès protégé aux inscriptions.

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Les parcours HTTP des trois rôles ont été vérifiés avec le jeu SQLite de démonstration. Le test JavaScript a confirmé l’activation du bouton d’envoi lors d’un retour depuis le cache d’historique. Des essais antérieurs dans Chrome ont produit des relevés PDF semestriel et annuel d’une page, avec des colonnes serrées par endroits. L’essai complet du retour et du rafraîchissement dans le navigateur et le dialogue interactif d’impression restent à vérifier.

---

## Étape 9 : Design finalisé

- [x] Charte d’une page (logo, couleurs et ton des messages, 8 décembre 2026). [Charte de Scolaris](CHARTE.md)
- [x] Composants communs pour les écrans contrôlés (boutons principal, secondaire et danger, champs et tableaux, 8 décembre 2026)
- [x] Contrastes calculés le 8 décembre 2026 pour trois paires sur fonds unis, respectivement 16,36:1, 11,12:1 et 9,92:1.
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :** La page visiteur reprend la maquette plein écran avec le campus, le lettrage Scolaris et le bouton doré. Le fond WebP a été affiné et le menu s’adapte aux écrans étroits. Les liens et leurs cibles ont été vérifiés dans le HTML. La vérification réelle sur téléphone et le test extérieur restent à organiser.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, 8 décembre 2026)
- [x] Scripts SQLite de schéma, migration et données de démonstration vérifiés le 8 décembre 2026 (`scripts/sqlit-init.sql`, `scripts/sqlite-migration-iavo.sql`, `scripts/seed_iavo.sql`)
- [x] Charte et écrans de référence disponibles dans le projet (8 décembre 2026)
- [x] Note de recherche et sources prêtes à joindre à la remise (8 décembre 2026). [Note de recherche technique](NOTE-RECHERCHE.md)

**Scénario de démonstration réalisé sans erreur :**

Recette HTTP passée le 8 décembre 2026 sur une base SQLite neuve et sur une copie du schéma antérieur. Les comptes administrateur, étudiant et enseignant ont été exercés.

- [x] Activer un compte étudiant sur invitation, puis se connecter (8 déc. 2026)
- [x] Créer un dossier étudiant avec une erreur volontaire dans le formulaire, puis la corriger (8 déc. 2026)
- [x] Inscrire l’étudiant, puis saisir un lot comportant deux notes pour une classe et une matière-semestre (8 déc. 2026)
- [x] Filtrer la liste des inscriptions par classe et année, contrôler le tri par matricule et ouvrir un relevé (8 déc. 2026)
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair (8 déc. 2026, accès étudiant aux relevés administratifs refusé avec HTTP 403)
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées (7 déc. 2026, suppression d’une inscription sans note et refus si elle possède des notes)
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes (8 déc. 2026, rendu PHP et rapprochement des données SQLite)
- [x] Changer son mot de passe en saisissant l’ancien et se reconnecter (8 déc. 2026)

**Adresse du dernier commit relevé lors de la préparation du rendu** — https://github.com/Princio-RD/ReleveDeNote/commit/1ea0a96a9c302b24f51f351b1a43cedeb21eeb72

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 à 4 | Codex | Équivalences, développement des inscriptions et notes, validations et tests. | Exécutions sur SQLite de test et vérification des accès. | Logique de saisie dans les contrôleurs et transaction pour la saisie en lot. |
| 6 à 10 | Codex | Moyennes, relevés, classements, espace étudiant et vérification du rendu. | Calculs manuels, tests des trois rôles et suivi dans `suivi-iavo.txt`. | Gestion des notes manquantes, des ex æquo et de l’identité de session. |
| 8 et 9 | Codex et ImageGen | Maquette et image du campus, accueil visiteur et menus publics. | Rendu HTML, correspondance des ancres, lien de connexion et affichage selon le rôle. | Textes et navigation intégrés en HTML, fond WebP plus net et menu adapté aux écrans étroits. |
| 6 et 10 | Codex | Ajouter les équivalences du sujet au tableau de bord et actualiser le rapport de rendu. | Rendu de la vue PHP, comparaison des compteurs sur SQLite et relecture du journal de tests le 8 décembre 2026. | Libellés complétés, résultats datés et points ouverts conservés dans le suivi. |
| 1 à 8 et 10 | Codex | Terminer les fonctionnalités et le scénario de démonstration. | Recette HTTP du 8 décembre sur une base neuve et sur une base au schéma antérieur. Vérification des droits, des notes archivées et des coefficients historiques. | Fiche matière, tri, recherche différée, activation sur invitation, profil, archivage, moyenne historique et indicateurs. |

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
| 8 décembre 2026 | Non relevée | Moyennes, relevés, classement CSV, espace étudiant, accueil public, fiche matière, activation, tri, statuts, archivage, tableau de bord, charte, note de recherche et recette HTTP du scénario. | Vérification sur téléphone, test extérieur et remise du dépôt. | Créneau de test avec une personne extérieure au binôme à convenir. |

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

**Points à reprendre avec l'enseignant :** Confirmer les équivalences scolaires, notamment le volume d’évaluations comme indicateur d’activité. Faire vérifier le parcours sur téléphone et par une personne extérieure au binôme.
