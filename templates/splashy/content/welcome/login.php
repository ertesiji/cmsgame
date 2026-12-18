<div class="gamemonetize-main span100">
	<div class="gamemonetize-door">
		<div class="gamemonetize-door-container">
			{{GOOGLE_OAUTH_ERROR}}
			<form class="signin-form" method="post" data-recaptcha="{{IS_RECAPTCHA}}">
<fieldset data-clover-auth-fields disabled>
				<div class="form-header">@header_login@</div>

				<div class="vByg5">
					<label for="clover-login-id">Username or email</label>
					<input id="clover-login-id" type="text" name="login_id" autocomplete="username" required>
				</div>
				<div class="vByg5">
					<label for="clover-login-key">Password</label>
					<input id="clover-login-key" type="password" name="login_key" autocomplete="current-password" required>
				</div>
				{{LOGIN_RECAPTCHA}}

				<input name="redirect_url" value="home" type="hidden">
				<div class="_yt10 _a-r">
					<input class="submit-btn btn-p btn-p4" type="submit" value="@sign_in@">
				</div>
			</fieldset>
</form>
			{{GOOGLE_OAUTH_LOGIN_BUTTON}}
		</div>
	</div>
</div>
