<nav aria-label="Fil d’Ariane"><a href="/matieres">Matières</a> / <?= e($matiere['libelle']) ?></nav>
<h1><?= e($matiere['libelle']) ?></h1>

<section class="card">
	<h2>Semestres et coefficients</h2>
	<?php if ($semestres === []): ?>
		<p class="empty">Cette matière ne figure dans aucun semestre.</p>
	<?php else: ?>
		<div class="table-wrap">
			<table class="table">
				<thead>
					<tr><th scope="col">Semestre</th><th scope="col">Année académique</th><th scope="col">Coefficient</th></tr>
				</thead>
				<tbody>
					<?php foreach ($semestres as $semestre): ?>
						<tr>
							<td><?= e($semestre['libelle']) ?></td>
							<td><?= e($semestre['annee_academique']) ?></td>
							<td><?= e((string) $semestre['coefficient']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
	<a class="btn btn--ghost" href="/matieres?modifier=<?= (int) $matiere['id_matiere'] ?>">Modifier la matière</a>
</section>
