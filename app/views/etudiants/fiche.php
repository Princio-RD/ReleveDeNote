<nav aria-label="Fil d’Ariane"><a href="/etudiants">Étudiants</a> / Fiche étudiant</nav>
<h1>Fiche étudiant</h1>

<section class="card">
	<dl class="details">
		<dt>Matricule</dt><dd><?= e($etudiant['matricule']) ?></dd>
		<dt>Nom</dt><dd><?= e($etudiant['nom']) ?></dd>
		<dt>Prénom</dt><dd><?= e($etudiant['prenom']) ?></dd>
		<dt>Date de naissance</dt><dd><?= e($etudiant['date_naissance']) ?></dd>
	</dl>
</section>

<section class="card">
	<h2>Inscriptions</h2>
	<?php if ($inscriptions === []): ?>
		<p class="empty">Cet étudiant n’est inscrit dans aucune classe.</p>
	<?php else: ?>
		<div class="table-wrap">
			<table class="table">
				<thead><tr><th>Année</th><th>Classe</th></tr></thead>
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

<a class="btn btn--ghost" href="/etudiants">Retour à la liste</a>
