<h1>Mon rang</h1>

<?php if ($annees === []): ?>
    <p>Aucune inscription n’est associée à votre dossier étudiant.</p>
<?php else: ?>
    <p>Classe <?= e($classe) ?> · <?= e($annee) ?></p>
    <form method="get" action="/mon-espace/rang">
        <label for="annee">Année académique</label>
        <select id="annee" name="annee">
            <?php foreach ($annees as $option): ?>
                <option value="<?= e($option) ?>"<?= $option === $annee ? ' selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Choisir l’année</button>
    </form>
    <form method="get" action="/mon-espace/rang">
        <input type="hidden" name="annee" value="<?= e($annee) ?>">
        <label for="semestre">Période</label>
        <select id="semestre" name="semestre">
            <option value="">Année entière</option>
            <?php foreach ($semestres as $semestre): ?>
                <option value="<?= (int) $semestre['id_semestre'] ?>"<?= (int) $semestre['id_semestre'] === $semestreChoisi ? ' selected' : '' ?>>
                    <?= e($semestre['semestre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Afficher</button>
    </form>
    <?php if ($resultat === null): ?>
        <p>Classement indisponible.</p>
    <?php else: ?>
        <p><strong>Effectif de la classe</strong> <?= (int) $resultat['effectif'] ?></p>
        <?php if ($resultat['rang'] === null): ?>
            <p>Rang non calculé pour cette période.</p>
        <?php else: ?>
            <p><strong>Votre rang</strong> <?= (int) $resultat['rang'] ?></p>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
