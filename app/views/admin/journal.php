<h1><?= e($tr('Journal des actions sensibles')) ?></h1>

<form class="search list-filters" method="get" action="/admin/journal">
	<div class="field">
		<label for="action">Action</label>
		<select name="action" id="action">
			<option value="">Toutes les actions</option>
			<?php foreach ($actions as $cle => $libelle): ?>
				<option value="<?= e($cle) ?>"<?= $filtres['action'] === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="field">
		<label for="utilisateur">Numéro du compte</label>
		<input type="number" min="1" name="utilisateur" id="utilisateur" value="<?= e($filtres['utilisateur']) ?>">
	</div>
	<div class="field">
		<label for="date">Date (heure de Nairobi)</label>
		<input type="date" name="date" id="date" value="<?= e($filtres['date']) ?>">
	</div>
	<button class="btn btn--ghost" type="submit">Filtrer</button>
	<a class="btn btn--ghost" href="/admin/journal">Effacer</a>
</form>

<?php if ($evenements === []): ?>
	<p class="empty">Aucune action ne correspond aux filtres.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr><th scope="col">Date (heure de Nairobi)</th><th scope="col">Action</th><th scope="col">Auteur</th><th scope="col">Cible</th></tr>
			</thead>
			<tbody>
				<?php foreach ($evenements as $evenement): ?>
					<tr>
						<td><?= e($evenement['date_affichee']) ?></td>
						<td><?= e($actions[$evenement['action']]) ?></td>
						<td><?= e($evenement['id_acteur'] === null ? '—' : ($evenement['acteur'] ?? 'Compte') . ' #' . $evenement['id_acteur']) ?></td>
						<td>
							<?php if ($evenement['id_cible'] !== null): ?>
								<?= e(($evenement['compte'] ?? str_replace('_', ' ', $evenement['type_cible'])) . ' #' . $evenement['id_cible']) ?>
							<?php else: ?>
								—
							<?php endif; ?>
							<?php if ($evenement['ancien_role'] !== null): ?>
								<span><?= e($evenement['ancien_role'] . ' → ' . $evenement['nouveau_role']) ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php $query = array_filter($filtres, static fn (string $valeur): bool => $valeur !== ''); ?>
	<nav class="pagination" aria-label="Pagination du journal">
		<?php if ($page > 1): ?>
			<a class="btn btn--ghost btn--small" href="/admin/journal?<?= e(http_build_query($query + ['page' => $page - 1])) ?>">Précédente</a>
		<?php endif; ?>
		<span>Page <?= $page ?> sur <?= $pages ?> · <?= $total ?> événements</span>
		<?php if ($page < $pages): ?>
			<a class="btn btn--ghost btn--small" href="/admin/journal?<?= e(http_build_query($query + ['page' => $page + 1])) ?>">Suivante</a>
		<?php endif; ?>
	</nav>
<?php endif; ?>
