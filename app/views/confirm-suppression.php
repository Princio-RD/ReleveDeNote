<?php
/**
 * @var string $titre
 * @var string $element
 * @var string $action
 * @var int $id
 * @var string $champ
 * @var int $id_semestre
 */
$idSemestre = $id_semestre ?? 0;
?>
<h1><?= e($titre) ?></h1>

<section class="card">
	<p>Confirmez-vous la suppression de <strong><?= e($element) ?></strong> ?</p>
	<p class="muted">Cette action peut être refusée si des données sont encore liées à cet élément.</p>
	<form method="post" action="<?= e($action) ?>">
		<?= csrf_field() ?>
		<input type="hidden" name="<?= e($champ) ?>" value="<?= (int) $id ?>">
		<?php if ($idSemestre > 0): ?>
			<input type="hidden" name="id_semestre" value="<?= (int) $idSemestre ?>">
		<?php endif; ?>
		<div class="form-actions">
			<button class="btn btn--danger" type="submit">Oui, supprimer</button>
			<a class="btn btn--ghost" href="javascript:history.back()">Annuler</a>
		</div>
	</form>
</section>
