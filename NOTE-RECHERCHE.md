# Note de recherche technique — Scolaris

**8 décembre 2026 · IT-University**

Le projet centralise les dossiers étudiants, les inscriptions et les évaluations. La recherche a porté sur le routage, l’intégrité des données et la lisibilité des écrans.

## Routage et rôles

FlightPHP relie une méthode et une URL à un contrôleur. Scolaris vérifie le rôle côté serveur avant de consulter ou modifier les données. L’espace étudiant lit l’identité depuis la session. Le test du parcours a confirmé une réponse HTTP 403 lorsqu’un étudiant ouvre la fiche matière administrative ou la liste des notes archivées. [Documentation FlightPHP](https://docs.flightphp.com/en/v3/)

## Paramètres SQL et données liées

Les filtres d’année, de classe et de statut sont des paramètres de requêtes PDO. Pour le tri, le serveur choisit la clause SQL dans une liste prédéfinie. Les clés étrangères de SQLite protègent les liens entre inscriptions et notes. Une note archivée continue de protéger son inscription contre la suppression physique jusqu’à ce que l’administrateur purge la note. [Manuel PHP sur les requêtes préparées](https://www.php.net/manual/en/pdo.prepared-statements.php) · [Clés étrangères SQLite](https://sqlite.org/foreignkeys.html)

## Vérification des résultats et de la lisibilité

Les coefficients sont mémorisés à la saisie des notes. Dans le jeu de démonstration, modifier le coefficient de la maquette après la saisie conserve la moyenne historique de 14/20 du relevé S1. Les trois paires de couleurs principales mesurées dans la charte dépassent 4,5:1 sur fond uni. [Charte Scolaris](CHARTE.md) · [W3C, contraste minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum)
