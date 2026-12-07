<h1>Semestres</h1>

<?php
/**
 * Liste et formulaire des semestres.
 *
 * @var list<array<string, mixed>> $semestres
 * @var array<string, mixed>|null  $modifie
 */
$modifie = $modifie ?? null;
$idFormulaire = (int) old_input('id', $modifie['id_semestre'] ?? 0);
$libelleFormulaire = old_input('libelle', $modifie['libelle'] ?? '');
$anneeFormulaire = old_input('annee_academique', $modifie['annee_academique'] ?? '');
?>

<?php if ($semestres === []): ?>
	<p class="empty">Aucun semestre enregistré.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th>Libellé</th>
					<th>Année académique</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($semestres as $semestre): ?>
					<tr>
						<td><?= e($semestre['libelle']) ?></td>
						<td><?= e($semestre['annee_academique']) ?></td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/semestres?modifier=<?= (int) $semestre['id_semestre'] ?>">Modifier</a>
							<a class="btn btn--ghost btn--small" href="/matieres-semestres?semestre=<?= (int) $semestre['id_semestre'] ?>">Maquette</a>
							<a class="btn btn--danger btn--small" href="/semestres/<?= (int) $semestre['id_semestre'] ?>/supprimer">Supprimer</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<section class="card">
	<h2><?= $idFormulaire === 0 ? 'Ajouter un semestre' : 'Modifier un semestre' ?></h2>

	<form method="post" action="/semestres/enregistrer">
		<?= csrf_field() ?>
		<input type="hidden" name="id" value="<?= $idFormulaire ?>">

		<div class="grid">
			<div class="field">
				<label for="libelle">Libellé</label>
				<input id="libelle" name="libelle" value="<?= e($libelleFormulaire) ?>" placeholder="Semestre 1" required>
			</div>
			<div class="field">
				<label for="annee_academique">Année académique</label>
				<input id="annee_academique" name="annee_academique" value="<?= e($anneeFormulaire) ?>" placeholder="2025-2026" pattern="\d{4}-\d{4}" required>
			</div>
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer</button>
			<?php if ($idFormulaire > 0): ?>
				<a class="btn btn--ghost" href="/semestres">Annuler</a>
			<?php endif; ?>
		</div>
	</form>
</section>
