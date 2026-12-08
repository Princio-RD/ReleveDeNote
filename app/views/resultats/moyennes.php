<?php $formatMoyenne = static fn ($valeur): string => $valeur === null ? 'Non calculée' : number_format((float) $valeur, 2, ',', ' ') . ' / 20'; ?>
<h1>Moyennes</h1>
<?php if ($inscriptions === []): ?>
    <p>Aucune inscription disponible.</p>
<?php else: ?>
    <form class="search list-filters" method="get" action="/moyennes">
        <div class="field">
            <label for="inscription">Inscription</label>
            <select id="inscription" name="inscription">
                <?php foreach ($inscriptions as $id => $inscription): ?>
                    <option value="<?= (int) $id ?>"<?= $id === $idInscription ? ' selected' : '' ?>>
                        <?= e($inscription['nom'] . ' ' . $inscription['prenom'] . ' · ' . $inscription['matricule'] . ' · ' . $inscription['classe'] . ' · ' . $inscription['annee']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Afficher</button>
    </form>

    <p><strong>Moyenne annuelle</strong> <?= e($formatMoyenne($moyenneAnnuelle)) ?></p>
    <?php if ($semestres === []): ?>
        <p>Aucun semestre pour cette année académique.</p>
    <?php endif; ?>
    <?php foreach ($semestres as $semestre): ?>
        <section class="card">
            <h2><?= e($semestre['semestre']) ?></h2>
            <p><strong>Moyenne du semestre</strong> <?= e($formatMoyenne($semestre['moyenne'])) ?></p>
            <?php $lignes = $matieres[$semestre['id_semestre']] ?? []; ?>
            <?php if ($lignes === []): ?>
                <p>Aucune matière pour ce semestre.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">Matière</th><th scope="col">Coefficient</th><th scope="col">Moyenne</th></tr></thead>
                        <tbody>
                        <?php foreach ($lignes as $matiere): ?>
                            <tr>
                                <th scope="row"><?= e($matiere['matiere']) ?></th>
                                <td><?= e($matiere['coefficient']) ?></td>
                                <td><?= e($formatMoyenne($matiere['moyenne'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
