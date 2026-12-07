<h1>Classes</h1>

<?php
/**
 * Liste et formulaire des classes.
 *
 * @var list<array<string, mixed>> $classes
 * @var array<string, mixed>|null  $modifie
 */
$modifie = $modifie ?? null;
?>

<?php if ($classes === []): ?>
	<p class="empty">Aucune classe enregistrée.</p>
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
				<?php foreach ($classes as $classe): ?>
					<tr>
						<td><?= e($classe['libelle']) ?></td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/classes?modifier=<?= (int) $classe['id_classe'] ?>">Modifier</a>
							<form class="inline" method="post" action="/classes/supprimer">
								<?= csrf_field() ?>
								<input type="hidden" name="id" value="<?= (int) $classe['id_classe'] ?>">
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
	<h2><?= $modifie === null ? 'Ajouter une classe' : 'Modifier une classe' ?></h2>

	<form method="post" action="/classes/enregistrer">
		<?= csrf_field() ?>
		<input type="hidden" name="id" value="<?= $modifie === null ? 0 : (int) $modifie['id_classe'] ?>">

		<div class="field">
			<label for="libelle">Libellé</label>
			<input id="libelle" name="libelle" value="<?= e($modifie['libelle'] ?? '') ?>" required>
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer</button>
			<?php if ($modifie !== null): ?>
				<a class="btn btn--ghost" href="/classes">Annuler</a>
			<?php endif; ?>
		</div>
	</form>
</section>
