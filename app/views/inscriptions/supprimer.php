<h1>Supprimer l’inscription</h1>

<section class="card">
	<p>
		<strong><?= e($inscription['nom'] . ' ' . $inscription['prenom']) ?></strong>
		— <?= e($inscription['libelle']) ?>
		— <?= e($inscription['anne_academique']) ?>
	</p>

	<?php if ($erreur !== null): ?>
		<div class="alert alert--error" role="alert"><?= e($erreur) ?></div>
		<a class="btn btn--ghost" href="/inscriptions">Retour à la liste</a>
	<?php else: ?>
		<p>Voulez-vous supprimer définitivement cette inscription ?</p>
		<form method="post">
			<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
			<div class="form-actions">
				<button class="btn btn--danger" type="submit">Confirmer la suppression</button>
				<a class="btn btn--ghost" href="/inscriptions">Annuler</a>
			</div>
		</form>
	<?php endif; ?>
</section>
