<?php $moyenne = static fn ($valeur): string => $valeur === null ? 'Non calculée' : number_format((float) $valeur, 2, ',', ' ') . ' / 20'; ?>
<script src="/assets/releve-impression.js" defer></script>
<article class="releve">
<h1>Relevé annuel</h1>
<p class="releve-actions"><button class="btn" type="button" data-imprimer-releve>Imprimer le relevé</button></p>
<p><?= e($inscription['nom'] . ' ' . $inscription['prenom']) ?>
    · <?= e($inscription['libelle']) ?>
    · <?= e($inscription['anne_academique']) ?></p>

<p><strong>Moyenne annuelle</strong> <?= e($moyenne($moyenneAnnuelle)) ?></p>
<?php if ($semestres === []): ?>
    <p>Aucun semestre pour cette année académique.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Semestre</th><th scope="col">Moyenne</th><th scope="col" class="releve-actions">Relevé</th></tr></thead>
            <tbody>
            <?php foreach ($semestres as $semestre): ?>
                <tr>
                    <th scope="row"><?= e($semestre['semestre']) ?></th>
                    <td><?= e($moyenne($semestre['moyenne'])) ?></td>
                    <td class="releve-actions"><a href="/releves/inscriptions/<?= (int) $idInscription ?>?semestre=<?= (int) $semestre['id_semestre'] ?>">Voir le relevé</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<p><a class="btn btn--ghost" href="/inscriptions">Retour aux inscriptions</a></p>
</article>
