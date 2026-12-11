<section class="card auth__card">
	<h1>Activer un compte étudiant</h1>
	<p>Utilisez le code d’invitation transmis par l’administration.</p>
	<form method="post" action="/activer">
		<?= csrf_field() ?>
		<div class="field">
			<label for="code">Code d’invitation</label>
			<input id="code" name="code" maxlength="48" autocomplete="one-time-code" required>
		</div>
		<div class="field">
			<label for="nom_utilisateur">Adresse e-mail (identifiant)</label>
			<input id="nom_utilisateur" name="nom_utilisateur" type="email" value="<?= e(old_input('nom_utilisateur')) ?>" maxlength="254" autocomplete="email" required>
		</div>
		<div class="field">
			<label for="mot_de_passe">Mot de passe</label>
			<input id="mot_de_passe" name="mot_de_passe" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
		</div>
		<button class="btn" type="submit">Activer le compte</button>
		<a class="btn btn--ghost" href="/login">Retour à la connexion</a>
	</form>
	<p class="muted">Après l’activation, confirmez l’adresse avec le lien simulé consigné localement.</p>
</section>
