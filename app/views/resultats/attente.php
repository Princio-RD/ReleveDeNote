<header class="page-header">
	<div>
		<p class="eyebrow">Résultats académiques</p>
		<h1><?= e($fonctionnalite) ?></h1>
	</div>
</header>

<section class="card">
	<div class="alert alert--info" role="status">
		<p>Cette fonctionnalité sera disponible après validation des règles de calcul académiques.</p>
		<p>Le seuil d’admission, les arrondis et le traitement des notes manquantes doivent être définis avant de produire des moyennes, relevés ou classements fiables.</p>
	</div>
	<a class="btn btn--ghost" href="<?= $role === 'ETUDIANT' ? '/mon-espace/notes' : '/' ?>">
		<?= $role === 'ETUDIANT' ? 'Retour à mes notes' : 'Retour au tableau de bord' ?>
	</a>
</section>
