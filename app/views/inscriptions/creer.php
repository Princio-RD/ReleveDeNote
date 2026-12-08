<nav aria-label="Fil d’Ariane"><a href="/inscriptions">Inscriptions</a> / <?= e($titre) ?></nav>
<h1><?= e($titre) ?></h1>

<a class="btn btn--ghost btn--small" href="/inscriptions">Retour à la liste</a>

<?php if ($erreur !== null): ?>
	<div class="alert alert--error" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

<section class="card">
	<form method="post">
		<input type="hidden" name="csrf" value="<?= e($csrf) ?>">

		<div class="grid">
			<div class="field">
				<label for="etudiant">Étudiant</label>
				<select id="etudiant" name="etudiant" required>
					<option value="">Sélectionner un étudiant</option>
					<?php foreach ($etudiants as $etudiant): ?>
						<option value="<?= (int) $etudiant['id_etudiant'] ?>"<?= (int) $etudiant['id_etudiant'] === $etudiantSelectionne ? ' selected' : '' ?>>
							<?= e($etudiant['nom'] . ' ' . $etudiant['prenom'] . ' — ' . $etudiant['matricule']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="classe">Classe</label>
				<select id="classe" name="classe" required>
					<option value="">Sélectionner une classe</option>
					<?php foreach ($classes as $classe): ?>
						<option value="<?= (int) $classe['id_classe'] ?>"<?= (int) $classe['id_classe'] === $classeSelectionnee ? ' selected' : '' ?>>
							<?= e($classe['libelle']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="annee">Année académique (AAAA-AAAA)</label>
				<input id="annee" name="annee" value="<?= e($annee) ?>" placeholder="2026-2027" pattern="[0-9]{4}-[0-9]{4}" required>
			</div>
		</div>

		<div class="form-actions">
			<?php if ($libelleBouton === 'Créer l’inscription'): ?>
				<label><input type="checkbox" name="brouillon" value="1"<?= ($_POST['brouillon'] ?? '') === '1' ? ' checked' : '' ?>> Enregistrer en brouillon</label>
			<?php endif; ?>
			<button class="btn" type="submit"><?= e($libelleBouton) ?></button>
			<a class="btn btn--ghost" href="/inscriptions">Annuler</a>
		</div>
	</form>
</section>
