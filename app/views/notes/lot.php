<?php $echapper = static fn ($valeur) => htmlspecialchars(is_scalar($valeur) ? (string) $valeur : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Saisir les notes en lot</title>
</head>
<body>
<main>
    <h1>Saisir les notes en lot</h1>
    <form method="get" action="/notes/lot">
        <label for="classe">Classe</label>
        <select id="classe" name="classe" required>
            <option value="">Choisir une classe</option>
            <?php foreach ($classes as $id => $classe): ?>
                <option value="<?= $echapper($id) ?>" <?= $id === $classeChoisie ? 'selected' : '' ?>><?= $echapper($classe['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="matiere_semestre">Matière-semestre</label>
        <select id="matiere_semestre" name="matiere_semestre" required>
            <option value="">Choisir une matière-semestre</option>
            <?php foreach ($matieres as $id => $matiere): ?>
                <option value="<?= $echapper($id) ?>" <?= $id === $matiereChoisie ? 'selected' : '' ?>>
                    <?= $echapper($matiere['matiere'] . ' — ' . $matiere['semestre'] . ' — ' . $matiere['annee']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Afficher les étudiants</button>
    </form>
    <?php if ($erreurs !== []): ?>
        <ul role="alert">
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= $echapper($erreur) ?></li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($selectionValide && $inscriptions === []): ?>
        <p>Aucun étudiant inscrit dans cette classe pour l’année de la matière-semestre.</p>
    <?php elseif ($inscriptions !== []): ?>
        <form method="post" action="/notes/lot">
            <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
            <input type="hidden" name="classe" value="<?= $echapper($classeChoisie) ?>">
            <input type="hidden" name="matiere_semestre" value="<?= $echapper($matiereChoisie) ?>">
            <p><label for="date_evaluation">Date d’évaluation</label>
                <input id="date_evaluation" name="date_evaluation" type="date" value="<?= $echapper($date) ?>" required></p>
            <p><label for="type_evaluation">Type d’évaluation</label>
                <input id="type_evaluation" name="type_evaluation" value="<?= $echapper($type) ?>" required></p>
            <p>Laisse un champ vide pour ignorer cet étudiant.</p>
            <table>
                <thead><tr><th scope="col">Matricule</th><th scope="col">Étudiant</th><th scope="col">Note sur 20</th></tr></thead>
                <tbody>
                <?php foreach ($inscriptions as $inscription): ?>
                    <?php $id = $inscription['id_inscription']; ?>
                    <tr>
                        <td><?= $echapper($inscription['matricule']) ?></td>
                        <td><label for="note-<?= $echapper($id) ?>"><?= $echapper($inscription['nom'] . ' ' . $inscription['prenom']) ?></label></td>
                        <td><input id="note-<?= $echapper($id) ?>" name="notes[<?= $echapper($id) ?>]" inputmode="decimal" value="<?= $echapper($valeurs[$id] ?? '') ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit">Enregistrer les notes</button>
        </form>
    <?php endif; ?>
    <p><a href="/notes">Retour à la liste</a></p>
</main>
</body>
</html>
