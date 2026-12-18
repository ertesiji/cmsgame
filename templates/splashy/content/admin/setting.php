<div class="gamemonetize-main-headself">
	<i class="fa fa-cog"></i>
</div>
<div class="general-box _yt10 _yb10 _0e4">
	<form id="adminsetting-form" enctype="multipart/form-data" method="POST" autocomplete="off">
		<div class="g-d5" style="display:inherit;width:100%;">
			<div class="r05-t _b-r _5e4">
				<span class="_tr5 _yt5 color-grey">@site_name@</span>
				<div class="_input-box">
					<img src="{{CONFIG_THEME_PATH}}/image/icon-color/admin/name.png">
					<input class="_text-input" type="text" name="ss_sitename" value="{{CONFIG_SITE_NAME}}">
				</div>
				<span class="_tr5 _yt5 color-grey">@site_desc@</span>
				<div class="_input-box">
					<img src="{{CONFIG_THEME_PATH}}/image/icon-color/admin/description.png">
					<input class="_text-input" type="text" name="ss_sitedescription" value="{{CONFIG_SITE_DESCRIPTION}}">
				</div>
				<span class="_tr5 _yt5 color-grey">@site_keywords@</span>
				<div class="_input-box">
					<img src="{{CONFIG_THEME_PATH}}/image/icon-color/admin/tag.png">
					<input class="_text-input" type="text" name="ss_sitekeywords" value="{{CONFIG_SITE_KEYWORDS}}">
				</div>
				<span class="_tr5 _yt5 color-grey">@site_url@</span>
				<div class="_input-box">
					<img src="{{CONFIG_THEME_PATH}}/image/icon-color/admin/url.png">
					<input class="_text-input" type="text" name="ss_siteurl" value="{{CONFIG_SITE_URL}}">
				</div>
				<details class="gm-ga4-settings" style="margin:12px 0 16px;">
				    <summary class="btn-p btn-p1" style="display:list-item;width:max-content;cursor:pointer;">Google Analytics</summary>
				    <div class="r05-t _b-r _5e4" style="padding:14px;margin-top:8px;">
				        <label class="_tr5 color-grey" for="gm-ga4-id">GA4 Measurement ID</label>
				        <div class="_input-box">
				            <input id="gm-ga4-id" class="_text-input" type="text" name="ss_ga4_measurement_id" maxlength="31" value="{{GM_GA4_MEASUREMENT_ID}}" placeholder="G-XXXXXXXXXX" autocapitalize="characters" spellcheck="false" aria-describedby="gm-ga4-note">
				        </div>
				        <p id="gm-ga4-note" class="_tr5 color-grey" style="margin-top:8px;">Leave blank to disable Google Analytics on this site.</p>
				        <button type="submit" class="btn-p btn-p1">Save settings</button>
				    </div>
				</details>
                <details style="margin:12px 0 16px;">
                    <summary class="btn-p btn-p1" style="display:list-item;width:max-content;cursor:pointer;">Splashy social links</summary>
                    <p class="_tr5 color-grey">Enter full HTTPS profile links to show them in the Splashy footer.</p>
                    <label class="_tr5 color-grey" for="splashy-social-tiktok">TikTok</label>
                    <div class="_input-box"><input class="_text-input" id="splashy-social-tiktok" type="url" name="ss_splashy_social[tiktok]" placeholder="https://www.tiktok.com/@yourchannel" maxlength="400" value="{{SPLASHY_SOCIAL_TIKTOK}}"></div>
                    <label class="_tr5 color-grey" for="splashy-social-youtube">YouTube</label>
                    <div class="_input-box"><input class="_text-input" id="splashy-social-youtube" type="url" name="ss_splashy_social[youtube]" placeholder="https://www.youtube.com/@yourchannel" maxlength="400" value="{{SPLASHY_SOCIAL_YOUTUBE}}"></div>
                    <label class="_tr5 color-grey" for="splashy-social-instagram">Instagram</label>
                    <div class="_input-box"><input class="_text-input" id="splashy-social-instagram" type="url" name="ss_splashy_social[instagram]" placeholder="https://www.instagram.com/yourprofile/" maxlength="400" value="{{SPLASHY_SOCIAL_INSTAGRAM}}"></div>
                    <label class="_tr5 color-grey" for="splashy-social-discord">Discord</label>
                    <div class="_input-box"><input class="_text-input" id="splashy-social-discord" type="url" name="ss_splashy_social[discord]" placeholder="https://discord.gg/yourinvite" maxlength="400" value="{{SPLASHY_SOCIAL_DISCORD}}"></div>
                    <label class="_tr5 color-grey" for="splashy-social-facebook">Facebook</label>
                    <div class="_input-box"><input class="_text-input" id="splashy-social-facebook" type="url" name="ss_splashy_social[facebook]" maxlength="400" value="{{SPLASHY_SOCIAL_FACEBOOK}}" placeholder="https://www.facebook.com/yourpage"></div>
                    <label class="_tr5 color-grey" for="splashy-social-x">X</label>
                    <div class="_input-box"><input class="_text-input" id="splashy-social-x" type="url" name="ss_splashy_social[x]" maxlength="400" value="{{SPLASHY_SOCIAL_X}}" placeholder="https://x.com/yourprofile"></div>
                    <button type="submit" class="btn-p btn-p1">Save settings</button>
                </details>

				<div class="g-d5">
					<div class="r05-t _b-r _5e4">
						<div class="_yt10">
							<img src="{{CONFIG_THEME_PATH}}/image/icon-color/admin/theme.png" width="20">
							<span class="_tr5 color-grey">@site_template@</span>
							<select name="ss_sitetheme" class="_p4s8">
								{{SETTING_GET_THEMES}}
							</select>
						</div>
						<!-- <div class="_yt10">
							<div class="_a6">
								<label>
									<img src="{{CONFIG_THEME_PATH}}/image/icon-color/admin/ads.png" width="20">
									<span class="_tr5 color-grey">Cookie Consent</span>
									<input type="checkbox" name="ss_ads" {{SETTING_ADS_CHECKED}}>
								</label>
							</div>
						</div> -->
						<div class="_yt10">
							<button id="generateSitemapButton" type="button" class="btn-p btn-p1">Generate Sitemap</button>
							<a href="{{SITEMAP_XML_LINK}}" target="_blank">Sitemap XML</a>
							<a href="{{RSS_FEED_LINK}}" target="_blank"><i class="fa fa-rss icon-middle"></i></a>
						</div>
					</div>
					<!-- <div class="r05-t _b-r _5e4">
						<p>Game Description</p>
						<p>This option allows you to download all game descriptions and upload them to Google as a document. Additionally, it can translate your website into different languages! <a href="https://translate.google.com/?sl=auto&tl=en&op=docs" target="_blank">Translate with google</a></p>
						<div class="_yt10">
							<a class="btn-p btn-p1" href="/admin/gameDescriptionDownload" target="_blank">Download Game Description</a>
						</div>
						<div class="_yt10">
							<input type="file" id="gameDescriptionFile">
							<button id="uploadGameDescriptionButton" type="button" class="btn-p btn-p1">Upload Game Description</button>
						</div>
					</div> -->
				</div>

			</div>
		</div>

		<div class="r05-t _b-r _5e4" style="margin-top:15px;padding:14px;background:#303849;border-radius:8px;">
			<label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
				<input type="checkbox" name="ss_remote_game_images" value="1" {{SETTING_REMOTE_GAME_IMAGES_CHECKED}} style="position:static;margin-top:4px;">
				<span>
					<strong style="display:block;color:#70ff7a;">Use GameMonetize remote game images</strong>
					<span class="color-grey">Recommended for small VPS storage. New imported games keep the provider image URL and are not downloaded or converted to WebP locally.</span>
				</span>
			</label>
		</div>

		<div class="r05-t _b-r _5e4" style="margin-top:15px;">
	<p style="color:#70ff7a;font-weight:bold;font-size:16px;margin-bottom:8px;">
		Website Logo
	</p>
	<p class="_tr5 color-grey" style="margin-bottom:10px;">
		Upload logo for the selected theme. It will overwrite only that theme logo.
	</p>

	<div style="height:auto;margin-bottom:10px;padding:14px;background:#3b4354;border-radius:8px;border:1px solid rgba(255,255,255,0.08);">
		<label style="display:inline-flex;align-items:center;gap:10px;background:#70ff7a;color:#172018;font-weight:700;padding:9px 14px;border-radius:8px;cursor:pointer;">
			Choose Logo
			<input type="file" name="theme_logo_upload" accept="image/png,image/jpeg,image/jpg,image/webp" style="display:none;">
		</label>

		<span style="margin-left:10px;color:#b8c0d0;font-size:13px;">
			PNG, JPG, JPEG, or WebP
		</span>
	</div>

	<p class="_tr5 color-grey" style="font-size:12px;">
		Saved as WebP 240x128, quality 80.
	</p>
</div>



		<div class="_a-r _5e4 _b-t">
			<button type="submit" class="btn-p btn-p1">
				<i class="fa fa-check icon-middle"></i>
				@save@
			</button>
		</div>
	</form>
</div>
<div class="settings">
	{{NEWS}}
</div>
