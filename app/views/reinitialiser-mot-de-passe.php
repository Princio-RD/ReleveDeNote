<div class="auth">
	<section class="card auth__card">
		<h1>Réinitialiser le mot de passe</h1>
		<?php if ($erreur !== null): ?>
			<p class="alert alert--error" role="alert"><?= e($erreur) ?></p>
		<?php endif; ?>
		<?php if ($jeton !== null): ?>
			<form method="post" action="/reinitialiser-mot-de-passe">
				<?= csrf_field() ?>
				<input type="hidden" name="jeton" value="<?= e($jeton) ?>">
				<div class="field">
					<label for="mot_de_passe">Nouveau mot de passe</label>
					<input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" maxlength="72" autocomplete="new-password" required>
				</div>
				<div class="field">
					<label for="confirmation">Confirmation</label>
					<input type="password" id="confirmation" name="confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
				</div>
				<button class="btn" type="submit">Enregistrer le nouveau mot de passe</button>
			</form>
		<?php endif; ?>
		<a href="/mot-de-passe-oublie">Demander un autre lien</a>
	</section>
</div>
