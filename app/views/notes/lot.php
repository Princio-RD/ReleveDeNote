<nav aria-label="Fil d’Ariane"><a href="/notes">Notes</a> / Saisie en lot</nav>
<h1>Saisir les notes en lot</h1>

<p class="lead">Choisissez une classe et une matière-semestre. Les notes sont enregistrées ensemble uniquement si toutes les valeurs sont valides.</p>

<section class="card">
	<form class="search list-filters" method="get" action="/notes/lot">
		<div class="field">
			<label for="classe">Classe</label>
			<select id="classe" name="classe" required>
				<option value="">Choisir une classe</option>
				<?php foreach ($classes as $id => $classe): ?>
					<option value="<?= e($id) ?>"<?= $id === $classeChoisie ? ' selected' : '' ?>><?= e($classe['libelle']) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="field">
			<label for="matiere_semestre">Matière-semestre</label>
			<select id="matiere_semestre" name="matiere_semestre" required>
				<option value="">Choisir une matière-semestre</option>
				<?php foreach ($matieres as $id => $matiere): ?>
					<option value="<?= e($id) ?>"<?= $id === $matiereChoisie ? ' selected' : '' ?>>
						<?= e($matiere['matiere'] . ' — ' . $matiere['semestre'] . ' — ' . $matiere['annee']) ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<button class="btn" type="submit">Afficher les étudiants</button>
	</form>
</section>

<?php if ($erreurs !== []): ?>
	<div class="alert alert--error" role="alert">
		<ul>
			<?php foreach ($erreurs as $erreur): ?>
				<li><?= e($erreur) ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<?php if ($selectionValide && $inscriptions === []): ?>
	<p class="empty">Aucun étudiant inscrit dans cette classe pour l’année de la matière-semestre.</p>
<?php elseif ($inscriptions !== []): ?>
	<section class="card">
		<form method="post" action="/notes/lot">
			<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
			<input type="hidden" name="classe" value="<?= e($classeChoisie) ?>">
			<input type="hidden" name="matiere_semestre" value="<?= e($matiereChoisie) ?>">

			<div class="grid">
				<div class="field">
					<label for="date_evaluation">Date d’évaluation</label>
					<input id="date_evaluation" name="date_evaluation" type="date" value="<?= e($date) ?>" required>
				</div>
				<div class="field">
					<label for="type_evaluation">Type d’évaluation</label>
					<input id="type_evaluation" name="type_evaluation" value="<?= e($type) ?>" required>
				</div>
			</div>
			<p class="muted">Laissez un champ de note vide pour ignorer cet étudiant.</p>

			<div class="table-wrap">
				<table class="table">
					<thead>
						<tr><th scope="col">Matricule</th><th scope="col">Étudiant</th><th scope="col">Note sur 20</th></tr>
					</thead>
					<tbody>
						<?php foreach ($inscriptions as $inscription): ?>
							<?php $id = $inscription['id_inscription']; ?>
							<tr>
								<td><?= e($inscription['matricule']) ?></td>
								<td><label for="note-<?= (int) $id ?>"><?= e($inscription['nom'] . ' ' . $inscription['prenom']) ?></label></td>
								<td><input id="note-<?= (int) $id ?>" name="notes[<?= (int) $id ?>]" inputmode="decimal" value="<?= e($valeurs[$id] ?? '') ?>"></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="form-actions">
				<button class="btn" type="submit">Enregistrer les notes</button>
				<a class="btn btn--ghost" href="/notes">Annuler</a>
			</div>
		</form>
	</section>
<?php endif; ?>
