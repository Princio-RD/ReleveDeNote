<?php $echapper = static fn ($valeur) => htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notes</title>
</head>
<body>
<main>
    <h1>Notes</h1>
    <p><a href="/notes/creer">Ajouter une note</a></p>
    <p><a href="/notes/lot">Saisir les notes en lot</a></p>
    <?php if ($notes === []): ?>
        <p>Aucune note enregistrée.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Matricule</th>
                    <th scope="col">Étudiant</th>
                    <th scope="col">Classe</th>
                    <th scope="col">Année académique</th>
                    <th scope="col">Semestre</th>
                    <th scope="col">Matière</th>
                    <th scope="col">Évaluation</th>
                    <th scope="col">Date</th>
                    <th scope="col">Note sur 20</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($notes as $note): ?>
                <tr>
                    <td><?= $echapper($note['matricule']) ?></td>
                    <td><?= $echapper($note['nom'] . ' ' . $note['prenom']) ?></td>
                    <td><?= $echapper($note['classe']) ?></td>
                    <td><?= $echapper($note['annee']) ?></td>
                    <td><?= $echapper($note['semestre']) ?></td>
                    <td><?= $echapper($note['matiere']) ?></td>
                    <td><?= $echapper($note['type_evaluation']) ?></td>
                    <td><?= $echapper($note['date_evaluation']) ?></td>
                    <td><?= $echapper($note['note']) ?></td>
                    <td>
                        <a href="/notes/<?= $echapper($note['id_note']) ?>/modifier">Modifier</a>
                        <a href="/notes/<?= $echapper($note['id_note']) ?>/supprimer">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
