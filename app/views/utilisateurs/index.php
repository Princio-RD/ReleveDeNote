<?php
/**
 * Liste des comptes et formulaire de création.
 *
 * @var list<array<string, mixed>> $utilisateurs
 * @var list<array<string, mixed>> $etudiants
 * @var list<string>               $roles
 */
?>
<h1>Comptes</h1>

<p class="lead">
	Chaque personne se connecte avec son identifiant. Un compte étudiant donne
	accès à son espace personnel ; un compte enseignant au formulaire de saisie.
</p>

<?php if ($utilisateurs === []): ?>
	<p class="empty">Aucun compte enregistré.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="table">
			<thead>
				<tr>
					<th>Identifiant</th>
					<th>Rôle</th>
					<th>Étudiant</th>
					<th>Adresse e-mail / vérification</th>
					<th>Nouveau mot de passe</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($utilisateurs as $utilisateur): ?>
					<tr>
						<td><?= e($utilisateur['nom_utilisateur']) ?></td>
						<td><span class="badge"><?= e($utilisateur['role']) ?></span></td>
						<td>
							<?= $utilisateur['id_etudiant'] === null
								? '—'
								: e($utilisateur['etudiant_nom'] . ' ' . $utilisateur['etudiant_prenom']) ?>
						</td>
						<td>
							<?= e($utilisateur['nom_utilisateur']) ?>
							<?php if (($utilisateur['email_verified_at'] ?? null) !== null): ?>
								<span class="badge">Vérifiée</span>
							<?php else: ?>
								<span class="badge">À vérifier</span>
							<?php endif; ?>
							<?php if (($utilisateur['pending_email'] ?? null) !== null): ?>
								<br><small>Nouvel identifiant en attente : <?= e($utilisateur['pending_email']) ?></small>
							<?php endif; ?>
						</td>
						<td>
							<form class="actions" method="post" action="/utilisateurs/mot-de-passe">
								<?= csrf_field() ?>
								<input type="hidden" name="id" value="<?= (int) $utilisateur['id_utilisateur'] ?>">
								<input class="input-inline" type="password" name="mot_de_passe" placeholder="8 caractères" aria-label="Nouveau mot de passe pour <?= e($utilisateur['nom_utilisateur']) ?>" minlength="8" required>
								<button class="btn btn--ghost btn--small" type="submit">Réinitialiser</button>
							</form>
						</td>
						<td>
							<?php if ((int) $utilisateur['id_utilisateur'] !== \app\config\Auth::id()): ?>
								<a class="btn btn--ghost btn--small" href="/utilisateurs/<?= (int) $utilisateur['id_utilisateur'] ?>/role">Changer le rôle</a>
							<?php endif; ?>
							<a class="btn btn--danger btn--small" href="/utilisateurs/<?= (int) $utilisateur['id_utilisateur'] ?>/supprimer">Supprimer</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<section class="card">
	<h2>Inviter un étudiant</h2>
	<?php if ($invitation !== null): ?>
		<p role="status">Code valable 24 heures, à transmettre à l’étudiant pour la page « Activer un compte étudiant ».</p>
		<p><code id="code-invitation"><?= e($invitation) ?></code></p>
	<?php endif; ?>
	<?php if ($etudiants === []): ?>
		<p class="empty">Tous les étudiants ont déjà un compte.</p>
	<?php else: ?>
		<form method="post" action="/utilisateurs/inviter">
			<?= csrf_field() ?>
			<div class="field">
				<label for="etudiant_invite">Étudiant à inviter</label>
				<select id="etudiant_invite" name="id_etudiant" required>
					<option value="">Sélectionner un étudiant</option>
					<?php foreach ($etudiants as $etudiant): ?>
						<option value="<?= (int) $etudiant['id_etudiant'] ?>"><?= e($etudiant['matricule'] . ' — ' . $etudiant['nom'] . ' ' . $etudiant['prenom']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<button class="btn" type="submit">Générer un code</button>
		</form>
	<?php endif; ?>
</section>

<section class="card">
	<h2>Créer un compte</h2>

	<form method="post" action="/utilisateurs">
		<?= csrf_field() ?>

		<div class="grid">
			<div class="field">
				<label for="nom_utilisateur">Adresse e-mail (identifiant)</label>
				<input id="nom_utilisateur" type="email" name="nom_utilisateur" value="<?= e(old_input('nom_utilisateur')) ?>" maxlength="254" autocomplete="email" required>
			</div>
			<div class="field">
				<label for="role">Rôle</label>
				<select id="role" name="role" required>
					<?php foreach ($roles as $role): ?>
						<option value="<?= e($role) ?>"<?= $role === old_input('role', 'ETUDIANT') ? ' selected' : '' ?>><?= e($role) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="mot_de_passe">Mot de passe</label>
				<input id="mot_de_passe" type="password" name="mot_de_passe" autocomplete="new-password" minlength="8" required>
			</div>
			<div class="field">
				<label for="id_etudiant">Étudiant (compte ETUDIANT)</label>
				<select id="id_etudiant" name="id_etudiant">
					<option value="0">— Aucun —</option>
					<?php foreach ($etudiants as $etudiant): ?>
						<option value="<?= (int) $etudiant['id_etudiant'] ?>"<?= (int) $etudiant['id_etudiant'] === (int) old_input('id_etudiant', 0) ? ' selected' : '' ?>>
							<?= e($etudiant['matricule'] . ' — ' . $etudiant['nom'] . ' ' . $etudiant['prenom']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="id_enseignant">Enseignant (compte ENSEIGNANT)</label>
				<select id="id_enseignant" name="id_enseignant">
					<option value="0">— Aucun —</option>
					<?php foreach ($enseignants as $enseignant): ?>
						<option value="<?= (int) $enseignant['id_enseignant'] ?>"<?= (int) $enseignant['id_enseignant'] === (int) old_input('id_enseignant', 0) ? ' selected' : '' ?>>
							<?= e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<p class="muted">
			Seuls les étudiants sans compte apparaissent dans la liste. Un étudiant ne
			peut avoir qu'un seul compte.
		</p>

		<div class="form-actions">
			<button class="btn" type="submit">Créer le compte</button>
		</div>
	</form>
</section>
