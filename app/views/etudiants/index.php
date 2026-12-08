<h1>Étudiants</h1>

<?php
/**
 * Liste et formulaire des étudiants.
 *
 * @var list<array<string, mixed>> $etudiants
 * @var string                     $recherche
 * @var array<string, mixed>|null  $modifie
 */
$modifie = $modifie ?? null;
$idFormulaire = (int) old_input('id', $modifie['id_etudiant'] ?? 0);
$matriculeFormulaire = old_input('matricule', $modifie['matricule'] ?? '');
$nomFormulaire = old_input('nom', $modifie['nom'] ?? '');
$prenomFormulaire = old_input('prenom', $modifie['prenom'] ?? '');
$naissanceFormulaire = old_input('date_naissance', $modifie['date_naissance'] ?? '');
?>

<div class="page-head">
	<a class="btn btn--ghost btn--small" href="/etudiants/importer">Importer CSV</a>
	<form class="search" method="get" action="/etudiants" data-recherche-differee>
		<input type="search" name="q" value="<?= e($recherche ?? '') ?>" placeholder="Nom, prénom ou matricule" aria-label="Rechercher un étudiant">
		<button class="btn btn--ghost btn--small" type="submit">Rechercher</button>
	</form>
</div>

<?php if ($etudiants === []): ?>
	<p class="empty">Aucun étudiant enregistré.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th>Matricule</th>
					<th>Nom</th>
					<th>Prénom</th>
					<th>Naissance</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($etudiants as $etudiant): ?>
					<tr>
						<td><?= e($etudiant['matricule']) ?></td>
						<td><?= e($etudiant['nom']) ?></td>
						<td><?= e($etudiant['prenom']) ?></td>
						<td><?= e($etudiant['date_naissance']) ?></td>
						<td class="actions">
							<a class="btn btn--ghost btn--small" href="/etudiants/<?= (int) $etudiant['id_etudiant'] ?>">Fiche</a>
							<a class="btn btn--ghost btn--small" href="/etudiants?modifier=<?= (int) $etudiant['id_etudiant'] ?>">Modifier</a>
							<a class="btn btn--danger btn--small" href="/etudiants/<?= (int) $etudiant['id_etudiant'] ?>/supprimer">Supprimer</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<nav class="pagination" aria-label="Pagination des étudiants">
		<span><?= (int) $total ?> résultat(s)</span>
		<?php if ($pages > 1): ?>
			<?php for ($i = 1; $i <= $pages; $i++): ?>
				<a class="btn btn--ghost btn--small" href="/etudiants?page=<?= $i ?>&amp;q=<?= urlencode($recherche) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
			<?php endfor; ?>
		<?php endif; ?>
	</nav>
<?php endif; ?>

<section class="card">
	<h2><?= $idFormulaire === 0 ? 'Ajouter un étudiant' : 'Modifier un étudiant' ?></h2>

	<form method="post" action="/etudiants/enregistrer">
		<?= csrf_field() ?>
		<input type="hidden" name="id" value="<?= $idFormulaire ?>">
		<input type="hidden" name="q" value="<?= e($recherche ?? '') ?>">
		<input type="hidden" name="page" value="<?= (int) $page ?>">

		<div class="grid">
			<div class="field">
				<label for="matricule">Matricule</label>
				<input id="matricule" name="matricule" value="<?= e($matriculeFormulaire) ?>" required>
			</div>
			<div class="field">
				<label for="nom">Nom</label>
				<input id="nom" name="nom" value="<?= e($nomFormulaire) ?>" required>
			</div>
			<div class="field">
				<label for="prenom">Prénom</label>
				<input id="prenom" name="prenom" value="<?= e($prenomFormulaire) ?>" required>
			</div>
			<div class="field">
				<label for="date_naissance">Date de naissance</label>
				<input id="date_naissance" type="date" name="date_naissance" value="<?= e($naissanceFormulaire) ?>" required>
			</div>
		</div>

		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer</button>
			<?php if ($idFormulaire > 0): ?>
				<a class="btn btn--ghost" href="/etudiants">Annuler</a>
			<?php endif; ?>
		</div>
	</form>
</section>
