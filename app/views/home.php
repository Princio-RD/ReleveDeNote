<h1>Tableau de bord</h1>

<p class="lead">
	Bienvenue dans l'application de relevé de notes. Les référentiels se gèrent
	depuis le menu : étudiants, classes, matières et semestres.
</p>

<section class="stats" aria-label="Indicateurs de la scolarité">
	<article class="card stat">
		<span class="stat__label">Étudiants</span>
		<span class="stat__value"><?= (int) ($etudiants ?? 0) ?></span>
	</article>
	<article class="card stat">
		<span class="stat__label">Classes</span>
		<span class="stat__value"><?= (int) ($classes ?? 0) ?></span>
	</article>
	<article class="card stat">
		<span class="stat__label">Matières</span>
		<span class="stat__value"><?= (int) ($matieres ?? 0) ?></span>
	</article>
	<article class="card stat">
		<span class="stat__label">Semestres</span>
		<span class="stat__value"><?= (int) ($semestres ?? 0) ?></span>
	</article>
</section>

<section class="card">
	<h2>Effectifs par classe</h2>
	<form class="search" method="get" action="/">
		<label for="annee">Année académique</label>
		<select id="annee" name="annee">
			<?php foreach ($annees as $annee): ?>
				<option value="<?= e($annee) ?>"<?= $annee === $anneeSelectionnee ? ' selected' : '' ?>><?= e($annee) ?></option>
			<?php endforeach; ?>
		</select>
		<button class="btn btn--ghost btn--small" type="submit">Afficher</button>
	</form>
	<?php if ($effectifs === []): ?>
		<p class="empty">Aucune inscription pour cette année.</p>
	<?php else: ?>
		<div class="bar-chart" role="img" aria-label="Effectifs des classes pour <?= e($anneeSelectionnee) ?>">
			<?php $maximum = max(array_column($effectifs, 'effectif')); ?>
			<?php foreach ($effectifs as $effectif): ?>
				<div class="bar-chart__row">
					<span class="bar-chart__label"><?= e($effectif['libelle']) ?></span>
					<div class="bar-chart__track">
						<meter class="bar-chart__bar" min="0" max="<?= (int) $maximum ?>" value="<?= (int) $effectif['effectif'] ?>">
							<?= (int) $effectif['effectif'] ?>
						</meter>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>

<section class="card">
	<h2>Par où commencer</h2>
	<ul class="list">
		<li>Saisir les référentiels : <a href="/etudiants">étudiants</a>, <a href="/classes">classes</a>, <a href="/matieres">matières</a> et <a href="/semestres">semestres</a>.</li>
		<li><a href="/matieres-semestres">Associer les matières aux semestres</a> avec leur coefficient.</li>
		<li>Créer les <a href="/utilisateurs">comptes</a> des étudiants, puis laisser Iavo gérer les inscriptions et les notes.</li>
	</ul>
</section>
