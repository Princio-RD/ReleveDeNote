<h1><?= $definitif ? 'Supprimer définitivement la note' : 'Archiver la note' ?></h1>

<section class="card">
	<p><strong><?= e($note['nom'] . ' ' . $note['prenom']) ?></strong> — <?= e($note['matricule']) ?></p>
	<p><?= e($note['matiere'] . ' — ' . $note['semestre'] . ' — ' . $note['annee']) ?></p>
	<p><?= e($note['type_evaluation'] . ' du ' . $note['date_evaluation'] . ' — ' . $note['note']) ?>/20</p>
	<p><?= $definitif ? 'Voulez-vous supprimer définitivement cette note ?' : 'La note sera retirée des listes, relevés et calculs de moyenne.' ?></p>

	<form method="post">
		<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
		<div class="form-actions">
			<button class="btn btn--danger" type="submit"><?= $definitif ? 'Confirmer la suppression' : 'Confirmer l’archivage' ?></button>
			<a class="btn btn--ghost" href="<?= $definitif ? '/notes?archives=1' : '/notes' ?>">Annuler</a>
		</div>
	</form>
</section>
