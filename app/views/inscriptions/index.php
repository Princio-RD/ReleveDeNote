<h1><?= e($tr('Inscriptions')) ?></h1>

<p class="lead">Filtrez les inscriptions par classe et année académique.</p>
<?php if ($retard): ?>
	<p class="lead">Inscriptions brouillon créées depuis au moins <?= \app\models\InscriptionModel::DELAI_BROUILLON_RETARD ?> jours.</p>
	<p><a class="btn btn--ghost" href="/inscriptions">Afficher toutes les inscriptions</a></p>
<?php endif; ?>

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
	<div class="field">
		<label for="statut">Statut</label>
		<select id="statut" name="statut">
			<option value="">Tous les statuts</option>
			<?php foreach ($statuts as $code => $libelle): ?>
				<option value="<?= e($code) ?>"<?= $code === $statutSelectionne ? ' selected' : '' ?>><?= e($libelle) ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="field">
		<label for="tri">Trier par</label>
		<select id="tri" name="tri">
			<?php foreach (['recentes' => 'Année (récente)', 'annee' => 'Année (ancienne)', 'etudiant' => 'Étudiant', 'matricule' => 'Matricule', 'classe' => 'Classe'] as $option => $libelle): ?>
				<option value="<?= e($option) ?>"<?= $option === $tri ? ' selected' : '' ?>><?= e($libelle) ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<button class="btn btn--ghost" type="submit">Appliquer</button>
	<a class="btn btn--ghost" href="/inscriptions">Effacer</a>
</form>

<?php if ($inscriptions === []): ?>
	<p class="empty">Aucune inscription ne correspond aux filtres sélectionnés.</p>
<?php else: ?>
	<?php
	$filters = array_filter([
		'classe' => $classeSelectionnee,
		'annee' => $anneeSelectionnee,
		'tri' => $tri,
		'statut' => $statutSelectionne,
		'retard' => $retard ? 1 : null,
	], static fn ($value): bool => $value !== null);
	?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th scope="col">Matricule</th>
					<th scope="col">Étudiant</th>
					<th scope="col">Classe</th>
					<th scope="col">Année académique</th>
					<th scope="col">Créée le (UTC)</th>
					<th scope="col">Statut</th>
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
						<td><?= e($inscription['date_creation']) ?></td>
						<td>
							<span class="badge"><?= e($statuts[$inscription['statut']]) ?></span>
							<?php if ($transitions[$inscription['statut']] !== []): ?>
								<form class="actions" method="post" action="/inscriptions/<?= (int) $inscription['id_inscription'] ?>/statut?<?= e(http_build_query($filters + ['page' => $page])) ?>">
									<?= csrf_field() ?>
									<input type="hidden" name="actuel" value="<?= e($inscription['statut']) ?>">
									<select name="suivant" aria-label="Nouveau statut pour <?= e($inscription['matricule']) ?>" required>
										<option value="">Changer le statut</option>
										<?php foreach ($transitions[$inscription['statut']] as $suivant): ?>
											<option value="<?= e($suivant) ?>"><?= e($statuts[$suivant]) ?></option>
										<?php endforeach; ?>
									</select>
									<button class="btn btn--ghost btn--small" type="submit">Appliquer</button>
								</form>
							<?php endif; ?>
						</td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/inscriptions/<?= (int) $inscription['id_inscription'] ?>">Historique</a>
							<?php if (in_array($inscription['statut'], ['validee', 'cloturee'], true)): ?>
								<a class="btn btn--ghost btn--small" href="/releves/inscriptions/<?= (int) $inscription['id_inscription'] ?>">Relevé</a>
							<?php endif; ?>
							<a class="btn btn--ghost btn--small" href="/inscriptions/<?= (int) $inscription['id_inscription'] ?>/modifier">Modifier</a>
							<a class="btn btn--danger btn--small" href="/inscriptions/<?= (int) $inscription['id_inscription'] ?>/supprimer">Supprimer</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ($pages > 1): ?>
		<nav class="pagination" aria-label="Pagination des inscriptions">
			<span><?= (int) $total ?> résultat(s)</span>
			<?php for ($i = 1; $i <= $pages; $i++): ?>
				<a class="btn btn--ghost btn--small" href="/inscriptions?<?= e(http_build_query($filters + ['page' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
			<?php endfor; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
