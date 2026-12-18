<div class="general-box _0e4">
	<div class="_5e4" style="display:none;padding-top: 10px;padding-left: 30px;">
	<form id="updatelink-form" enctype="multipart/form-data">
			<div style="display: flex;">
				<p class="_tr5" style="margin-right: 10px;">Autopost Rephrase/rewrite</p>
				<select name="rewrite_method" class="_p4s8">
					{{LINK_REWRITE_METHOD}}
				</select>
			</div>
			<div style="display: flex; flex-direction: column; margin-top: 10px;">
				<p class="_tr5" style="margin-right: 10px;">Google Translate Language (Separate with comma)</p>
				<textarea name="google_translate_language" class="_p4s8" style="width: 500px;">{{GOOGLE_TRANSLATE_LANGUAGE}}</textarea>
				<p class="_tr5" style="margin-right: 10px;">Available: en, es, de, nl, it, fr, pl</p>
			</div>
			<button type="submit"  id="updatelink-btn" class="btn-p btn-p1">
				<i class="fa fa-plus icon-middle"></i>
				@save@
			</button>
		</form>
	</div>
	
	<div style="margin:20px;padding:20px;background:#2f3545;border-left:4px solid #00bcd4;">
		<h3 style="margin-top:0;color:#fff;">Internal Autopost &amp; AI Rewrite</h3>
		<p>Manage automatic game publishing and existing content from the Dashboard.</p>
		<a href="{{CONFIG_SITE_URL}}/admin" class="btn-p btn-p1">Open Dashboard</a>
	</div>

	<ul class="categories-list scroll-custom">
		{{VIEW_LINKS_LIST}}
	</ul>
</div>
