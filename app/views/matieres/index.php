<h1>Matières</h1>

<?php
/**
 * Liste et formulaire des matières.
 *
 * @var list<array<string, mixed>> $matieres
 * @var array<string, mixed>|null  $modifie
 */
$modifie = $modifie ?? null;
?>

<?php if ($matieres === []): ?>
	<p class="empty">Aucune matière enregistrée.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th>Libellé</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($matieres as $matiere): ?>
					<tr>
						<td><?= e($matiere['libelle']) ?></td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/matieres?modifier=<?= (int) $matiere['id_matiere'] ?>">Modifier</a>
							<form class="inline" method="post" action="/matieres/supprimer">
								<?= csrf_field() ?>
								<input type="hidden" name="id" value="<?= (int) $matiere['id_matiere'] ?>">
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
	<h2><?= $modifie === null ? 'Ajouter une matière' : 'Modifier une matière' ?></h2>

	<form method="post" action="/matieres/enregistrer">
		<?= csrf_field() ?>
		<input type="hidden" name="id" value="<?= $modifie === null ? 0 : (int) $modifie['id_matiere'] ?>">

		<div class="field">
			<label for="libelle">Libellé</label>
			<input id="libelle" name="libelle" value="<?= e($modifie['libelle'] ?? '') ?>" required>
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer</button>
			<?php if ($modifie !== null): ?>
				<a class="btn btn--ghost" href="/matieres">Annuler</a>
			<?php endif; ?>
		</div>
	</form>
</section>
