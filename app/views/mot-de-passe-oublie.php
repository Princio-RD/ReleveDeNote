<div class="auth">
	<section class="card auth__card">
		<h1>Mot de passe oublié</h1>
		<form method="post" action="/mot-de-passe-oublie">
			<?= csrf_field() ?>
			<div class="field">
				<label for="email">Adresse e-mail du compte</label>
				<input type="email" id="email" name="email" maxlength="254" autocomplete="email" required>
			</div>
			<button class="btn" type="submit">Demander un lien</button>
		</form>
		<a href="/login">Retour à la connexion</a>
	</section>
</div>
