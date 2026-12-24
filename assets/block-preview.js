/**
 * The Block preview tab on the preview screen.
 *
 * Sends the content as it stands in the editor, edits included, and draws the
 * blocks it would be saved as with WordPress's own editor components. Nothing
 * is saved, and nothing in the preview can be edited.
 *
 * The same file ships in the free plugin and in Pro. Everything that differs
 * between them comes in DOCXTOWP_PREVIEW.
 */
(function () {
	'use strict';

	var cfg  = window.DOCXTOWP_PREVIEW;
	var root = document.querySelector('[data-docxtowp-preview]');
	if (!cfg || !root) return;

	var bar      = root.querySelector('[data-preview-tabs]');
	var tabs     = Array.prototype.slice.call(root.querySelectorAll('[data-preview-tab]'));
	var editPane = root.querySelector('[data-preview-pane="edit"]');
	var viewPane = root.querySelector('[data-preview-pane="blocks"]');
	var message  = root.querySelector('[data-preview-message]');
	var canvas   = root.querySelector('[data-preview-canvas]');
	var typeSel  = document.querySelector(cfg.type_field);
	var titleEl  = document.querySelector(cfg.title_field);
	var types    = cfg.types || [];

	var wp      = window.wp || {};
	var editor  = null;   // Settings and definitions, fetched once.
	var mounted = null;   // The React root.
	var request = 0;      // Only the newest answer is drawn.
	var showing = false;

	function currentType() { return typeSel ? typeSel.value : 'post'; }

	function say(text, isError) {
		message.textContent = text || '';
		message.hidden = !text;
		message.classList.toggle('is-error', !!isError);
	}

	/* The content as it stands, from whichever editor tab is showing. */
	function content() {
		var ed = window.tinyMCE ? window.tinyMCE.get(cfg.editor) : null;
		var ta = document.getElementById(cfg.editor);
		if (ed && !ed.isHidden()) return ed.getContent();
		var raw = ta ? ta.value : '';
		return ed && window.switchEditors ? window.switchEditors.wpautop(raw) : raw;
	}

	function elementorOn() {
		var box = cfg.elementor_field ? document.querySelector(cfg.elementor_field) : null;
		// offsetParent is null while the row is hidden for this post type.
		return !!(box && box.checked && box.offsetParent !== null);
	}

	/* ── Drawing ─────────────────────────────────────────────────────────── */

	var registered = false;
	function registerBlocks(definitions) {
		if (registered) return;
		registered = true;
		var bootstrap = wp.blocks.unstable__bootstrapServerSideBlockDefinitions;
		if (bootstrap && definitions) bootstrap(definitions);
		if (!wp.blocks.getBlockType('core/paragraph')) wp.blockLibrary.registerCoreBlocks();
	}

	function styles() {
		var all    = editor.settings.styles || [];
		var preset = all.filter(function (s) { return s.__unstableType && s.__unstableType !== 'theme'; });
		// The editor's own rule: a theme with no editor styles gets the
		// default ones, or the text would fall back to the browser's font.
		var list   = preset.length !== all.length ? all.slice() : (editor.settings.defaultEditorStyles || []).concat(preset);
		var layout = (editor.settings.__experimentalFeatures || {}).layout || {};
		var css    = 'body{padding:24px 20px 40px;box-sizing:border-box}';
		// A theme that gives no content width gets the editor's usual one.
		if (!layout.contentSize) {
			css += ':where(.wp-block){max-width:840px;margin-left:auto;margin-right:auto}';
		}
		list.push({ css: css });
		return list;
	}

	function Preview(props) {
		var el = wp.element.createElement;
		var be = wp.blockEditor;
		// Marks everything inside inert: no clicks, no typing, no focus.
		var lock = wp.compose.useDisabled ? wp.compose.useDisabled() : undefined;

		var settings = Object.assign({}, editor.settings, {
			styles: props.styles,
			templateLock: 'all',
			hasFixedToolbar: true,
			isPreviewMode: true
		});

		// BlockCanvas shows the whole post and scrolls. BlockPreview, which
		// older versions of WordPress have instead, stops at 2,000 pixels.
		var body = be.BlockCanvas
			? el(be.BlockCanvas, { height: '100%', styles: props.styles },
				el('div', { ref: lock },
					props.title ? el('h1', { className: 'wp-block wp-block-post-title editor-post-title' }, props.title) : null,
					el(be.BlockList, { className: 'is-layout-constrained has-global-padding', renderAppender: false })
				)
			)
			: el(be.BlockPreview, { blocks: props.blocks, viewportWidth: 0 });

		return el(be.BlockEditorProvider, {
			value: props.blocks,
			settings: settings,
			onInput: function () {},
			onChange: function () {}
		}, body);
	}

	/* A block that cannot be drawn must not take the screen with it. */
	var Guard = null;
	function guard() {
		if (Guard) return Guard;
		var Base = wp.element.Component;
		Guard = function (props) { Base.call(this, props); this.state = { broken: false }; };
		Guard.prototype = Object.create(Base.prototype);
		Guard.prototype.constructor = Guard;
		Guard.getDerivedStateFromError = function () { return { broken: true }; };
		Guard.prototype.componentDidCatch = function () { canvas.hidden = true; say(cfg.strings.failed, true); };
		Guard.prototype.render = function () { return this.state.broken ? null : this.props.children; };
		return Guard;
	}

	function invalidCount(blocks) {
		return blocks.reduce(function (n, block) {
			return n + (block.isValid === false ? 1 : 0) + invalidCount(block.innerBlocks || []);
		}, 0);
	}

	function draw(html, id) {
		var el     = wp.element.createElement;
		var blocks = wp.blocks.parse(html);
		if (!blocks.length) {
			canvas.hidden = true;
			say(cfg.strings.empty);
			return;
		}

		var broken = invalidCount(blocks);
		say(broken ? cfg.strings.invalid.replace('%d', broken) : '');
		canvas.hidden = false;

		// The id as the key: every refresh starts from a clean editor.
		var tree = el(guard(), { key: id }, el(Preview, {
			blocks: blocks,
			styles: styles(),
			title: titleEl ? titleEl.value.trim() : ''
		}));

		if (wp.element.createRoot) {
			if (!mounted) mounted = wp.element.createRoot(canvas);
			mounted.render(tree);
		} else {
			wp.element.render(tree, canvas);
		}
	}

	/* ── Fetching ────────────────────────────────────────────────────────── */

	function refresh() {
		var id = ++request;

		if (elementorOn()) {
			canvas.hidden = true;
			say(cfg.elementor_text);
			return;
		}
		if (!wp.blocks || !wp.blockEditor || !wp.blockLibrary || !wp.element) {
			canvas.hidden = true;
			say(cfg.strings.unavailable, true);
			return;
		}

		say(cfg.strings.loading);

		var fd = new FormData();
		fd.append('action', cfg.action);
		fd.append('nonce', cfg.nonce);
		fd.append('post_type', currentType());
		fd.append('content', content());
		if (!editor) fd.append('editor', '1');

		fetch(cfg.ajax_url, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (resp) {
				// Kept even when a newer request has replaced this one.
				if (resp && resp.success && resp.data.settings) {
					editor = { settings: resp.data.settings, definitions: resp.data.definitions };
				}
				if (id !== request) return;
				if (!resp || !resp.success || !editor) {
					canvas.hidden = true;
					say((resp && resp.data && resp.data.message) || cfg.strings.failed, true);
					return;
				}
				registerBlocks(editor.definitions);
				draw(resp.data.content, id);
			})
			.catch(function (err) {
				if (id !== request) return;
				if (window.console) window.console.error('DocxToWP block preview:', err);
				canvas.hidden = true;
				say(cfg.strings.failed, true);
			});
	}

	/* ── Tabs ────────────────────────────────────────────────────────────── */

	function show(name) {
		showing = 'blocks' === name;
		tabs.forEach(function (tab) {
			var on = tab.getAttribute('data-preview-tab') === name;
			tab.classList.toggle('is-active', on);
			tab.setAttribute('aria-selected', on ? 'true' : 'false');
			tab.tabIndex = on ? 0 : -1;
		});
		editPane.hidden = showing;
		viewPane.hidden = !showing;
		if (showing) refresh();
		else request++;
	}

	tabs.forEach(function (tab, i) {
		tab.addEventListener('click', function () { show(tab.getAttribute('data-preview-tab')); });
		tab.addEventListener('keydown', function (e) {
			if ('ArrowRight' !== e.key && 'ArrowLeft' !== e.key) return;
			e.preventDefault();
			var next = tabs[(i + 1) % tabs.length];
			next.focus();
			next.click();
		});
	});

	/* No tab for a post type that is saved as classic HTML. */
	function syncType() {
		var on = types.indexOf(currentType()) !== -1;
		bar.hidden = !on;
		if (!on && showing) show('edit');
		else if (showing) refresh();
	}
	if (typeSel) typeSel.addEventListener('change', syncType);
	syncType();

	var elementorBox = cfg.elementor_field ? document.querySelector(cfg.elementor_field) : null;
	if (elementorBox) elementorBox.addEventListener('change', function () { if (showing) refresh(); });
	if (titleEl) titleEl.addEventListener('change', function () { if (showing) refresh(); });
}());
