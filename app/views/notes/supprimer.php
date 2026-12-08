<h1>Supprimer la note</h1>

<section class="card">
	<p><strong><?= e($note['nom'] . ' ' . $note['prenom']) ?></strong> — <?= e($note['matricule']) ?></p>
	<p><?= e($note['matiere'] . ' — ' . $note['semestre'] . ' — ' . $note['annee']) ?></p>
	<p><?= e($note['type_evaluation'] . ' du ' . $note['date_evaluation'] . ' — ' . $note['note']) ?>/20</p>
	<p>Voulez-vous supprimer définitivement cette note ?</p>

	<form method="post">
		<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
		<div class="form-actions">
			<button class="btn btn--danger" type="submit">Confirmer la suppression</button>
			<a class="btn btn--ghost" href="/notes">Annuler</a>
		</div>
	</form>
</section>
