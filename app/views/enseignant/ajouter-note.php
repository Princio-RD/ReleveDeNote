<header class="page-header">
	<div>
		<p class="eyebrow">Enseignement</p>
		<h1><?= e($tr('Ajouter une note')) ?></h1>
		<p class="muted">Les choix sont limités aux matières-semestres attribués à votre compte.</p>
	</div>
</header>

<?php if ($erreurs !== []): ?>
	<div class="alert alert--error" role="alert">
		<p>Vérifiez les informations suivantes :</p>
		<ul>
			<?php foreach ($erreurs as $erreur): ?>
				<li><?= e($erreur) ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<?php if ($matieresSemestres === []): ?>
	<section class="card">
		<p class="empty">Aucune matière-semestre ne vous est attribuée. Contactez l’administration pour compléter vos affectations.</p>
	</section>
<?php else: ?>
	<section class="card">
		<form method="get" action="/enseignant/notes/ajouter" class="filter-form">
			<div class="field">
				<label for="matiere_semestre_filtre">Matière-semestre attribuée</label>
				<select id="matiere_semestre_filtre" name="matiere_semestre" required>
					<option value="">Sélectionner</option>
					<?php foreach ($matieresSemestres as $matiere): ?>
						<option value="<?= (int) $matiere['id_matiere_semestre'] ?>"<?= (string) $matiere['id_matiere_semestre'] === (string) ($matiereSelectionnee['id_matiere_semestre'] ?? '') ? ' selected' : '' ?>>
							<?= e($matiere['matiere'] . ' — ' . $matiere['semestre'] . ' — ' . $matiere['annee']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<button class="btn btn--ghost" type="submit">Afficher les étudiants</button>
		</form>
	</section>

	<?php if ($matiereSelectionnee !== null): ?>
		<section class="card">
			<h2><?= e($matiereSelectionnee['matiere'] . ' — ' . $matiereSelectionnee['semestre'] . ' (' . $matiereSelectionnee['annee'] . ')') ?></h2>
			<?php if ($inscriptions === []): ?>
				<p class="empty">Aucun étudiant n’est inscrit pour cette année académique.</p>
			<?php else: ?>
				<form method="post" action="/enseignant/notes/ajouter">
					<?= csrf_field() ?>
					<input type="hidden" name="matiere_semestre" value="<?= (int) $matiereSelectionnee['id_matiere_semestre'] ?>">
					<div class="grid">
						<div class="field">
							<label for="inscription">Étudiant inscrit</label>
							<select id="inscription" name="inscription" required>
								<option value="">Sélectionner un étudiant</option>
								<?php foreach ($inscriptions as $inscription): ?>
									<option value="<?= (int) $inscription['id_inscription'] ?>"<?= (string) $inscription['id_inscription'] === ($valeurs['inscription'] ?? '') ? ' selected' : '' ?>>
										<?= e($inscription['nom'] . ' ' . $inscription['prenom'] . ' — ' . $inscription['matricule'] . ' — ' . $inscription['classe']) ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="field">
							<label for="note">Note sur 20</label>
							<input id="note" name="note" type="text" inputmode="decimal" value="<?= e($valeurs['note'] ?? '') ?>" required>
						</div>
						<div class="field">
							<label for="date_evaluation">Date d’évaluation</label>
							<input id="date_evaluation" name="date_evaluation" type="date" value="<?= e($valeurs['date_evaluation'] ?? '') ?>" required>
						</div>
						<div class="field">
							<label for="type_evaluation">Type d’évaluation</label>
							<input id="type_evaluation" name="type_evaluation" value="<?= e($valeurs['type_evaluation'] ?? '') ?>" placeholder="Devoir, examen…" required>
						</div>
					</div>
					<div class="form-actions">
						<button class="btn" type="submit">Enregistrer la note</button>
					</div>
				</form>
			<?php endif; ?>
		</section>
	<?php endif; ?>
<?php endif; ?>
