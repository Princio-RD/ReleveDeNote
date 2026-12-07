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
    <?php if ($succes): ?>
        <p role="status">Note enregistrée.</p>
    <?php endif; ?>
    <?php if ($erreurs !== []): ?>
        <ul role="alert">
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= $echapper($erreur) ?></li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($enseignant && $matieresSemestres === []): ?>
        <p>Aucune matière-semestre ne vous est attribuée.</p>
    <?php elseif ($enseignant && $inscriptions === []): ?>
        <p>Aucune inscription pour les années de vos matières-semestres.</p>
    <?php else: ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
        <p>
            <label for="inscription">Inscription</label>
            <select id="inscription" name="inscription" required>
                <option value="">Sélectionner une inscription</option>
                <?php foreach ($inscriptions as $inscription): ?>
                    <option value="<?= $echapper($inscription['id_inscription']) ?>" <?= (string) $inscription['id_inscription'] === ($valeurs['inscription'] ?? '') ? 'selected' : '' ?>>
                        <?= $echapper($inscription['nom'] . ' ' . $inscription['prenom'] . ' — ' . $inscription['matricule'] . ' — ' . $inscription['classe'] . ' — ' . $inscription['annee']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="matiere_semestre">Matière-semestre</label>
            <select id="matiere_semestre" name="matiere_semestre" required>
                <option value="">Sélectionner une matière-semestre</option>
                <?php foreach ($matieresSemestres as $matiere): ?>
                    <option value="<?= $echapper($matiere['id_matiere_semestre']) ?>" <?= (string) $matiere['id_matiere_semestre'] === ($valeurs['matiere_semestre'] ?? '') ? 'selected' : '' ?>>
                        <?= $echapper($matiere['matiere'] . ' — ' . $matiere['semestre'] . ' — ' . $matiere['annee']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><label for="note">Note sur 20</label>
            <input id="note" name="note" type="text" inputmode="decimal" value="<?= $echapper($valeurs['note'] ?? '') ?>" required></p>
        <p><label for="date_evaluation">Date d’évaluation</label>
            <input id="date_evaluation" name="date_evaluation" type="date" value="<?= $echapper($valeurs['date_evaluation'] ?? '') ?>" required></p>
        <p><label for="type_evaluation">Type d’évaluation</label>
            <input id="type_evaluation" name="type_evaluation" value="<?= $echapper($valeurs['type_evaluation'] ?? '') ?>" placeholder="Devoir, examen…" required></p>
        <button type="submit">Enregistrer la note</button>
        <?php if (!$enseignant): ?>
            <a href="/notes">Retour à la liste</a>
        <?php endif; ?>
    </form>
    <?php endif; ?>
</main>
</body>
</html>
