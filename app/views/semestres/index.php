<h1>Semestres</h1>

<?php
/**
 * Liste et formulaire des semestres.
 *
 * @var list<array<string, mixed>> $semestres
 * @var array<string, mixed>|null  $modifie
 */
$modifie = $modifie ?? null;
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
							<form class="inline" method="post" action="/semestres/supprimer">
								<?= csrf_field() ?>
								<input type="hidden" name="id" value="<?= (int) $semestre['id_semestre'] ?>">
								<button class="btn btn--danger btn--small" type="submit">Supprimer</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<section class="card">
	<h2><?= $modifie === null ? 'Ajouter un semestre' : 'Modifier un semestre' ?></h2>

	<form method="post" action="/semestres/enregistrer">
		<?= csrf_field() ?>
		<input type="hidden" name="id" value="<?= $modifie === null ? 0 : (int) $modifie['id_semestre'] ?>">

		<div class="grid">
			<div class="field">
				<label for="libelle">Libellé</label>
				<input id="libelle" name="libelle" value="<?= e($modifie['libelle'] ?? '') ?>" placeholder="Semestre 1" required>
			</div>
			<div class="field">
				<label for="annee_academique">Année académique</label>
				<input id="annee_academique" name="annee_academique" value="<?= e($modifie['annee_academique'] ?? '') ?>" placeholder="2025-2026" pattern="\d{4}-\d{4}" required>
			</div>
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer</button>
			<?php if ($modifie !== null): ?>
				<a class="btn btn--ghost" href="/semestres">Annuler</a>
			<?php endif; ?>
		</div>
	</form>
</section>
