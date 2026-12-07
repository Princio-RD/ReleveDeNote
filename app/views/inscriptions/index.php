<?php $echapper = static fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscriptions</title>
</head>
<body>
<main>
    <h1>Inscriptions</h1>
    <p><a href="inscriptions/creer">Nouvelle inscription</a></p>
    <form method="get">
        <label for="classe">Classe</label>
        <select id="classe" name="classe">
            <option value="">Toutes les classes</option>
            <?php foreach ($classes as $classe): ?>
                <option value="<?= $echapper($classe['id_classe']) ?>" <?= (int) $classe['id_classe'] === $classeSelectionnee ? 'selected' : '' ?>>
                    <?= $echapper($classe['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="annee">Année académique</label>
        <select id="annee" name="annee">
            <option value="">Toutes les années</option>
            <?php foreach ($annees as $annee): ?>
                <option value="<?= $echapper($annee) ?>" <?= $annee === $anneeSelectionnee ? 'selected' : '' ?>><?= $echapper($annee) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filtrer</button>
    </form>
    <?php if ($inscriptions === []): ?>
        <p>Aucune inscription ne correspond aux filtres.</p>
    <?php else: ?>
        <table>
            <thead><tr><th scope="col">Matricule</th><th scope="col">Étudiant</th><th scope="col">Classe</th><th scope="col">Année académique</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php foreach ($inscriptions as $inscription): ?>
                <tr>
                    <td><?= $echapper($inscription['matricule']) ?></td>
                    <td><?= $echapper($inscription['nom'] . ' ' . $inscription['prenom']) ?></td>
                    <td><?= $echapper($inscription['libelle']) ?></td>
                    <td><?= $echapper($inscription['annee_academique']) ?></td>
                    <td>
                        <a href="/inscriptions/<?= $echapper($inscription['id_inscription']) ?>/modifier">Modifier</a>
                        <a href="/inscriptions/<?= $echapper($inscription['id_inscription']) ?>/supprimer">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
