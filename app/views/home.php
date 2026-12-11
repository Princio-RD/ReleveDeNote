<h1><?= e($tr('Tableau de bord')) ?></h1>

<p class="lead">
	Portail de gestion de la scolarité d’IT-University.
	Retrouvez ici les principaux indicateurs et accès rapides.
</p>

<section class="stats" aria-label="Indicateurs de la scolarité">
	<article class="card stat">
		<span class="stat__label">Étudiants (clients)</span>
		<span class="stat__value"><?= (int) ($etudiants ?? 0) ?></span>
	</article>
	<article class="card stat">
		<span class="stat__label">Classes (stock)</span>
		<span class="stat__value"><?= (int) ($classes ?? 0) ?></span>
	</article>
	<article class="card stat">
		<span class="stat__label">Matières (produits)</span>
		<span class="stat__value"><?= (int) ($matieres ?? 0) ?></span>
	</article>
	<article class="card stat">
		<span class="stat__label">Semestres (catégories)</span>
		<span class="stat__value"><?= (int) ($semestres ?? 0) ?></span>
	</article>
</section>

<?php if ($preferences['notifications']): ?>
<section class="card dashboard-section" aria-labelledby="titre-alertes">
	<h2 id="titre-alertes"><?= e($tr('Alertes')) ?></h2>
	<?php if ($alertes['classes'] === [] && $alertes['inscriptions'] === 0): ?>
		<p class="empty"><?= e($tr('Aucune alerte pour le moment.')) ?></p>
	<?php else: ?>
		<ul>
			<?php foreach ($alertes['classes'] as $classeAlerte): ?>
				<li>
					<span aria-hidden="true">⚠</span>
					<strong>Places presque complètes — <?= e($classeAlerte['libelle']) ?> :</strong>
					<?= (int) $classeAlerte['places_restantes'] ?> place(s) restante(s) pour <?= e($anneeSelectionnee) ?>.
					<a href="/classes?<?= e(http_build_query([
						'alerte_places' => 1,
						'annee' => $anneeSelectionnee,
						'classe' => (int) $classeAlerte['id_classe'],
					])) ?>">Voir la classe filtrée</a>
				</li>
			<?php endforeach; ?>
			<?php if ($alertes['inscriptions'] > 0): ?>
				<li>
					<span aria-hidden="true">⚠</span>
					<strong>Inscriptions en attente :</strong>
					<?= (int) $alertes['inscriptions'] ?> brouillon(s) depuis au moins
					<?= \app\models\InscriptionModel::DELAI_BROUILLON_RETARD ?> jours.
					<a href="/inscriptions?retard=1">Voir les inscriptions en retard</a>
				</li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>
</section>
<?php endif; ?>

<section class="card dashboard-section">
	<div class="section-heading">
		<div>
			<span class="eyebrow">Suivi des inscriptions</span>
			<h2><?= e($tr('Effectifs par classe')) ?></h2>
		</div>
		<form class="search" method="get" action="/">
			<label for="annee">Année académique</label>
			<select id="annee" name="annee">
				<?php foreach ($annees as $annee): ?>
					<option value="<?= e($annee) ?>"<?= $annee === $anneeSelectionnee ? ' selected' : '' ?>><?= e($annee) ?></option>
				<?php endforeach; ?>
			</select>
			<button class="btn btn--ghost btn--small" type="submit">Afficher</button>
		</form>
	</div>
	<?php if ($effectifs === []): ?>
		<p class="empty">Aucune inscription pour cette année.</p>
	<?php else: ?>
		<div class="bar-chart">
			<?php $maximum = max(array_column($effectifs, 'effectif')); ?>
			<?php foreach ($effectifs as $effectif): ?>
				<div class="bar-chart__row">
					<span class="bar-chart__label"><?= e($effectif['libelle']) ?></span>
					<div class="bar-chart__track">
						<progress class="bar-chart__bar" max="<?= max(1, (int) $maximum) ?>" value="<?= (int) $effectif['effectif'] ?>" aria-label="<?= e($effectif['libelle']) ?> : <?= (int) $effectif['effectif'] ?> étudiants">
							<?= (int) $effectif['effectif'] ?>
						</progress>
					</div>
					<span class="bar-chart__value"><?= (int) $effectif['effectif'] ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>

<?php if ($anneeSelectionnee !== ''): ?>
	<section class="card dashboard-section">
		<h2>Suivi des évaluations · <?= e($anneeSelectionnee) ?></h2>
		<dl>
			<dt>Évaluations du jour (commandes du jour)</dt>
			<dd><?= (int) $suivi['evaluations_du_jour'] ?></dd>
			<dt>Volume d’évaluations (indicateur d’activité)</dt>
			<dd><?= (int) $suivi['evaluations'] ?></dd>
			<dt>Inscriptions sans note (commandes en attente)</dt>
			<dd><?= (int) $suivi['attente'] ?></dd>
		</dl>
		<h3>Évaluations par mois</h3>
		<?php if ($suivi['evolution'] === []): ?>
			<p class="empty">Aucune évaluation pour cette année.</p>
		<?php else: ?>
			<?php $maximum = max(array_column($suivi['evolution'], 'effectif')); ?>
			<div class="bar-chart">
				<?php foreach ($suivi['evolution'] as $mois): ?>
					<div class="bar-chart__row">
						<span class="bar-chart__label"><?= e($mois['mois']) ?></span>
						<div class="bar-chart__track">
							<progress class="bar-chart__bar" max="<?= (int) $maximum ?>" value="<?= (int) $mois['effectif'] ?>" aria-label="Évaluations en <?= e($mois['mois']) ?>"></progress>
						</div>
						<span class="bar-chart__value"><?= (int) $mois['effectif'] ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
<?php endif; ?>

<section class="dashboard-section">
	<div class="section-heading">
		<div>
			<span class="eyebrow">Accès rapides</span>
			<h2><?= e($tr('Gestion de la scolarité')) ?></h2>
		</div>
	</div>
	<div class="module-grid">
		<article class="card module-card">
			<span class="module-card__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1m2-12h5m-2.5-2.5v5"/></svg>
			</span>
			<h3>Référentiels</h3>
			<p>Gérez les étudiants, les classes, les matières et les semestres.</p>
			<div class="module-card__links">
				<a href="/etudiants">Ouvrir les étudiants <span aria-hidden="true">→</span></a>
			</div>
		</article>
		<article class="card module-card">
			<span class="module-card__icon module-card__icon--secondary" aria-hidden="true">
				<svg viewBox="0 0 24 24"><path d="M8 4h12M8 10h12M8 16h12"/><path d="m3 4 1 1 2-2m-3 7 1 1 2-2m-3 7 1 1 2-2"/></svg>
			</span>
			<h3>Inscriptions</h3>
			<p>Consultez et gérez les inscriptions des étudiants par année.</p>
			<div class="module-card__links">
				<a href="/inscriptions">Ouvrir les inscriptions <span aria-hidden="true">→</span></a>
			</div>
		</article>
		<article class="card module-card">
			<span class="module-card__icon module-card__icon--secondary" aria-hidden="true">
				<svg viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/><path d="m8 15 2-5 2 5m-3.5-1h3m3.5-5v6m0-6h2a2 2 0 0 1 0 4h-2"/></svg>
			</span>
			<h3>Notes et maquettes</h3>
			<p>Attribuez les coefficients et suivez la saisie des notes.</p>
			<div class="module-card__links">
				<a href="/matieres-semestres">Gérer les maquettes <span aria-hidden="true">→</span></a>
				<a href="/notes">Ouvrir les notes <span aria-hidden="true">→</span></a>
			</div>
		</article>
		<article class="card module-card">
			<span class="module-card__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24"><path d="M4 19V5m0 14h17"/><path d="m7 15 4-4 3 2 6-7"/><path d="M17 6h3v3"/></svg>
			</span>
			<h3>Comptes et rôles</h3>
			<p>Créez les accès et gérez les rôles des utilisateurs.</p>
			<div class="module-card__links">
				<a href="/utilisateurs">Gérer les comptes <span aria-hidden="true">→</span></a>
			</div>
		</article>
	</div>
</section>
