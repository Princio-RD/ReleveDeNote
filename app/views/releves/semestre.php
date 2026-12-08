<?php $moyenne = static fn ($valeur): string => $valeur === null ? 'Non calculée' : number_format((float) $valeur, 2, ',', ' ') . ' / 20'; ?>
<script src="/assets/releve-impression.js" defer></script>
<article class="releve">
<h1><?= $anneesPersonnelles === [] ? 'Relevé semestriel' : 'Mon relevé semestriel' ?></h1>
<p class="releve-actions"><button class="btn" type="button" data-imprimer-releve>Imprimer le relevé</button></p>
<?php if ($anneesPersonnelles === []): ?>
<p><a class="btn btn--ghost" href="/releves/inscriptions/<?= (int) $idInscription ?>/annuel">Relevé annuel</a></p>
<?php else: ?>
    <form method="get" class="releve-actions">
        <label for="annee">Année académique</label>
        <select id="annee" name="annee">
            <?php foreach ($anneesPersonnelles as $annee): ?>
                <option value="<?= e($annee) ?>"<?= $annee === $inscription['anne_academique'] ? ' selected' : '' ?>><?= e($annee) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Choisir l’année</button>
    </form>
<?php endif; ?>
<p><?= e($inscription['nom'] . ' ' . $inscription['prenom']) ?>
    · <?= e($inscription['libelle']) ?>
    · <?= e($inscription['anne_academique']) ?></p>

<?php if ($idSemestre === null): ?>
    <p>Aucun semestre pour cette année académique.</p>
<?php else: ?>
    <p><strong>Semestre</strong> <?= e($semestres[$idSemestre]['semestre']) ?></p>
    <form method="get" class="releve-actions">
        <?php if ($anneesPersonnelles !== []): ?>
            <input type="hidden" name="annee" value="<?= e($inscription['anne_academique']) ?>">
        <?php endif; ?>
        <label for="semestre">Semestre</label>
        <select id="semestre" name="semestre">
            <?php foreach ($semestres as $id => $semestre): ?>
                <option value="<?= (int) $id ?>"<?= $id === $idSemestre ? ' selected' : '' ?>><?= e($semestre['semestre']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Afficher</button>
    </form>
    <p><strong>Moyenne du semestre</strong> <?= e($moyenne($semestres[$idSemestre]['moyenne'])) ?></p>
    <p><strong>Décision</strong> <?= e($decision) ?></p>
    <?php if ($matieres === []): ?>
        <p>Aucune matière pour ce semestre.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Matière</th><th scope="col">Coefficient</th><th scope="col">Notes</th><th scope="col">Moyenne</th></tr></thead>
                <tbody>
                <?php foreach ($matieres as $matiere): ?>
                    <tr>
                        <th scope="row"><?= e($matiere['matiere']) ?></th>
                        <td><?= e((string) $matiere['coefficient']) ?></td>
                        <td>
                            <?php if ($matiere['notes'] === []): ?>
                                Aucune note
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($matiere['notes'] as $note): ?>
                                        <li><?= e($note['type_evaluation'] . ' · ' . $note['date_evaluation'] . ' · ' . $note['note'] . ' / 20') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td><?= e($moyenne($matiere['moyenne'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php if ($anneesPersonnelles === []): ?>
    <p><a class="btn btn--ghost" href="/inscriptions">Retour aux inscriptions</a></p>
<?php else: ?>
    <p><a class="btn btn--ghost" href="/mon-espace">Retour à mon espace</a></p>
<?php endif; ?>
</article>
