<?php $echapper = static fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Supprimer l’inscription</title>
</head>
<body>
<main>
    <h1>Supprimer l’inscription</h1>
    <p><?= $echapper($inscription['nom'] . ' ' . $inscription['prenom']) ?>
        — <?= $echapper($inscription['libelle']) ?>
        — <?= $echapper($inscription['anne_academique']) ?></p>
    <?php if ($erreur !== null): ?>
        <p role="alert"><?= $echapper($erreur) ?></p>
        <a href="/inscriptions">Retour à la liste</a>
    <?php else: ?>
        <p>Voulez-vous supprimer définitivement cette inscription ?</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $echapper($csrf) ?>">
            <button type="submit">Confirmer la suppression</button>
            <a href="/inscriptions">Annuler</a>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
