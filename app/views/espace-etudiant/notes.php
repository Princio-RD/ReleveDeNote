<header class="page-header">
	<div>
		<p class="eyebrow">Espace étudiant</p>
		<h1><?= e($tr('Mes notes')) ?></h1>
		<p class="muted">Seules les notes liées à votre compte sont affichées.</p>
	</div>
</header>

<section class="card">
	<form method="get" action="/mon-espace/notes" class="filter-form">
		<div class="field">
			<label for="semestre">Semestre</label>
			<select id="semestre" name="semestre">
				<option value="">Tous les semestres</option>
				<?php foreach ($semestres as $semestre): ?>
					<option value="<?= (int) $semestre['id_semestre'] ?>"<?= (string) $semestre['id_semestre'] === (string) ($semestreSelectionne ?? '') ? ' selected' : '' ?>>
						<?= e($semestre['libelle'] . ' — ' . $semestre['annee_academique']) ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="field">
			<label for="matiere">Matière</label>
			<select id="matiere" name="matiere">
				<option value="">Toutes les matières</option>
				<?php foreach ($matieres as $matiere): ?>
					<option value="<?= (int) $matiere['id_matiere'] ?>"<?= (string) $matiere['id_matiere'] === (string) ($matiereSelectionnee ?? '') ? ' selected' : '' ?>>
						<?= e($matiere['libelle']) ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<button class="btn btn--ghost" type="submit">Filtrer</button>
	</form>
</section>

<section class="card">
	<?php if ($notes === []): ?>
		<p class="empty">Aucune note ne correspond à ces filtres.</p>
	<?php else: ?>
		<div class="table-wrap">
			<table class="table">
				<thead><tr><th>Année</th><th>Semestre</th><th>Classe</th><th>Matière</th><th>Évaluation</th><th>Note / 20</th></tr></thead>
				<tbody>
					<?php foreach ($notes as $note): ?>
						<tr>
							<td><?= e($note['annee']) ?></td>
							<td><?= e($note['semestre']) ?></td>
							<td><?= e($note['classe']) ?></td>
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

<?php if ($pages > 1): ?>
	<nav class="pagination" aria-label="Pagination des notes">
		<span>Page <?= (int) $page ?> sur <?= (int) $pages ?> — <?= (int) $total ?> résultat<?= $total === 1 ? '' : 's' ?></span>
		<div>
			<?php if ($page > 1): ?>
				<a class="btn btn--ghost" href="/mon-espace/notes?<?= e(http_build_query(array_filter([
					'semestre' => $semestreSelectionne,
					'matiere' => $matiereSelectionnee,
					'page' => $page - 1,
				], static fn ($value): bool => $value !== null))) ?>">Précédent</a>
			<?php endif; ?>
			<?php if ($page < $pages): ?>
				<a class="btn btn--ghost" href="/mon-espace/notes?<?= e(http_build_query(array_filter([
					'semestre' => $semestreSelectionne,
					'matiere' => $matiereSelectionnee,
					'page' => $page + 1,
				], static fn ($value): bool => $value !== null))) ?>">Suivant</a>
			<?php endif; ?>
		</div>
	</nav>
<?php endif; ?>

<a class="btn btn--ghost" href="/mon-espace">Retour à mon espace</a>
