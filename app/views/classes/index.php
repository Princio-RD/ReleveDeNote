<h1>Classes</h1>

<?php
/**
 * Liste et formulaire des classes.
 *
 * @var list<array<string, mixed>> $classes
 * @var array<string, mixed>|null  $modifie
 */
$modifie = $modifie ?? null;
$idFormulaire = (int) old_input('id', $modifie['id_classe'] ?? 0);
$libelleFormulaire = old_input('libelle', $modifie['libelle'] ?? '');
$capaciteFormulaire = old_input('capacite', $modifie['capacite'] ?? '');
?>

<?php if ($alertePlaces ?? false): ?>
	<p class="lead">
		Classes ayant <?= \app\models\ClasseModel::SEUIL_PLACES_FAIBLES ?> places restantes ou moins
		pour l’année <?= e($anneeAlerte) ?>.
	</p>
	<p><a class="btn btn--ghost" href="/classes">Afficher toutes les classes</a></p>
<?php endif; ?>

<?php if ($classes === []): ?>
	<p class="empty">Aucune classe enregistrée.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th>Libellé</th>
					<th>Capacité</th>
					<?php if ($alertePlaces ?? false): ?>
						<th>Effectif (année sélectionnée)</th>
						<th>Places restantes</th>
					<?php endif; ?>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($classes as $classe): ?>
					<tr>
						<td><?= e($classe['libelle']) ?></td>
						<td><?= $classe['capacite'] === null ? 'Non définie' : (int) $classe['capacite'] ?></td>
						<?php if ($alertePlaces ?? false): ?>
							<td><?= (int) $classe['effectif'] ?></td>
							<td><?= (int) $classe['places_restantes'] ?></td>
						<?php endif; ?>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/classes?modifier=<?= (int) $classe['id_classe'] ?>">Modifier</a>
							<a class="btn btn--danger btn--small" href="/classes/<?= (int) $classe['id_classe'] ?>/supprimer">Supprimer</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<section class="card">
	<h2><?= $idFormulaire === 0 ? 'Ajouter une classe' : 'Modifier une classe' ?></h2>

	<form method="post" action="/classes/enregistrer">
		<?= csrf_field() ?>
		<input type="hidden" name="id" value="<?= $idFormulaire ?>">

		<div class="field">
			<label for="libelle">Libellé</label>
			<input id="libelle" name="libelle" value="<?= e($libelleFormulaire) ?>" required>
		</div>
		<div class="field">
			<label for="capacite">Capacité maximale (facultative)</label>
			<input id="capacite" name="capacite" type="number" min="1" step="1" value="<?= e($capaciteFormulaire) ?>">
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer</button>
			<?php if ($idFormulaire > 0): ?>
				<a class="btn btn--ghost" href="/classes">Annuler</a>
			<?php endif; ?>
		</div>
	</form>
</section>
