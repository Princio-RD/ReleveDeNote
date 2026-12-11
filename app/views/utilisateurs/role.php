<nav aria-label="Fil d’Ariane"><a href="/utilisateurs">Comptes</a> / Changer le rôle</nav>
<h1>Changer le rôle de <?= e($compte['nom_utilisateur']) ?></h1>

<section class="card">
	<p>Rôle actuel <strong><?= e($compte['role']) ?></strong></p>
	<form method="post">
		<?= csrf_field() ?>
		<div class="field">
			<label for="role">Nouveau rôle</label>
			<select id="role" name="role" required>
				<option value="">Sélectionner un rôle</option>
				<?php foreach ($roles as $role): ?>
					<option value="<?= e($role) ?>"><?= e($role) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="field">
			<label for="id_etudiant">Dossier à associer pour le rôle étudiant</label>
			<select id="id_etudiant" name="id_etudiant">
				<option value="">Sélectionner un dossier étudiant</option>
				<?php foreach ($etudiants as $etudiant): ?>
					<option value="<?= (int) $etudiant['id_etudiant'] ?>"><?= e($etudiant['matricule'] . ' — ' . $etudiant['nom'] . ' ' . $etudiant['prenom']) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="field">
			<label for="id_enseignant">Dossier à associer pour le rôle enseignant</label>
			<select id="id_enseignant" name="id_enseignant">
				<option value="">Sélectionner un dossier enseignant</option>
				<?php foreach ($enseignants as $enseignant): ?>
					<option value="<?= (int) $enseignant['id_enseignant'] ?>"><?= e($enseignant['nom'] . ' ' . $enseignant['prenom']) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="form-actions">
			<button class="btn" type="submit">Enregistrer le rôle</button>
			<a class="btn btn--ghost" href="/utilisateurs">Annuler</a>
		</div>
	</form>
</section>
