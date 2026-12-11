# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Princio-RD |
| ETU 1 (numéro étudiant du membre 1) | 4239 |
| Membre 2 (nom, prénom) | razafindrazakaiavo-pixel |
| ETU 2 (numéro étudiant du membre 2) | 4384 |
| Contexte choisi (gargote, papeterie, autre) | relevee de note |
| Nom du projet | university |
| Adresse du dépôt Git | https://github.com/Princio-RD/ReleveDeNote.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11/12/2026 |
| 2 | Alertes du tableau de bord | À faire | 11/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 11/12/2026 |
| 4 | Gestion de la perte de connexion | En cours | — |
| 5 | Contrôle qualité final | En cours | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | 11/12/2026 |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | ETU 2 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La corbeille contient les notes archivées. La restauration réactive la note seule et conserve ses liens existants. Elle exige une inscription validée ou clôturée et une matière-semestre de la même année académique. La note réintègre les listes actives, les relevés et les moyennes. Si l’année a changé, l’administrateur doit d’abord corriger l’inscription.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Pour la démonstration, la suppression définitive reste une action manuelle de l’administrateur, avec confirmation. Cela laisse le temps de corriger un archivage et rend le moment de la suppression explicite dans le journal.

La recette HTTP a confirmé le retour de la moyenne de 14,50/20 après restauration, le refus si l’année de l’inscription diffère, la purge et les refus HTTP 403 pour les étudiants et enseignants. L’ancien journal SQLite conserve ses événements et reçoit les restaurations.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | ETU 1 |
| Alerte de commandes en retard | [x] | 11/12/2026 | ETU 1 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | ETU 1 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | ETU 1 |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | ETU 1 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 5 places restantes ou moins pour l’année académique sélectionnée. Le calcul soustrait les inscriptions validées ou clôturées de la capacité de la classe. Les classes sans capacité renseignée sont exclues.
- Critère d'une commande en retard : une inscription encore au statut Brouillon, créée depuis au moins 7 jours.

**Requête SQL de l'alerte de stock bas (à coller) :**

SELECT c.id_classe,
       c.libelle,
       c.nbr_etudiant AS capacite,
       COUNT(i.id_inscription) AS effectif,
       c.nbr_etudiant - COUNT(i.id_inscription) AS places_restantes
FROM classe c
LEFT JOIN inscription i
       ON i.id_classe = c.id_classe
      AND i.anne_academique = :annee
      AND i.statut IN ('validee', 'cloturee')
WHERE c.nbr_etudiant IS NOT NULL
  AND (:classe IS NULL OR c.id_classe = :classe)
GROUP BY c.id_classe, c.libelle, c.nbr_etudiant
HAVING c.nbr_etudiant - COUNT(i.id_inscription) <= :seuil
ORDER BY places_restantes, c.libelle;

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11/12/2026 | ETU 2 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11/12/2026 | ETU 2 |
| Activation et désactivation des notifications | [x] | 11/12/2026 | ETU 2 |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 | ETU 2 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11/12/2026 | ETU 2 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les libellés français servent de texte de référence. Le fichier `app/lang/en.php` regroupe les traductions anglaises du menu, des principaux titres et du formulaire de préférences. Ce regroupement permet de corriger les libellés sans modifier les contrôleurs. SQLite conserve la langue et le choix d’affichage des alertes du tableau de bord dans `preference_utilisateur`, avec un enregistrement par compte.

La recette HTTP a simulé deux navigateurs par des sessions et des cookies indépendants. Après la reconnexion du même compte, l’anglais et les alertes désactivées étaient conservés. La réactivation des alertes et l’isolation entre comptes ont aussi été vérifiées.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | — | ETU 1 |
| Saisie du formulaire conservée après l'échec | [x] | 11/12/2026 | ETU 1 |
| Bouton pour réessayer | [x] | 11/12/2026 | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 | ETU 1 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 | ETU 1 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le test JavaScript a simulé un passage hors ligne et un échec de `fetch`. Le message et le bouton « Réessayer » sont apparus, la saisie a été conservée et la reprise a renvoyé les mêmes données. La recette HTTP a envoyé deux fois le même formulaire de note avec le même jeton dans la même session. Une seule note a été créée dans SQLite.

Une coupure simulée pendant la lecture de la réponse, après réception des en-têtes HTTP, laisse le formulaire bloqué en état d’envoi. Le message et le bouton de reprise restent à couvrir pour ce cas.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Le serveur peut enregistrer une note avant que sa réponse parvienne au navigateur.\
Un deuxième envoi traité comme une nouvelle demande peut donc enregistrer la même note une seconde fois.\
Le formulaire renvoie le même jeton lors du nouvel essai et le serveur reconnaît ce jeton dans la session pour écarter le doublon.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :**

- **Reprise réseau.** Une coupure pendant la lecture de la réponse HTTP laisse le formulaire en état d’envoi. Il reste à réactiver le formulaire, afficher l’erreur et permettre de reprendre avec le même jeton.
- **Installation.** La commande du README échoue sur une base vide, car `seed_iavo.sql` utilise la colonne `classe.nbr_etudiant`. En ajoutant `scripts/migrations/sqite-migration-princio.sql` avant le seed, la base se recrée avec quatre comptes et le contrôle des clés étrangères passe.
- **Droits.** La recette HTTP a vérifié la corbeille, la restauration, le journal, l’historique et les préférences avec un visiteur, un administrateur, un étudiant et un enseignant. La vérification des autres routes reste à terminer.
- **Remise.** Revoir les fichiers suivis, notamment `.env` et la base SQLite, ainsi que l’historique Git avant de valider l’absence de secrets. Ajouter la liste des limites connues au README et consigner la revue du binôme sur téléphone et ordinateur.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Codex | Ajouter la restauration et finaliser la corbeille des notes. | Recette HTTP sur une base SQLite temporaire avec l’ancien schéma du journal. | Restauration sous contrôle des liens, mise à jour du journal et filtre par action. |
| 3 | Codex | Ajouter les préférences de langue et de notifications. | Recette HTTP avec sessions indépendantes, validation du formulaire et contrôle SQLite par compte. | Ajout de la table des préférences, du formulaire et des traductions des libellés principaux. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non relevée | Contrôle HTTP des nouvelles routes et recréation de SQLite avec la migration de capacité. | Corriger la reprise réseau et la commande du README. Finir la revue des droits et de l’historique Git, puis consigner la revue sur téléphone et ordinateur. | La commande actuelle du README omet la migration de capacité. |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | 50 |
| Membre 2 (ETU 2) | 50 |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
