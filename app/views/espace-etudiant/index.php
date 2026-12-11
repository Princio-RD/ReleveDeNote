<header class="page-header">
	<div>
		<p class="eyebrow">Espace étudiant</p>
		<h1><?= e($tr('Bonjour')) ?> <?= e($etudiant['prenom']) ?> <?= e($etudiant['nom']) ?></h1>
		<p class="muted">Matricule <?= e($etudiant['matricule']) ?></p>
	</div>
	<a class="btn" href="/mon-espace/notes">Consulter mes notes</a>
</header>

<?php if ($derniereAnnee !== null): ?>
	<section class="card">
		<h2>Moyenne annuelle · <?= e($derniereAnnee) ?></h2>
		<p><?= $derniereMoyenne === null ? 'Non calculée' : e(number_format($derniereMoyenne, 2, ',', ' ')) . ' / 20' ?></p>
	</section>
<?php endif; ?>

<section class="card">
	<h2>Mes inscriptions</h2>
	<?php if ($inscriptions === []): ?>
		<p class="empty">Aucune inscription n’est associée à votre dossier étudiant.</p>
	<?php else: ?>
		<div class="table-wrap">
			<table class="table">
				<thead><tr><th>Année académique</th><th>Classe</th></tr></thead>
				<tbody>
					<?php foreach ($inscriptions as $inscription): ?>
						<tr>
							<td><?= e($inscription['anne_academique']) ?></td>
							<td><?= e($inscription['classe']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>

<section class="card">
	<div class="section-heading">
		<h2>Dernières notes</h2>
		<span class="muted"><?= (int) $nombreNotes ?> note<?= $nombreNotes === 1 ? '' : 's' ?> au total</span>
	</div>
	<?php if ($dernieresNotes === []): ?>
		<p class="empty">Aucune note n’est disponible pour le moment.</p>
	<?php else: ?>
		<div class="table-wrap">
			<table class="table">
				<thead><tr><th>Année / semestre</th><th>Matière</th><th>Évaluation</th><th>Note / 20</th></tr></thead>
				<tbody>
					<?php foreach ($dernieresNotes as $note): ?>
						<tr>
							<td><?= e($note['annee'] . ' — ' . $note['semestre']) ?></td>
							<td><?= e($note['matiere']) ?></td>
							<td><?= e($note['type_evaluation'] . ' — ' . $note['date_evaluation']) ?></td>
							<td><?= e(number_format((float) $note['note'], 2, ',', ' ')) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>

<div class="alert alert--info" role="status">
	Le relevé personnel et le rang seront disponibles prochainement.
</div>
