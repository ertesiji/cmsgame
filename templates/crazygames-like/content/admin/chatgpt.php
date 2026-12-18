<div class="gamemonetize-main-headself">
	<i class="fa fa-flag-o"></i>
</div>

<div class="general-box _yt10 _yb10 _0e4">
	<form id="chatgptArea-form" method="POST">
		<div class="g-d5">
			<div class="r05-t _b-r _5e4">

				<span class="_f12">Provider</span>
				<select id="llm-provider" name="llm_provider" class="b-input" style="margin-bottom: 20px;">
					{{LLM_PROVIDER_OPTIONS}}
				</select>

				<p id="cms-ai-original-guide" style="display:none;margin:0 0 18px;">New games publish automatically with the original GameMonetize description. Choose and connect CMS AI Cloud to rewrite new descriptions after publication.</p>
				<div id="cms-ai-cloud-guide" style="display:none;margin:0 0 22px;padding:16px;border:1px solid #16a34a;background:#172c25;line-height:1.55;">
					<h3 style="margin:0 0 8px;color:#86efac;">CMS AI Cloud — no local model</h3>
					<p style="margin:0 0 12px;color:#dbeafe;">Recommended for Hostinger and other shared hosting. Sign in to your own OpenRouter account once; the AI runs online, so your hosting needs no AI model and your laptop may be switched off. The CMS uses free OpenRouter models when available.</p>
					<p style="margin:0 0 12px;color:#dbeafe;"><b>Up to 50 game descriptions per day</b> on the free tier. Your OpenRouter account gets 50 free-model requests per day. Retries and other free-model requests count toward the same limit.</p>
					<button type="button" id="cms-ai-cloud-connect" class="btn-p btn-p1">Connect free cloud AI</button>
					<p id="cms-ai-cloud-status" role="status" style="margin:12px 0 0;color:#f8d477;"></p>
					<details style="margin-top:12px;"><summary style="cursor:pointer;color:#67e8f9;">How it works</summary><ol><li>Press Connect free cloud AI.</li><li>Create or sign in to your OpenRouter account.</li><li>Approve the key for this website.</li><li>You return here automatically and the CMS saves CMS AI Cloud.</li></ol><p>The account and usage belong to the website owner. Free model availability and limits are controlled by OpenRouter and may change. <a href="https://openrouter.ai/collections/free-models" target="_blank" rel="noopener noreferrer">Check the current limits</a>. Never share the generated key.</p><p>To rewrite published games, enable existing-content rewriting under Dashboard → Internal Autopost &amp; AI Rewrite. Set the batch size using Rewrite Old Games Per Run below.</p></details>
				</div>

				<div id="ai-api-settings">
					<div class="ai-provider-group" data-provider="openrouter">
						<span class="_f12">OpenRouter API Key</span>
						<textarea style="height:80px;" class="b-input scroll-custom" name="openrouter_api_key" placeholder="Paste OpenRouter API key here">{{OPENROUTER_API_KEY}}</textarea>
					</div>

					<div id="failover-advanced-providers" style="display:none;">
						<div class="ai-provider-group" data-provider="gemini"><span class="_f12">Gemini API Key</span><textarea style="height:80px;" class="b-input scroll-custom" name="gemini_api_key" placeholder="Paste Gemini API key here">{{GEMINI_API_KEY}}</textarea></div>
						<div class="ai-provider-group" data-provider="groq"><span class="_f12">Groq API Key</span><textarea style="height:80px;" class="b-input scroll-custom" name="groq_api_key" placeholder="Paste Groq API key here">{{GROQ_API_KEY}}</textarea></div>
						<div class="ai-provider-group" data-provider="cloudflare"><span class="_f12">Cloudflare Account ID</span><input type="text" class="b-input" name="cloudflare_account_id" placeholder="Paste Cloudflare Account ID here" value="{{CLOUDFLARE_ACCOUNT_ID}}"><span class="_f12">Cloudflare Workers AI API Token</span><textarea style="height:80px;" class="b-input scroll-custom" name="cloudflare_api_token" placeholder="Paste Cloudflare Workers AI token here">{{CLOUDFLARE_API_TOKEN}}</textarea></div>
						<div class="ai-provider-group" data-provider="cerebras"><span class="_f12">Cerebras API Key</span><textarea style="height:80px;" class="b-input scroll-custom" name="cerebras_api_key" placeholder="Paste Cerebras API key here">{{CEREBRAS_API_KEY}}</textarea></div>
						<div class="ai-provider-group" data-provider="huggingface"><span class="_f12">Hugging Face API Key</span><textarea style="height:80px;" class="b-input scroll-custom" name="huggingface_api_key" placeholder="Paste Hugging Face token here">{{HUGGINGFACE_API_KEY}}</textarea></div>
					</div>

					<div class="ai-provider-group" data-provider="openai"><span class="_f12">OpenAI API Key</span><textarea style="height:80px;" class="b-input scroll-custom" name="openai_api_key" placeholder="Paste OpenAI API key here">{{OPENAI_API_KEY}}</textarea></div>
					<div class="ai-provider-group" data-provider="deepseek"><span class="_f12">DeepSeek API Key</span><textarea style="height:80px;" class="b-input scroll-custom" name="deepseek_api_key" placeholder="Paste DeepSeek API key here">{{DEEPSEEK_API_KEY}}</textarea></div>
					<div class="ai-provider-group" data-provider="mimo"><span class="_f12">MiMo API Key</span><textarea style="height:80px;" class="b-input scroll-custom" name="mimo_api_key" placeholder="Paste MiMo API key here">{{MIMO_API_KEY}}</textarea></div>
				</div>

				<p id="ai-provider-links" class="_f12" style="margin: 8px 0 20px 0; line-height: 1.6;">
					Get keys / docs:
					<a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener noreferrer">OpenAI</a>
					|
					<a href="https://platform.deepseek.com/" target="_blank" rel="noopener noreferrer">DeepSeek</a>
					|
					<a href="https://platform.xiaomimimo.com/" target="_blank" rel="noopener noreferrer">MiMo</a>
					|
					<a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener noreferrer">Gemini</a>
					|
					<a href="https://console.groq.com/keys" target="_blank" rel="noopener noreferrer">Groq</a>
					|
					<a href="https://openrouter.ai/keys" target="_blank" rel="noopener noreferrer">OpenRouter</a>
					|
					<a href="https://dash.cloudflare.com/?to=/:account/ai/workers-ai" target="_blank" rel="noopener noreferrer">Cloudflare Workers AI</a>
					|
					<a href="https://cloud.cerebras.ai/" target="_blank" rel="noopener noreferrer">Cerebras</a>
					|
					<a href="https://huggingface.co/settings/tokens" target="_blank" rel="noopener noreferrer">Hugging Face</a>
				</p>

				<span class="_f12">Template Game</span>
				<textarea data-ai-count="1" data-ai-max="2000" style="height:200px;width:500px;margin-bottom:6px;" class="b-input scroll-custom" name="template_game">{{CHATGPT_TEMPLATE_GAME}}</textarea>
				<small class="ai-char-counter" data-ai-for="template_game">0 / 2000 characters</small>

				<span class="_f12">Template Category</span>
				<textarea data-ai-count="1" data-ai-max="2000" style="height:200px;width:500px;margin-bottom:6px;" class="b-input scroll-custom" name="template_category">{{CHATGPT_TEMPLATE_CATEGORY}}</textarea>
				<small class="ai-char-counter" data-ai-for="template_category">0 / 2000 characters</small>

				<span class="_f12">Template Tags</span>
				<textarea data-ai-count="1" data-ai-max="2000" style="height:200px;width:500px;margin-bottom:6px;" class="b-input scroll-custom" name="template_tags">{{CHATGPT_TEMPLATE_TAGS}}</textarea>
				<small class="ai-char-counter" data-ai-for="template_tags">0 / 2000 characters</small>

			</div>

			<div class="r05-t _b-r _5e4 _f12">
				<div id="ai-model-settings">
				<span class="_f12">Model</span>
				<input type="text" name="chatgpt_model" class="b-input" value="{{CHATGPT_MODEL_VALUE}}" placeholder="Type model name here">

				<p class="_f12" style="margin: 8px 0 16px 0; line-height: 1.6;">
					Examples by provider:<br>
					<b>CMS AI Cloud:</b> openrouter/free<br>
					<b>OpenAI:</b> gpt-5.4-mini<br>
					<b>DeepSeek:</b> deepseek-flash<br>
					<b>MiMo:</b> mimo-v2.6-flash<br>
					<b>Gemini:</b> gemini-2.5-flash-lite<br>
					<b>Groq:</b> openai/gpt-oss-20b<br>
					<b>OpenRouter:</b> openrouter/auto<br>
					<b>Cloudflare:</b> @cf/meta/llama-3.1-8b-instruct
					<br><b>Cerebras:</b> llama3.1-8b
					<br><b>Hugging Face:</b> openai/gpt-oss-120b
				</p>
				</div>

				<span class="_f12">Maximum Words</span>
				<input type="number" name="maximum_words" class="b-input" placeholder="0 for disable" value="{{CHATGPT_MAXIMUM_WORDS}}">

				<span class="_f12">Rewrite Old Games Per Run</span>
				<input type="number" name="rewrite_old_games_limit" class="b-input" placeholder="1" value="{{REWRITE_OLD_GAMES_LIMIT}}">

				<p class="_f12" style="height: 0"></p>
				<p>Guides For Template Game</p>
				<p style="margin: 0;">$title -> title of the game</p>
				<p style="margin: 0;">$description -> description of the game</p>
				<p style="margin: 0;">$category -> category for the game</p>
				<p style="margin: 0;">$tags -> tags for the game</p>
				<p style="margin: 0;">$game_link -> a link of random similar game</p>
				<p style="margin: 0;">$game_first_word -> a link of random similar game based on first word</p>
				<p style="margin: 0;">$game_second_word -> a link of random similar game based on second word</p>
				<p style="margin: 0;">$three_random_game -> 3 game link of random similar game</p>
				<p style="margin: 0;">$random_similar_tags -> A link of random similar tags</p>
				<p style="margin: 0;">$random_tags_link -> A link of random tags</p>
			</div>
		</div>

		<div class="_a-r _5e4 _b-t">
			<button type="submit" class="btn-p btn-p1">
				<i class="fa fa-check icon-middle"></i>
				@save@
			</button>
		</div>
	</form>

	<script>
	(function () {
		var cloudConnectButton = document.getElementById('cms-ai-cloud-connect');
		var cloudStatus = document.getElementById('cms-ai-cloud-status');
		var oauthStoragePrefix = 'gps_openrouter_pkce_' + window.location.host + window.location.pathname;

		function base64Url(bytes) {
			var binary = '';
			for (var i = 0; i < bytes.length; i++) binary += String.fromCharCode(bytes[i]);
			return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
		}

		function randomToken(size) {
			var bytes = new Uint8Array(size);
			window.crypto.getRandomValues(bytes);
			return base64Url(bytes);
		}

		async function sha256Base64Url(value) {
			var digest = await window.crypto.subtle.digest('SHA-256', new TextEncoder().encode(value));
			return base64Url(new Uint8Array(digest));
		}

		function cleanCallbackUrl() {
			var url = new URL(window.location.href);
			url.searchParams.delete('code');
			url.searchParams.delete('state');
			return url.toString();
		}

		async function connectCloudAi() {
			if (!window.crypto || !window.crypto.subtle || !window.sessionStorage) {
				cloudStatus.textContent = 'This browser cannot create a secure connection. Use a current browser over HTTPS.';
				cloudStatus.style.color = '#ff9ca8';
				return;
			}
			cloudConnectButton.disabled = true;
			cloudStatus.textContent = 'Opening secure OpenRouter sign-in...';
			var verifier = randomToken(64);
			var state = randomToken(32);
			var challenge = await sha256Base64Url(verifier);
			window.sessionStorage.setItem(oauthStoragePrefix + '_verifier', verifier);
			window.sessionStorage.setItem(oauthStoragePrefix + '_state', state);
			var authUrl = new URL('https://openrouter.ai/auth');
			authUrl.searchParams.set('callback_url', cleanCallbackUrl());
			authUrl.searchParams.set('code_challenge', challenge);
			authUrl.searchParams.set('code_challenge_method', 'S256');
			authUrl.searchParams.set('state', state);
			authUrl.searchParams.set('key_label', 'GamePortalScript ' + window.location.host);
			window.location.assign(authUrl.toString());
		}

		function showCloudConnected() {
			cloudConnectButton.style.display = 'none';
			cloudStatus.textContent = 'Connected';
			cloudStatus.style.color = '#86efac';
		}

		async function finishCloudAiConnection() {
			var query = new URLSearchParams(window.location.search);
			var code = query.get('code');
			if (!code) return;
			var returnedState = query.get('state') || '';
			var expectedState = window.sessionStorage.getItem(oauthStoragePrefix + '_state') || '';
			var verifier = window.sessionStorage.getItem(oauthStoragePrefix + '_verifier') || '';
			if (!verifier || !expectedState || returnedState !== expectedState) {
				cloudStatus.textContent = 'Secure sign-in could not be verified. Press Connect free cloud AI and try again.';
				cloudStatus.style.color = '#ff9ca8';
				return;
			}
			cloudConnectButton.disabled = true;
			cloudStatus.textContent = 'Finishing secure connection...';
			try {
				var response = await fetch('https://openrouter.ai/api/v1/auth/keys', {
					method: 'POST',
					headers: {'Content-Type': 'application/json'},
					body: JSON.stringify({code: code, code_verifier: verifier, code_challenge_method: 'S256'})
				});
				var payload = await response.json();
				if (!response.ok || !payload.key) throw new Error((payload.error && payload.error.message) || payload.message || ('HTTP ' + response.status));
				var keyBox = document.querySelector('[name="openrouter_api_key"]');
				var provider = document.getElementById('llm-provider');
				var model = document.querySelector('[name="chatgpt_model"]');
				if (!keyBox || !provider) throw new Error('CMS AI settings form is incomplete.');
				cloudStatus.textContent = 'Saving CMS AI Cloud...';
				var saved = await fetch(Ajaxrequest() + '?t=admin&a=chatgpt', {
					method: 'POST',
					credentials: 'same-origin',
					headers: {'X-Requested-With': 'XMLHttpRequest'},
					body: new URLSearchParams({cms_cloud_connect: '1', openrouter_api_key: payload.key})
				});
				var result = await saved.json();
				if (!saved.ok || Number(result.status) !== 200) throw new Error(result.error_message || 'The website could not save the connection.');
				keyBox.value = payload.key;
				provider.value = 'cmscloud';
				if (model) model.value = 'openrouter/free';
				toggleProviderSettings();
				showCloudConnected();
			} catch (error) {
				cloudStatus.textContent = 'Connection failed: ' + error.message;
				cloudStatus.style.color = '#ff9ca8';
				cloudConnectButton.disabled = false;
			} finally {
				window.sessionStorage.removeItem(oauthStoragePrefix + '_verifier');
				window.sessionStorage.removeItem(oauthStoragePrefix + '_state');
				window.history.replaceState({}, document.title, cleanCallbackUrl());
			}
		}

		if (cloudConnectButton) cloudConnectButton.addEventListener('click', function () {
			connectCloudAi().catch(function (error) {
				cloudStatus.textContent = 'Connection failed: ' + error.message;
				cloudStatus.style.color = '#ff9ca8';
				cloudConnectButton.disabled = false;
			});
		});

		var maxLimit = 2000;

		function toggleProviderSettings() {
			var provider = document.getElementById('llm-provider');
			if (!provider) return;
			var cloud = provider.value === 'cmscloud';
			var original = provider.value === 'no_ai';
			document.getElementById('cms-ai-original-guide').style.display = original ? 'block' : 'none';
			var groups = document.querySelectorAll('.ai-provider-group');
			var advancedPanel = document.getElementById('failover-advanced-providers');
			var selected = null;
			document.getElementById('cms-ai-cloud-guide').style.display = cloud ? 'block' : 'none';
			['ai-api-settings', 'ai-provider-links', 'ai-model-settings'].forEach(function (id) {
				document.getElementById(id).style.display = cloud || original ? 'none' : 'block';
			});
			groups.forEach(function (group) {
				var visible = !cloud && group.dataset.provider === provider.value;
				group.style.display = visible ? 'block' : 'none';
				if (visible) selected = group;
			});
			advancedPanel.style.display = selected && advancedPanel.contains(selected) ? 'block' : 'none';
		}

		function getEditorValue(box) {
			if (typeof tinymce !== 'undefined') {
				var editor = tinymce.get(box.id || box.name);
				if (editor) {
					return editor.getContent({ format: 'text' }) || '';
				}
			}
			return box.value || '';
		}

		function updateCounter(box) {
			var counter = document.querySelector('.ai-char-counter[data-ai-for="' + box.name + '"]');
			if (!counter) return;

			var len = getEditorValue(box).length;
			counter.textContent = len + ' / ' + maxLimit + ' characters max';

			if (len > maxLimit) {
	counter.style.setProperty('color', '#ff3333', 'important');
	counter.style.setProperty('font-weight', '700', 'important');
	counter.style.setProperty('display', 'block', 'important');
	counter.style.setProperty('margin', '6px 0 12px 0', 'important');

	box.style.setProperty('border', '2px solid #ff3333', 'important');
	box.style.setProperty('box-shadow', '0 0 0 1px #ff3333', 'important');
} else {
	counter.style.setProperty('color', '#999', 'important');
	counter.style.setProperty('font-weight', '400', 'important');
	counter.style.setProperty('display', 'block', 'important');
	counter.style.setProperty('margin', '6px 0 12px 0', 'important');

	box.style.removeProperty('border');
	box.style.removeProperty('box-shadow');
}
		}

		function bindCounters() {
			var boxes = document.querySelectorAll('textarea[data-ai-count="1"]');

			boxes.forEach(function (box) {
				box.setAttribute('data-ai-max', maxLimit);

				if (!box.id) {
					box.id = 'ai_' + box.name;
				}

				box.addEventListener('input', function () {
					updateCounter(box);
				});

				if (typeof tinymce !== 'undefined') {
					var editor = tinymce.get(box.id);
					if (editor) {
						editor.on('keyup change input paste setcontent', function () {
							updateCounter(box);
						});
					}
				}

				updateCounter(box);
			});
		}

		document.addEventListener('DOMContentLoaded', function () {
			bindCounters();
			var provider = document.getElementById('llm-provider');
			if (provider) provider.addEventListener('change', toggleProviderSettings);
			toggleProviderSettings();
			var savedCloudKey = document.querySelector('[name="openrouter_api_key"]');
			if (provider && provider.value === 'cmscloud' && savedCloudKey && savedCloudKey.value.trim() && cloudStatus) {
				showCloudConnected();
			}
			finishCloudAiConnection().catch(function (error) {
				if (cloudStatus) {
					cloudStatus.textContent = 'Connection failed: ' + error.message;
					cloudStatus.style.color = '#ff9ca8';
				}
			});

			setTimeout(bindCounters, 500);
			setTimeout(bindCounters, 1500);

			var form = document.getElementById('chatgptArea-form');
			if (form) {
				form.addEventListener('submit', function (e) {
					var boxes = document.querySelectorAll('textarea[data-ai-count="1"]');

					for (var i = 0; i < boxes.length; i++) {
						var box = boxes[i];
						var len = getEditorValue(box).length;

						if (len > maxLimit) {
							e.preventDefault();
							updateCounter(box);
							alert('This AI template is too long. Maximum allowed is ' + maxLimit + ' characters.');
							return false;
						}
					}
				});
			}
		});
	})();
	</script>
</div>
