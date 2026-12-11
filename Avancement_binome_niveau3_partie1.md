# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Princio-RD |
| ETU 1 (numéro étudiant du membre 1) | 4239 |
| Membre 2 (user git) | razafindrazakaiavo-pixel |
| ETU 2 (numéro étudiant du membre 2) | 4384 |
| Contexte choisi (gargote, papeterie, autre) | relevee de note |
| Nom du projet | university |
| Adresse du dépôt Git | https://github.com/Princio-RD/ReleveDeNote.git|

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Vérifier le retour et le rafraîchissement dans le navigateur, les messages après chaque action et le masquage de Tracy pendant la démonstration.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 11/12/2026 |
| 6 | Jalon de la partie 1 | Terminé | 11/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU 2 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU 2 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU 2 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU 2 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU 2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes pour laisser le temps d’ouvrir le lien tout en limitant sa durée d’utilisation.
- Jeton stocké en clair ou haché, avec la raison : SQLite conserve son empreinte SHA-256. Cette empreinte permet de vérifier le jeton présenté sans exposer le lien utilisable dans la base.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans `courriels-reinitialisation.log`, à côté de la base SQLite.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Après 30 minutes, le lien expire.  
Une nouvelle demande invalide le lien précédent.  
Après une réinitialisation réussie, le jeton est consommé et une deuxième utilisation est refusée.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026  | ETU 1 |
| Renvoi possible du lien | [x] | 11/12/2026  | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026  | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026  | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026  | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Après connexion, un compte non vérifié peut demander ou renvoyer le lien, confirmer son adresse et se déconnecter. Les autres fonctions exigent la confirmation de l’adresse. Lors d’un changement, l’adresse vérifiée reste valable pour la connexion et la réinitialisation jusqu’à la confirmation de sa remplaçante.

Recette HTTP du 11 décembre 2026 sur une copie SQLite au schéma antérieur. L’activation sur invitation, le renvoi, le refus du lien précédent, la conservation de l’ancienne adresse jusqu’à confirmation et la réinitialisation sur la nouvelle adresse ont été vérifiés.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | ETU 2 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | ETU 2 |
| Changements de rôle enregistrés | [x] | 11/12/2026 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU 2 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU 2 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée | Repérer les échecs répétés. L’identifiant numérique du compte ciblé est conservé uniquement si le compte est reconnu. |
| Archivage d’une note | Retrouver qui a retiré une note des listes actives, des relevés et des moyennes. |
| Suppression définitive | Retrouver l’auteur et la cible après la suppression de l’enregistrement. |
| Changement de rôle | Identifier l’administrateur, le compte ciblé et les deux rôles lors d’un changement de droits. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU 1 |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026  | ETU 1 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026  | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026  | ETU 1 |

La moyenne enregistrée est une copie de la moyenne annuelle calculée depuis les notes au moment de l’événement. Elle peut être nulle si aucune moyenne n’est calculable. Les événements antérieurs à l’installation de l’historique ne sont pas reconstitués par la migration.

**Transitions autorisées :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Brouillon | Validée, Annulée | Administrateur |
| Validée | Clôturée, Annulée | Administrateur |
| Clôturée | Aucune | Administrateur |
| Annulée | Brouillon | Administrateur |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | HTTP 422 et message d’expiration ou d’invalidité. |
| Jeton de réinitialisation déjà utilisé | Refusé | HTTP 422 à la seconde utilisation. |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même confirmation affichée pour les deux demandes. |
| Plusieurs demandes rapprochées | Limite appliquée | 3 demandes par adresse et 10 par IP sur 15 minutes. Les demandes supplémentaires ne génèrent pas de lien. |
| Accès au journal avec un compte non administrateur | Refus (403) | HTTP 403 pour un étudiant et un enseignant connectés. |
| Changement de statut non autorisé par un utilisateur | Refus | HTTP 403 pour les comptes étudiant et enseignant. Les transitions interdites sont refusées et l’historique reste sans événement pour ces demandes. |

**Autres tests réalisés :** Recette HTTP sur une base SQLite temporaire le 11 décembre 2026. Connexion réussie avec le nouveau mot de passe, ancien mot de passe refusé, confirmation différente rejetée et jeton CSRF invalide refusé. Test SQLite en mémoire de la migration de la table d’historique, de l’enregistrement de création et de changement de statut, de la moyenne annuelle instantanée, de l’utilisateur responsable et du refus d’une transition invalide.

Pour le journal, la recette a vérifié l’enregistrement des deux types de suppression, les changements de rôle et la fermeture d’une session dont les droits ont changé. Une suppression bloquée par les relations de la base n’a produit aucun événement. Les filtres et la pagination ont été vérifiés, y compris une date à cheval sur minuit entre UTC et Nairobi. Les événements ne contiennent ni mot de passe, ni hachage de mot de passe, ni jeton.

Les six tests du tableau ont été rejoués sur une base neuve. Le détail d’une inscription clôturée affiche la moyenne annuelle enregistrée de 14,50/20. Les comptes étudiant et enseignant reçoivent HTTP 403 sur le détail administratif et le changement de statut.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

Le schéma et les données de démonstration ont été testés sur une base neuve avec `scripts/sqlit-init.sql` et `scripts/seeds/seed_iavo.sql`, selon l’ordre de lancement du README.

**Adresse du dernier commit :**https://github.com/Princio-RD/ReleveDeNote/commit/ab80d8eb9b95b2c772e4eafec3991abaf62ae282

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 3 | Codex | Implémenter le journal des actions sensibles. | Recette HTTP sur SQLite temporaire. Vérification des événements, filtres, droits et sessions. | Ajout du journal, de la page administrateur, du formulaire de changement de rôle et des écritures transactionnelles. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Codex avait d’abord placé l’adresse e-mail dans une table de profil séparée. La comparaison du modèle de données et du schéma SQLite a montré l’écart avec la consigne. Les adresses existantes ont été transférées dans `utilisateur.email`, puis la connexion et la réinitialisation ont été retestées.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non relevée | Ajout de « Mot de passe oublié ». Recette de la réinitialisation, de l’expiration, de l’usage unique et des limites de demandes. | Intégrer la vérification de l’e-mail et le journal. | — |
| 11/12/2026 | Non relevée | Intégration de la vérification de Princio et ajout du journal administrateur. Vérification des changements d’adresse, de rôle et des refus d’accès. | Vérifier l’historique des inscriptions après fusion. | Conflit dans la migration SQLite résolu. |
| 11/12/2026 | Non relevée | Historique et six tests de sécurité vérifiés. README actualisé, journal d’e-mails exclu du suivi et commit de remise préparé. | — | — |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | 50 |
| Membre 2 (ETU 2) | 50 |

---

## Bilan de la partie 1

**Points réussis :** La réinitialisation et la vérification de l’e-mail fonctionnent avec des liens à usage unique. Le journal et le détail d’une inscription permettent de retrouver l’auteur et la date des actions contrôlées.

**Difficultés principales :** Intégrer les modifications des deux branches, migrer les adresses des comptes existants et conserver l’ancienne adresse active pendant la confirmation de la nouvelle.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Le lien contient un jeton aléatoire et la base conserve son empreinte. Le serveur vérifie cette empreinte, la date d’expiration et l’usage du jeton avant d’autoriser l’action.

**Points à reprendre avec l'enseignant :** Présenter l’envoi simulé et les refus d’accès pendant la démonstration. Discuter de la durée de conservation du journal des actions.
