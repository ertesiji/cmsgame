<div class="_header-section admin-hh-style">
	<span class="_content-title _content-color-a"><img class="img-50" src="{{CONFIG_THEME_PATH}}/image/icon-color/shield.png"> @administration@</span>
</div>

<section class="general-box" style="padding:16px 20px" aria-label="Publishing statistics">	<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(125px,1fr));gap:10px;margin:15px 0;">
		<div style="background:#252b38;padding:12px;border-radius:6px;color:#fff;">
			Active Links:<br>
			<b style="color:#2ecc71;">{{AUTOPOST_ACTIVE_LINKS}}</b>
		</div>

		<div style="background:#252b38;padding:12px;border-radius:6px;color:#fff;">
			Last Published:<br>
			<b style="color:#f1c40f;">{{AUTOPOST_LAST_PUBLISH}}</b>
		</div>

		<div style="background:#252b38;padding:12px;border-radius:6px;color:#fff;">
			Games Today:<br>
			<b style="color:#00bcd4;">{{AUTOPOST_GAMES_TODAY}}</b>
		</div>

		<div style="background:#252b38;padding:12px;border-radius:6px;color:#fff;">
			Total Games:<br>
			<b style="color:#00bcd4;">{{AUTOPOST_TOTAL_GAMES}}</b>
		</div>
		<div style="background:#252b38;padding:12px;border-radius:6px;color:#fff;">
			Total Game Plays:<br>
			<b style="color:#9b59b6;">{{AUTOPOST_TOTAL_PLAYS}}</b>
		</div>
	</div>
</section>
<div class="general-box" style="margin-bottom:15px;padding:20px;background:#2f3545;border-left:4px solid #00bcd4;color:#fff;">
	<h3 style="margin:0 0 10px;">Internal Autopost &amp; AI Rewrite</h3>
	<p style="color:#dbe4ef;">The saved interval is the minimum time between automatic checks for new games.</p>
	<p style="color:#cbd5e1;">On hosting without a scheduled task, the first eligible page visit after the interval starts a check. A hosting cron job can visit the homepage in the background so checks continue without visitors.</p>
	<div style="display:grid;gap:12px;margin:16px 0;">
		<label><input type="checkbox" id="gpsAutoNewGames"> <b>Publish new games automatically <span id="gpsAutoInterval">every 30 minutes</span></b></label>
		<div>
			<label for="gpsAutoMinutes"><b>Check interval (minutes)</b></label>
			<input type="number" id="gpsAutoMinutes" min="1" max="60" step="1" value="30" required aria-describedby="gpsAutoMinutesHelp" style="width:84px;margin-left:8px;padding:6px 8px;border:1px solid #8494aa;border-radius:4px;background:#182233;color:#fff;color-scheme:dark;">
			<p id="gpsAutoMinutesHelp" style="margin:6px 0 0;color:#cbd5e1;">Choose 1 to 60 minutes, then save. Run automation now starts a check immediately.</p>
		</div>
		<label><input type="checkbox" id="gpsAutoRewrite"> <b>Rewrite existing content with AI</b></label>
		<div style="margin-left:22px;">
			<label for="gpsAutoWords"><b>Words per rewrite</b></label>
			<input type="number" id="gpsAutoWords" min="100" max="150" value="140" aria-describedby="gpsAutoWordsHelp" style="width:84px;margin-left:8px;padding:6px 8px;border:1px solid #8494aa;border-radius:4px;background:#182233;color:#fff;color-scheme:dark;">
			<p id="gpsAutoWordsHelp" style="margin:6px 0 0;color:#cbd5e1;">Choose 100 to 150 words. Applies only when AI rewriting is on, for games, tags and categories.</p>
		</div>
	</div>
	<div style="display:flex;gap:8px;flex-wrap:wrap;">
		<button type="button" id="gpsSaveAutomation" disabled class="btn-p btn-p1">Save settings</button>
		<button type="button" id="gpsRunAutomation" class="btn-p btn-p1" style="background:#075985;border-color:#38bdf8;color:#fff;">Run automation now</button>
	</div>
	<p style="margin:8px 0 0;color:#cbd5e1;">Run automation now checks GameMonetize for a new game using your saved settings.</p>
	<div id="gpsAutoStatus" data-endpoint="{{CONFIG_SITE_URL}}/gm-request.php?t=admin&amp;a=internalautomation" role="status" style="color:#bae6fd;margin:10px 0 0;">Loading settings…</div>
	<span id="gpsAutoElapsed" aria-hidden="true" hidden style="color:#cbd5e1;"></span>
</div>
<script>
(function(){
	var newGames=document.getElementById('gpsAutoNewGames'),rewrite=document.getElementById('gpsAutoRewrite'),words=document.getElementById('gpsAutoWords'),status=document.getElementById('gpsAutoStatus'),intervalInput=document.getElementById('gpsAutoMinutes'),save=document.getElementById('gpsSaveAutomation');if(!newGames)return;
	var endpoint = new URL(status.dataset.endpoint, location.href);
	var site = new URL('./', endpoint);
	function call(action,extra){var body=new URLSearchParams(Object.assign({action:action},extra||{}));return fetch(endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()}).then(function(r){return r.json()});}
	function addResultLink(label, path) {
		var link = document.createElement('a');
		link.href = new URL(path, site).href;
		link.textContent = label;
		link.style.marginLeft = '12px';
		status.appendChild(link);
	}
	function show(data, elapsed) {
		if (data.settings) {
			var interval = Number(data.settings.interval_seconds);
			var minutes = Math.floor(interval / 60);
			var seconds = interval % 60;
			document.getElementById('gpsAutoInterval').textContent = 'every ' + minutes + (minutes === 1 ? ' minute' : ' minutes') + (seconds ? ' ' + seconds + ' s' : '');
			newGames.checked = !!data.settings.new_games_enabled;
			rewrite.checked = !!data.settings.rewrite_enabled;
			words.value = data.settings.target_words;
			intervalInput.value = Math.max(1, Math.round(interval / 60));
			save.disabled = false;
		}
		status.textContent = data.error_message || data.success_message || '';
		if (elapsed !== undefined) status.append(' (' + elapsed + ' s)');
		if (Number.isInteger(data.game_id) && data.game_id > 0) {
			addResultLink('Edit game', 'admin/games/edit/' + data.game_id);
		}
		if (data.game_slug) {
			addResultLink('View published game', 'game/' + encodeURIComponent(data.game_slug));
		}
	}
	call('status').then(show).catch(function(){status.textContent='Could not load settings.'});
	save.addEventListener('click', function () {
		if (!intervalInput.reportValidity() || !words.reportValidity()) return;
		save.disabled = true;
		status.textContent = 'Saving…';
		call('update', {
			new_games_enabled: newGames.checked ? 1 : 0,
			rewrite_enabled: rewrite.checked ? 1 : 0,
			interval_seconds: intervalInput.valueAsNumber * 60,
			target_words: words.value
		}).then(show).catch(function () {
			status.textContent = 'Could not save settings.';
		}).finally(function () { save.disabled = false; });
	});
	var run = document.getElementById('gpsRunAutomation');
	var timer = document.getElementById('gpsAutoElapsed');
	run.addEventListener('click', function () {
		var startedAt = performance.now();
		function elapsedSeconds() {
			return ((performance.now() - startedAt) / 1000).toFixed(1);
		}
		run.disabled = true;
		status.textContent = 'Checking for a new game…';
		timer.hidden = false;
		timer.textContent = '0 s';
		var updateTimer = setInterval(function () {
			timer.textContent = Math.floor((performance.now() - startedAt) / 1000) + ' s';
		}, 1000);
		async function followRewrite(game, deadline) {
			var state;
			do {
				await new Promise(function (resolve) { setTimeout(resolve, 2000); });
				try {
					state = (await call('rewrite_status', {game_id: game.game_id})).rewrite_state;
				} catch (error) {
					state = 'pending';
				}
			} while (state === 'pending' && performance.now() < deadline);
			var messages = {
				saved: 'Cloud AI description saved. Reload the game page if you opened it before the rewrite finished.',
				failed: 'The game was published. Cloud AI could not save a rewrite. You can retry from Edit game.'
			};
			show({
				success_message: messages[state] || 'The game was published. The Cloud AI rewrite could not be confirmed.',
				game_id: game.game_id,
				game_slug: game.game_slug
			}, elapsedSeconds());
		}
		call('run_now').then(function (data) {
			show(data, elapsedSeconds());
			if (data.rewrite_state === 'pending' && Number.isInteger(data.game_id)) {
				return followRewrite(data, performance.now() + 75000);
			}
		}).catch(function () {
			show({error_message: 'Publication could not be confirmed. Check Games before trying again.'}, elapsedSeconds());
		}).finally(function () {
			clearInterval(updateTimer);
			timer.hidden = true;
			run.disabled = false;
		});
	});
})();
</script>
<div class="general-box stats-box-container _yt10 _yb10">
	{{NEWS}}
</div>

<div id="cmsUpdateModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:99999;align-items:center;justify-content:center;padding:20px;">
	<div style="width:100%;max-width:620px;background:#222436;border:1px solid #e11d48;border-radius:14px;padding:22px;color:#fff;">
		<h2 style="margin-top:0;">CMS Update Running</h2>

		<div style="width:100%;height:18px;background:#111;border-radius:20px;overflow:hidden;margin:15px 0;">
			<div id="cmsUpdateBar" style="height:100%;width:0%;background:#16a34a;transition:.3s;"></div>
		</div>

		<div id="cmsUpdateText" style="white-space:pre-wrap;line-height:1.6;">Preparing...</div>

		<div style="margin-top:15px;">
			<button type="button" id="cmsUpdateCloseBtn" class="btn-p btn-p1" style="display:none;">Close</button>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	if ({{GPS_AUTO_UPDATE_CHECK}}) {
		fetch('/assets/requests/admin/cms-update-check.php', {method: 'POST', credentials: 'same-origin'})
			.then(function (response) { return response.json(); })
			.then(function (data) {
				if (data.ok && data.update_available) window.location.reload();
			})
			.catch(function () {});
	}

	var btn = document.getElementById('cmsUpdateNowBtn');
	var modal = document.getElementById('cmsUpdateModal');
	var text = document.getElementById('cmsUpdateText');
	var bar = document.getElementById('cmsUpdateBar');
	var closeBtn = document.getElementById('cmsUpdateCloseBtn');

	if (btn && modal && text && bar) {

		function setProgress(percent, msg) {
			bar.style.width = percent + '%';
			text.textContent = msg;
		}

		btn.addEventListener('click', function () {
		if (!confirm('Start CMS update now?')) return;

		modal.style.display = 'flex';
		closeBtn.style.display = 'none';
		setProgress(10, 'Starting download...');

		fetch('/assets/requests/admin/cms-update-run.php?action=run', {
			method: 'POST',
			credentials: 'same-origin'
		})
		.then(function (response) { return response.json(); })
		.then(function (data) {
			if (!data.ok) {
				setProgress(100, 'Error: ' + (data.error || 'Unknown error'));
				closeBtn.style.display = 'inline-block';
				return;
			}

			var msg = data.message + '\n\n';
			msg += 'Version: ' + data.version + '\n';
			msg += 'Files replaced: ' + data.summary.files_replaced + '\n';
			msg += 'Files created: ' + data.summary.files_created + '\n';
			msg += 'Files same: ' + data.summary.files_same + '\n';
			msg += 'Files skipped: ' + data.summary.files_skipped + '\n';
			msg += 'HTACCESS blocks updated: ' + (data.summary.htaccess_patched || 0) + '\n';
			msg += 'DB tables created: ' + data.summary.db_tables_created + '\n';
			msg += 'DB columns added: ' + data.summary.db_columns_added + '\n';
			msg += 'Cleanup deleted: ' + data.summary.cleanup_deleted + '\n';
			msg += '\nUpdate completed successfully. You can close this window.';
			setProgress(100, msg);
			closeBtn.style.display = 'inline-block';
		})
		.catch(function (error) {
			setProgress(100, 'Request failed: ' + error);
			closeBtn.style.display = 'inline-block';
		});
	});

	closeBtn.addEventListener('click', function () {
			location.reload();
		});

		}
});
</script>
