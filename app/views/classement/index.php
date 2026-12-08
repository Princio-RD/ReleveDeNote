<h1>Classement</h1>
<form class="search list-filters" method="get" action="/classement">
    <div class="field">
        <label for="classe">Classe</label>
        <select id="classe" name="classe" required>
            <option value="">Choisir une classe</option>
            <?php foreach ($classes as $id => $classe): ?>
                <option value="<?= (int) $id ?>"<?= $id === $classeChoisie ? ' selected' : '' ?>><?= e($classe) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="periode">Période</label>
        <select id="periode" name="periode" required>
            <option value="">Choisir un semestre ou une année</option>
            <?php foreach ($periodes as $id => $periode): ?>
                <option value="<?= e((string) $id) ?>"<?= $id === $periodeChoisie ? ' selected' : '' ?>><?= e($periode['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn" type="submit">Afficher le classement</button>
</form>
<?php if ($erreur): ?>
    <p role="alert">Choisissez une classe et une période valides.</p>
<?php elseif ($selection && $resultats === []): ?>
    <p>Aucune inscription pour cette classe et cette période.</p>
<?php elseif ($resultats !== []): ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Rang</th><th scope="col">Matricule</th><th scope="col">Étudiant</th><th scope="col">Moyenne sur 20</th></tr></thead>
            <tbody>
            <?php foreach ($resultats as $ligne): ?>
                <tr>
                    <td><?= $ligne['rang'] === null ? '—' : (int) $ligne['rang'] ?></td>
                    <td><?= e($ligne['matricule']) ?></td>
                    <td><?= e($ligne['nom'] . ' ' . $ligne['prenom']) ?></td>
                    <td><?= $ligne['moyenne'] === null ? 'Non calculée' : e(number_format((float) $ligne['moyenne'], 2, ',', ' ')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
