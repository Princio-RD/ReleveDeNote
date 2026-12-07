<?php $echapper = static fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Supprimer la note</title>
</head>
<body>
<main>
    <h1>Supprimer la note</h1>
    <p><?= $echapper($note['nom'] . ' ' . $note['prenom'] . ' — ' . $note['matricule']) ?></p>
    <p><?= $echapper($note['matiere'] . ' — ' . $note['semestre'] . ' — ' . $note['annee']) ?></p>
    <p><?= $echapper($note['type_evaluation'] . ' du ' . $note['date_evaluation'] . ' — ' . $note['note'] . '/20') ?></p>
    <p>Voulez-vous supprimer définitivement cette note ?</p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
        <button type="submit">Confirmer la suppression</button>
        <a href="/notes">Annuler</a>
    </form>
</main>
</body>
</html>
