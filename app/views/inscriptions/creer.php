<?php $echapper = static fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $echapper($titre) ?></title>
</head>
<body>
<main>
    <h1><?= $echapper($titre) ?></h1>
    <?php if ($erreur !== null): ?>
        <p role="alert"><?= $echapper($erreur) ?></p>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
        <p>
            <label for="etudiant">Étudiant</label>
            <select id="etudiant" name="etudiant" required>
                <option value="">Sélectionner un étudiant</option>
                <?php foreach ($etudiants as $etudiant): ?>
                    <option value="<?= $echapper($etudiant['id_etudiant']) ?>" <?= (int) $etudiant['id_etudiant'] === $etudiantSelectionne ? 'selected' : '' ?>>
                        <?= $echapper($etudiant['nom'] . ' ' . $etudiant['prenom'] . ' — ' . $etudiant['matricule']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="classe">Classe</label>
            <select id="classe" name="classe" required>
                <option value="">Sélectionner une classe</option>
                <?php foreach ($classes as $classe): ?>
                    <option value="<?= $echapper($classe['id_classe']) ?>" <?= (int) $classe['id_classe'] === $classeSelectionnee ? 'selected' : '' ?>>
                        <?= $echapper($classe['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="annee">Année académique (AAAA-AAAA)</label>
            <input id="annee" name="annee" value="<?= $echapper($annee) ?>" placeholder="2026-2027" pattern="[0-9]{4}-[0-9]{4}" required>
        </p>
        <button type="submit"><?= $echapper($libelleBouton) ?></button>
        <a href="/inscriptions">Retour à la liste</a>
    </form>
</main>
</body>
</html>
