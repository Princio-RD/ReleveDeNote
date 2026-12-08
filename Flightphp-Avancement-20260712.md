# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Princio-RD |
| ETU 1 (numéro étudiant du membre 1) | 4239 |
| Membre 2 (nom, prénom) | razafindrazakaiavo-pixel |
| ETU 2 (numéro étudiant du membre 2) | 4384 |
| Contexte choisi (gargote, papeterie, autre) | relevee de note |
| Nom du projet | university |
| Adresse du dépôt Git | https://github.com/Princio-RD/ReleveDeNote.git| 

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | — |
| 2 | Environnement installé | En cours | — |
| 3 | Premier « Hello » avec Flight | Terminé | — |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | — |
| 5 | Modèle de données et base SQLite | Terminé | — |
| 6 | Première entité de bout en bout (clients) | Terminé | — |
| 7 | Authentification et rôles | En cours | — |
| 8 | Maquettes et retours visuels | En cours | — |
| 9 | Jalon de fin de séance | En cours | — |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Princio et Iavo ont défini le projet et la répartition dans TODO.md.

**Difficultés rencontrées :** Les branches ont divergé sur la base SQLite et sur les écrans de notes. Les conflits ont été résolus sur iavo.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.0 sur le poste vérifié)
- [x] Composer installé (version non relevée, dépendances disponibles dans vendor/)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Composer est absent du PATH du terminal vérifié. Le serveur PHP local se lance avec `php -S localhost:8000 -t public`.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête HTTP.<br>Flight associe l’URL à un contrôleur qui vérifie les droits et charge les données.<br>La vue produit la réponse HTML.

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Étudiant | Enseignant | Administrateur |
|---|---|---|---|---|
| Consulter les résultats personnels | — | Ses résultats | — | Tous les dossiers |
| Ajouter une note | — | — | Matières-semestres attribuées | Toutes les matières-semestres |
| Gérer les comptes et les inscriptions | — | — | — | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Pagination et filtres | Le formulaire envoie les critères par GET.<br>Le contrôleur les valide, puis SQLite renvoie la page demandée.<br>Les filtres restent dans l’adresse. | Documentation SQLite, SELECT |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier de schéma écrit (`scripts/sqlit-init.sql` et migrations)
- [x] Fichier de données de démonstration (`scripts/seed_iavo.sql`)
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Étudiant, classe, inscription, semestre, matière, matière-semestre, note, enseignant et utilisateur. Une inscription par étudiant et par année. Les clés étrangères protègent les inscriptions avec notes. Les scripts réels figurent dans scripts/.

**Difficultés rencontrées :** Gestion des clés étrangères et fusion du fichier SQLite binaire.

---

## Étape 6 : Première entité de bout en bout (clients · dossiers étudiants)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | Non relevée | ETU 1 |
| Pagination | [x] | Non relevée | ETU 1 |
| Détail | [x] | Non relevée | ETU 1 |
| Page 404 pour un identifiant inexistant | [x] | Non relevée | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | Non relevée | ETU 1 |
| Modification | [x] | Non relevée | ETU 1 |
| Suppression avec confirmation | [x] | Non relevée | ETU 1 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

FlightPHP sépare routes, contrôleurs, modèles et vues. Le contrôleur valide les données côté serveur et les modèles utilisent PDO.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | — | Activation autonome à valider. |
| Connexion avec mot de passe haché | [x] | Non relevée | ETU 1 et ETU 2 |
| Déconnexion | [x] | Non relevée | ETU 1 et ETU 2 |
| Protection des pages selon le rôle | [x] | Non relevée | ETU 1 et ETU 2 |
| Contrôle des droits sur chaque route | [x] | Non relevée | ETU 1 et ETU 2 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Sur SQLite, modifier l’identifiant dans l’URL de l’espace étudiant ne change pas le dossier affiché. L’accès au relevé administratif d’un autre étudiant reçoit 403.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Interface Scolaris avec navigation latérale, boutons cohérents et tableaux. L’impression masque la navigation et les actions.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit vérifié :** https://github.com/Princio-RD/ReleveDeNote/commit/5ca01f41da4d753a012065f7e1dbbc5c8f1029b2

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 7 décembre 2026 | Non relevée | Base de test, inscriptions et notes. | Calculs et intégration. | — |
| 8 décembre 2026 | Non relevée | Relevés, classement, espace étudiant et vérifications. | Répétition complète avec les trois rôles. | — |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Authentification, droits, comptes, référentiels, profil et tableau de bord. |
| Membre 2 | Inscriptions, notes, moyennes, relevés, classement et finalisation de l’espace étudiant. |

---

## Bilan du binôme

**Points réussis :** Calculs vérifiés sur SQLite, accès isolés par session et relevés imprimables.

**Difficultés principales du projet :** Fusion des branches, affectation enseignant et calcul en cas de notes manquantes.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage FlightPHP, filtres GET, formulaires POST, sessions et requêtes préparées via PDO.

**Points à reprendre avec l’enseignant :** Activation autonome des comptes, règles métier à valider et essai complet de la démonstration.
