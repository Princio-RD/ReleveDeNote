<h1>Notes</h1>

<p class="lead">Consultez et filtrez les évaluations enregistrées par étudiant, classe, semestre ou matière.</p>

<div class="page-head">
	<div class="actions">
		<a class="btn" href="/notes/creer">Ajouter une note</a>
		<a class="btn btn--ghost" href="/notes/lot">Saisie en lot</a>
	</div>
	<span class="muted"><?= (int) $total ?> résultat(s)</span>
</div>

<form class="search list-filters" method="get" action="/notes">
	<div class="field">
		<label for="classe">Classe</label>
		<select id="classe" name="classe">
			<option value="">Toutes les classes</option>
			<?php foreach ($classes as $classe): ?>
				<option value="<?= (int) $classe['id_classe'] ?>"<?= (int) $classe['id_classe'] === $classeSelectionnee ? ' selected' : '' ?>><?= e($classe['libelle']) ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="field">
		<label for="semestre">Semestre</label>
		<select id="semestre" name="semestre">
			<option value="">Tous les semestres</option>
			<?php foreach ($semestres as $semestre): ?>
				<option value="<?= (int) $semestre['id_semestre'] ?>"<?= (int) $semestre['id_semestre'] === $semestreSelectionne ? ' selected' : '' ?>>
					<?= e($semestre['libelle'] . ' · ' . $semestre['annee_academique']) ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="field">
		<label for="matiere">Matière</label>
		<select id="matiere" name="matiere">
			<option value="">Toutes les matières</option>
			<?php foreach ($matieres as $matiere): ?>
				<option value="<?= (int) $matiere['id_matiere'] ?>"<?= (int) $matiere['id_matiere'] === $matiereSelectionnee ? ' selected' : '' ?>><?= e($matiere['libelle']) ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<button class="btn btn--ghost" type="submit">Filtrer</button>
	<a class="btn btn--ghost" href="/notes">Effacer</a>
</form>

<?php if ($notes === []): ?>
	<p class="empty">Aucune note ne correspond aux filtres sélectionnés.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th scope="col">Matricule</th>
					<th scope="col">Étudiant</th>
					<th scope="col">Classe</th>
					<th scope="col">Année</th>
					<th scope="col">Semestre</th>
					<th scope="col">Matière</th>
					<th scope="col">Évaluation</th>
					<th scope="col">Date</th>
					<th scope="col">Note / 20</th>
					<th scope="col">Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($notes as $note): ?>
					<tr>
						<td><?= e($note['matricule']) ?></td>
						<td><?= e($note['nom'] . ' ' . $note['prenom']) ?></td>
						<td><?= e($note['classe']) ?></td>
						<td><?= e($note['annee']) ?></td>
						<td><?= e($note['semestre']) ?></td>
						<td><?= e($note['matiere']) ?></td>
						<td><?= e($note['type_evaluation']) ?></td>
						<td><?= e($note['date_evaluation']) ?></td>
						<td><?= e($note['note']) ?></td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/notes/<?= (int) $note['id_note'] ?>/modifier">Modifier</a>
							<a class="btn btn--danger btn--small" href="/notes/<?= (int) $note['id_note'] ?>/supprimer">Supprimer</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ($pages > 1): ?>
		<?php
		$filters = array_filter([
			'classe' => $classeSelectionnee,
			'semestre' => $semestreSelectionne,
			'matiere' => $matiereSelectionnee,
		], static fn ($value): bool => $value !== null);
		?>
		<nav class="pagination" aria-label="Pagination des notes">
			<span><?= (int) $total ?> résultat(s)</span>
			<?php for ($i = 1; $i <= $pages; $i++): ?>
				<a class="btn btn--ghost btn--small" href="/notes?<?= e(http_build_query($filters + ['page' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
			<?php endfor; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
