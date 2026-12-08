<nav aria-label="Fil d’Ariane"><a href="/notes">Notes</a> / <?= e($titre) ?></nav>
<h1><?= e($titre) ?></h1>

<?php
$erreurChamp = static function (string $champ) use ($erreurs): void {
	if (isset($erreurs[$champ])) {
		?><p class="alert alert--error" id="<?= e($champ) ?>-erreur"><?= e($erreurs[$champ]) ?></p><?php
	}
};
$attributsErreur = static fn (string $champ): string => isset($erreurs[$champ])
	? ' aria-invalid="true" aria-describedby="' . e($champ) . '-erreur"'
	: '';
?>

<?php if ($erreurs !== []): ?>
	<div class="alert alert--error" role="alert">
		<p>Vérifiez les informations suivantes :</p>
		<ul>
			<?php foreach ($erreurs as $erreur): ?>
				<li><?= e($erreur) ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<section class="card">
	<form method="post">
		<input type="hidden" name="csrf" value="<?= e($csrf) ?>">

		<div class="grid">
			<div class="field">
				<label for="inscription">Inscription</label>
				<select id="inscription" name="inscription"<?= $attributsErreur('inscription') ?> required>
					<option value="">Sélectionner une inscription</option>
					<?php foreach ($inscriptions as $inscription): ?>
						<option value="<?= (int) $inscription['id_inscription'] ?>"<?= (string) $inscription['id_inscription'] === ($valeurs['inscription'] ?? '') ? ' selected' : '' ?>>
							<?= e($inscription['nom'] . ' ' . $inscription['prenom'] . ' — ' . $inscription['matricule'] . ' — ' . $inscription['classe'] . ' — ' . $inscription['annee']) ?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php $erreurChamp('inscription'); ?>
			</div>
			<div class="field">
				<label for="matiere_semestre">Matière-semestre</label>
				<select id="matiere_semestre" name="matiere_semestre"<?= $attributsErreur('matiere_semestre') ?> required>
					<option value="">Sélectionner une matière-semestre</option>
					<?php foreach ($matieresSemestres as $matiere): ?>
						<option value="<?= (int) $matiere['id_matiere_semestre'] ?>"<?= (string) $matiere['id_matiere_semestre'] === ($valeurs['matiere_semestre'] ?? '') ? ' selected' : '' ?>>
							<?= e($matiere['matiere'] . ' — ' . $matiere['semestre'] . ' — ' . $matiere['annee']) ?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php $erreurChamp('matiere_semestre'); ?>
			</div>
			<div class="field">
				<label for="note">Note sur 20</label>
				<input id="note" name="note" type="text" inputmode="decimal" value="<?= e($valeurs['note'] ?? '') ?>"<?= $attributsErreur('note') ?> required>
				<?php $erreurChamp('note'); ?>
			</div>
			<div class="field">
				<label for="date_evaluation">Date d’évaluation</label>
				<input id="date_evaluation" name="date_evaluation" type="date" value="<?= e($valeurs['date_evaluation'] ?? '') ?>"<?= $attributsErreur('date_evaluation') ?> required>
				<?php $erreurChamp('date_evaluation'); ?>
			</div>
			<div class="field">
				<label for="type_evaluation">Type d’évaluation</label>
				<input id="type_evaluation" name="type_evaluation" value="<?= e($valeurs['type_evaluation'] ?? '') ?>" placeholder="Devoir, examen…"<?= $attributsErreur('type_evaluation') ?> required>
				<?php $erreurChamp('type_evaluation'); ?>
			</div>
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer la note</button>
			<a class="btn btn--ghost" href="/notes">Annuler</a>
		</div>
	</form>
</section>
