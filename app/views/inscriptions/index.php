<h1>Inscriptions</h1>

<p class="lead">Filtrez les inscriptions par classe et année académique.</p>

<div class="page-head">
	<a class="btn" href="/inscriptions/creer">Nouvelle inscription</a>
	<span class="muted"><?= (int) $total ?> résultat(s)</span>
</div>

<form class="search list-filters" method="get" action="/inscriptions">
	<div class="field">
		<label for="classe">Classe</label>
		<select id="classe" name="classe">
			<option value="">Toutes les classes</option>
			<?php foreach ($classes as $classe): ?>
				<option value="<?= (int) $classe['id_classe'] ?>"<?= (int) $classe['id_classe'] === $classeSelectionnee ? ' selected' : '' ?>>
					<?= e($classe['libelle']) ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="field">
		<label for="annee">Année académique</label>
		<select id="annee" name="annee">
			<option value="">Toutes les années</option>
			<?php foreach ($annees as $annee): ?>
				<option value="<?= e($annee) ?>"<?= $annee === $anneeSelectionnee ? ' selected' : '' ?>><?= e($annee) ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<button class="btn btn--ghost" type="submit">Filtrer</button>
	<a class="btn btn--ghost" href="/inscriptions">Effacer</a>
</form>

<?php if ($inscriptions === []): ?>
	<p class="empty">Aucune inscription ne correspond aux filtres sélectionnés.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th scope="col">Matricule</th>
					<th scope="col">Étudiant</th>
					<th scope="col">Classe</th>
					<th scope="col">Année académique</th>
					<th scope="col">Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($inscriptions as $inscription): ?>
					<tr>
						<td><?= e($inscription['matricule']) ?></td>
						<td><?= e($inscription['nom'] . ' ' . $inscription['prenom']) ?></td>
						<td><?= e($inscription['libelle']) ?></td>
						<td><?= e($inscription['annee_academique']) ?></td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/releves/inscriptions/<?= (int) $inscription['id_inscription'] ?>">Relevé</a>
							<a class="btn btn--ghost btn--small" href="/inscriptions/<?= (int) $inscription['id_inscription'] ?>/modifier">Modifier</a>
							<a class="btn btn--danger btn--small" href="/inscriptions/<?= (int) $inscription['id_inscription'] ?>/supprimer">Supprimer</a>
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
			'annee' => $anneeSelectionnee,
		], static fn ($value): bool => $value !== null);
		?>
		<nav class="pagination" aria-label="Pagination des inscriptions">
			<span><?= (int) $total ?> résultat(s)</span>
			<?php for ($i = 1; $i <= $pages; $i++): ?>
				<a class="btn btn--ghost btn--small" href="/inscriptions?<?= e(http_build_query($filters + ['page' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
			<?php endfor; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
