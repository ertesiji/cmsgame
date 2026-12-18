<div class="gamemonetize-main span100">
	<div class="gamemonetize-door">
		<div class="gamemonetize-door-container">
			{{GOOGLE_OAUTH_ERROR}}
			<form class="signin-form" method="post" data-recaptcha="{{IS_RECAPTCHA}}">
				<div class="form-header">@header_login@</div>

				<div class="vByg5">
					<input type="text" name="login_id" placeholder="@user_email@">
				</div>
				<div class="vByg5">
					<input type="password" name="login_key" placeholder="@password@">
				</div>
				{{LOGIN_RECAPTCHA}}

				{{IS_REDIRECT_LOGIN}}
				<div class="_yt10 _a-r">
					<input class="submit-btn btn-p btn-p4" type="submit" value="@sign_in@">
				</div>
			</form>
<p><a href="{{CONFIG_SITE_URL}}/signup">Create an account</a></p>
			{{GOOGLE_OAUTH_LOGIN_BUTTON}}
		</div>
	</div>
</div>
