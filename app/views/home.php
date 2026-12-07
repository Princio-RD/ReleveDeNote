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
	<h2>Par où commencer</h2>
	<ul class="list">
		<li>Saisir les référentiels : <a href="/etudiants">étudiants</a>, <a href="/classes">classes</a>, <a href="/matieres">matières</a> et <a href="/semestres">semestres</a>.</li>
		<li><a href="/matieres-semestres">Associer les matières aux semestres</a> avec leur coefficient.</li>
		<li>Créer les <a href="/utilisateurs">comptes</a> des étudiants, puis laisser Iavo gérer les inscriptions et les notes.</li>
	</ul>
</section>
