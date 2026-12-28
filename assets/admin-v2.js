/* global DTPOST, tinyMCE */
(function () {
	'use strict';

	/* ── Helpers ───────────────────────────────────────────────────────────── */
	function qs(s, c)  { return (c || document).querySelector(s); }
	function qsa(s, c) { return Array.from((c || document).querySelectorAll(s)); }
	function esc(s)    { var d = document.createElement('div'); d.textContent = String(s||''); return d.innerHTML; }

	function showNotice(msg, type) {
		var box = qs('#dtpost-notice');
		var txt = qs('#dtpost-notice-msg');
		if (!box) { alert(msg); return; }
		box.className = 'dtpost-notice dtpost-notice-' + (type || 'error');
		if (txt) txt.textContent = msg;
		box.style.display = 'flex';
		box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}
	function hideNotice() {
		var box = qs('#dtpost-notice');
		if (box) box.style.display = 'none';
	}

	/* The Import SEO check's number counts up while its ring fills (CSS).
	   Only on a card's first appearance, never on the preview's live refresh. */
	function countUp(scope) {
		var num = qs('.dtpost-check.is-animated .dtpost-check__num', scope);
		if (!num || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
		var target = parseInt(num.getAttribute('data-count'), 10) || 0;
		var delay  = 400;
		var length = 1800;
		var start  = null;
		num.textContent = '0';
		function step(now) {
			if (start === null) start = now + delay;
			var t = Math.max(0, Math.min(1, (now - start) / length));
			var eased = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
			num.textContent = String(Math.round(eased * target));
			if (t < 1) requestAnimationFrame(step);
		}
		requestAnimationFrame(step);
	}
	if (qs('.dtpost-success-row > .dtpost-check')) countUp(qs('.dtpost-success-wrap'));

	function slugify(s) {
		return (s||'').toLowerCase()
			.replace(/[^\w\s-]/g,'').replace(/[\s_]+/g,'-').replace(/^-+|-+$/g,'');
	}

	/* =========================================================================
	   UPLOAD PAGE
	   ========================================================================= */
	var uploadForm = qs('#dtpost-upload-form');
	if (uploadForm) {
		var docxDrop  = qs('#dtpost-docx-dropzone');
		var docxInput = qs('#docx_file');
		var imgInput  = qs('#featured_image');
		var imgThumb  = qs('#dtpost-img-thumb-inner');
		var progWrap  = qs('#dtpost-progress');
		var progFill  = qs('#dtpost-prog-fill');
		var progLabel = qs('#dtpost-prog-label');
		var uploadBtn = qs('#dtpost-upload-btn');
		var errBox    = qs('#dtpost-upload-error');
		var docxName  = qs('#dtpost-docx-name');

		function showUploadErr(msg) {
			if (!errBox) return;
			errBox.textContent = msg;
			errBox.style.display = 'block';
		}

		/* Convert & Preview stays disabled until the open tab has a document:
		   a file chosen, a link typed or a Media Library document picked
		   (1.5.4). `uploading` keeps it disabled while a request runs. */
		var uploading = false;

		function hasDocument() {
			if (typeof activeSource === 'undefined') return false;
			if (activeSource === 'file') {
				return !!(docxInput && docxInput.files && docxInput.files[0]);
			}
			if (activeSource === 'media') {
				var m = qs('#dtpost_media_id');
				return !!(m && m.value);
			}
			if (activeSource === 'google') {
				var g = qs('#dtpost_google_link');
				return !!(g && g.value.trim());
			}
			return false;
		}

		function updateCta() {
			if (uploadBtn) uploadBtn.disabled = uploading || !hasDocument();
		}

		/* Drag-drop */
		if (docxDrop) {
			['dragenter','dragover'].forEach(function(e) {
				docxDrop.addEventListener(e, function(ev) { ev.preventDefault(); docxDrop.classList.add('dtpost-drag-over'); });
			});
			['dragleave','drop'].forEach(function(e) {
				docxDrop.addEventListener(e, function(ev) { ev.preventDefault(); docxDrop.classList.remove('dtpost-drag-over'); });
			});
			docxDrop.addEventListener('drop', function(ev) {
				var files = ev.dataTransfer ? ev.dataTransfer.files : null;
				if (!files || !files[0]) return;
				setDocx(files[0]);
				if (files.length > 1) showMultiFiles(files.length);
			});
		}
		if (docxInput) docxInput.addEventListener('change', function() { if (this.files[0]) setDocx(this.files[0]); });

		/* More than one file dropped: say why only the first was taken, and
		   where importing them all at once lives. Shown after setDocx(), which
		   hides the box, and only when the first file was accepted. */
		function showMultiFiles(count) {
			var box = qs('#dtpost-multi-files');
			if (!box || !DTPOST.strings.multi_files || !docxInput.files || !docxInput.files[0]) return;
			box.textContent = DTPOST.strings.multi_files.replace('%d', count) + ' ';
			var a = document.createElement('a');
			a.href = DTPOST.bulk_url;
			a.textContent = DTPOST.strings.multi_files_link;
			box.appendChild(a);
			box.style.display = 'block';
		}

		function setDocx(file) {
			if (errBox) errBox.style.display = 'none';
			var multi = qs('#dtpost-multi-files');
			if (multi) multi.style.display = 'none';
			var ext = file.name.split('.').pop().toLowerCase();
			if (ext !== 'docx' && ext !== 'md' && ext !== 'markdown') { showUploadErr(DTPOST.strings.invalid_type); return; }
			if (DTPOST.max_mb && file.size > DTPOST.max_mb * 1024 * 1024) { showUploadErr(DTPOST.strings.file_too_large); return; }
			try { var dt = new DataTransfer(); dt.items.add(file); docxInput.files = dt.files; } catch(e) {}
			if (docxDrop)  docxDrop.classList.add('dtpost-has-file');
			if (docxName)  docxName.textContent = file.name;
			showDocxCard(file, ext);
			updateCta();
		}

		/* The chosen file as a card: type, name, size and Remove (1.5.4). */
		var docxCard   = qs('#dtpost-docx-card');
		var docxType   = qs('#dtpost-docx-type');
		var docxMeta   = qs('#dtpost-docx-meta');
		var docxRemove = qs('#dtpost-docx-remove');

		function formatSize(bytes) {
			if (bytes < 1024) return bytes + ' B';
			if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
			return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
		}

		function showDocxCard(file, ext) {
			if (!docxCard) return;
			var markdown = ext === 'md' || ext === 'markdown';
			if (docxType) {
				docxType.textContent = markdown ? 'MD' : 'DOCX';
				docxType.classList.toggle('is-md', markdown);
			}
			if (docxMeta) docxMeta.textContent = formatSize(file.size) + ' · ' + (markdown ? (DTPOST.strings.file_md || 'Markdown') : (DTPOST.strings.file_docx || 'Word document'));
			docxCard.hidden = false;
		}

		if (docxRemove) {
			docxRemove.addEventListener('click', function(ev) {
				ev.preventDefault();
				ev.stopPropagation();
				clearDocx();
				var multi = qs('#dtpost-multi-files');
				if (multi) multi.style.display = 'none';
				if (errBox) errBox.style.display = 'none';
				if (docxInput) docxInput.focus();
			});
		}

		var imgRemove = qs('#dtpost-img-remove');

		if (imgInput) {
			imgInput.addEventListener('change', function() {
				var f = this.files[0];
				if (imgRemove) imgRemove.hidden = !f;
				if (!f || !imgThumb) return;
				var r = new FileReader();
				r.onload = function(e) {
					var oldImg = qs('img', imgThumb);
					if (oldImg) oldImg.remove();
					var svg = qs('svg', imgThumb);
					if (svg) svg.style.display = 'none';
					var img = document.createElement('img');
					img.src = e.target.result;
					img.style.width = '100%';
					img.style.height = '100%';
					img.style.objectFit = 'cover';
					imgThumb.appendChild(img);
				};
				r.readAsDataURL(f);
			});
		}

		/* ── Tabs: document and featured image ─────────────────────────────
		   Each pair is upload or Media Library. Switching clears the one left
		   behind, and the submit drops whichever is hidden, so the server only
		   ever receives one source of each. */
		var activeSource = 'file';
		var activeImage  = 'upload';

		function switchTabs(tabs, attr, which) {
			tabs.forEach(function(tab) {
				var on = tab.dataset[attr] === which;
				tab.classList.toggle('is-active', on);
				tab.setAttribute('aria-selected', on ? 'true' : 'false');
				var panel = qs('#' + tab.getAttribute('aria-controls'));
				if (panel) panel.hidden = !on;
			});
			if (errBox) errBox.style.display = 'none';
		}

		function resetThumb(box) {
			if (!box) return;
			var old = qs('img', box);
			if (old) old.remove();
			var svg = qs('svg', box);
			if (svg) svg.style.display = '';
		}

		function clearDocx() {
			if (docxInput) docxInput.value = '';
			if (docxDrop)  docxDrop.classList.remove('dtpost-has-file');
			if (docxName)  docxName.textContent = '';
			if (docxCard)  docxCard.hidden = true;
			updateCta();
		}

		function clearDocMedia() {
			var id = qs('#dtpost_media_id');
			var chip = qs('#dtpost-media-chosen');
			if (id)   id.value = '';
			if (chip) chip.classList.add('is-empty');
			updateCta();
		}

		var imgMediaThumb = qs('#dtpost-img-media-thumb');
		var imgMediaName  = qs('#dtpost-img-media-name');
		var imgMediaClear = qs('#dtpost-img-media-clear');
		var imgMediaField = qs('#dtpost_featured_media_id');
		var imgMediaBlank = imgMediaName ? imgMediaName.textContent : '';

		function clearImgUpload() {
			if (imgInput) imgInput.value = '';
			resetThumb(imgThumb);
			if (imgRemove) imgRemove.hidden = true;
		}

		if (imgRemove) {
			imgRemove.addEventListener('click', function(ev) {
				ev.preventDefault();
				ev.stopPropagation();
				clearImgUpload();
				if (imgInput) imgInput.focus();
			});
		}

		function clearImgMedia() {
			if (imgMediaField) imgMediaField.value = '';
			resetThumb(imgMediaThumb);
			if (imgMediaName)  imgMediaName.textContent = imgMediaBlank;
			if (imgMediaClear) imgMediaClear.hidden = true;
		}

		var docTabs = qsa('#dtpost-doc-tabs .dtpost-source-tab');
		docTabs.forEach(function(tab) {
			tab.addEventListener('click', function() {
				activeSource = tab.dataset.source;
				switchTabs(docTabs, 'source', activeSource);
				if (activeSource !== 'file')  clearDocx();
				if (activeSource !== 'media') clearDocMedia();
				if (activeSource !== 'google') { var gl = qs('#dtpost_google_link'); if (gl) gl.value = ''; }
				if (activeSource === 'google') { var gf = qs('#dtpost_google_link'); if (gf) gf.focus(); }
				updateCta();
			});
		});

		var googleField = qs('#dtpost_google_link');
		if (googleField) googleField.addEventListener('input', updateCta);

		/* Sent from the Google Docs add-on (1.5.12): the link is already filled
		   in, so open its tab. The import still waits for the button. */
		var googleTab = qs('#dtpost-tab-google');
		if (googleTab && googleField && googleField.hasAttribute('data-from-addon')) googleTab.click();

		var imgTabs = qsa('#dtpost-img-tabs .dtpost-source-tab');
		imgTabs.forEach(function(tab) {
			tab.addEventListener('click', function() {
				activeImage = tab.dataset.imageSource;
				switchTabs(imgTabs, 'imageSource', activeImage);
				if (activeImage !== 'upload') clearImgUpload();
				if (activeImage !== 'media')  clearImgMedia();
			});
		});

		/* WordPress's own picker. If wp.media is somehow missing, say so
		   rather than throwing on click. */
		function picker(opts, onPick) {
			var frame = null;
			return function() {
				if (typeof wp === 'undefined' || !wp.media) {
					showUploadErr(DTPOST.strings.no_media || DTPOST.strings.error);
					return;
				}
				if (!frame) {
					frame = wp.media(opts);
					frame.on('select', function() {
						var item = frame.state().get('selection').first();
						if (item) onPick(item.toJSON());
					});
				}
				frame.open();
			};
		}

		var openDocPicker = picker({
			title: DTPOST.strings.media_title || 'Choose a document',
			button: { text: DTPOST.strings.media_button || 'Use this document' },
			library: { type: DTPOST.docx_mime },
			multiple: false
		}, function(att) {
			qs('#dtpost_media_id').value = att.id;
			qs('#dtpost-media-chosen-name').textContent = att.filename || att.title || '';
			qs('#dtpost-media-chosen').classList.remove('is-empty');
			if (errBox) errBox.style.display = 'none';
			updateCta();
		});

		var openImgPicker = picker({
			title: DTPOST.strings.img_media_title || 'Choose a featured image',
			button: { text: DTPOST.strings.img_media_button || 'Use this image' },
			library: { type: 'image' },
			multiple: false
		}, function(att) {
			var src = (att.sizes && (att.sizes.thumbnail || att.sizes.medium) || att).url;
			imgMediaField.value = att.id;
			resetThumb(imgMediaThumb);
			var svg = qs('svg', imgMediaThumb);
			if (svg) svg.style.display = 'none';
			var img = document.createElement('img');
			img.src = src;
			img.alt = '';
			imgMediaThumb.appendChild(img);
			if (imgMediaName)  imgMediaName.textContent = att.filename || att.title || '';
			if (imgMediaClear) imgMediaClear.hidden = false;
		});

		var docPickBtn = qs('#dtpost-media-pick');
		if (docPickBtn) docPickBtn.addEventListener('click', openDocPicker);
		var docClear = qs('#dtpost-media-clear');
		if (docClear) docClear.addEventListener('click', clearDocMedia);

		var imgPickBtn = qs('#dtpost-img-media-pick');
		if (imgPickBtn)    imgPickBtn.addEventListener('click', openImgPicker);
		if (imgMediaThumb) imgMediaThumb.addEventListener('click', openImgPicker);
		if (imgMediaClear) imgMediaClear.addEventListener('click', clearImgMedia);

		/* Disabled from the start: nothing is chosen yet. A browser that
		   restores a typed link or file on Back is picked up here too. */
		updateCta();

		uploadForm.addEventListener('submit', function(e) {
			e.preventDefault();
			if (errBox) errBox.style.display = 'none';

			var mediaField = qs('#dtpost_media_id');
			var hasFile  = activeSource === 'file' && docxInput && docxInput.files && docxInput.files[0];
			var hasMedia = activeSource === 'media' && mediaField && mediaField.value;
			var gField   = qs('#dtpost_google_link');
			var hasLink  = activeSource === 'google' && gField && gField.value.trim();

			if (!hasFile && !hasMedia && !hasLink) {
				showUploadErr(activeSource === 'google'
					? (DTPOST.strings.need_link || DTPOST.strings.invalid_type)
					: activeSource === 'media'
					? (DTPOST.strings.need_media || DTPOST.strings.invalid_type)
					: DTPOST.strings.invalid_type);
				return;
			}

			var fd = new FormData(uploadForm);
			fd.set('action', 'dtpost_upload_docx');
			fd.set('nonce',  DTPOST.nonce);

			/* Only the visible source of each is sent. */
			if (activeSource !== 'file')  fd.delete('docx_file');
			if (activeSource !== 'media') fd.delete('dtpost_media_id');
			if (activeSource !== 'google') fd.delete('dtpost_google_link');
			if (activeImage !== 'upload') fd.delete('featured_image');
			if (activeImage !== 'media')  fd.delete('dtpost_featured_media_id');

			uploading = true;
			updateCta();
			if (progWrap) progWrap.style.display = 'block';
			if (progFill)  progFill.style.width = '10%';
			if (progLabel) progLabel.textContent = DTPOST.strings.uploading;

			var xhr = new XMLHttpRequest();
			xhr.open('POST', DTPOST.ajax_url);
			xhr.upload.onprogress = function(ev) {
				if (ev.lengthComputable && progFill)
					progFill.style.width = Math.round(ev.loaded/ev.total*70) + '%';
			};
			xhr.onload = function() {
				if (progFill)  progFill.style.width = '90%';
				if (progLabel) progLabel.textContent = DTPOST.strings.parsing;
				var resp;
				try { resp = JSON.parse(xhr.responseText); } catch(ex) { resp = null; }
				if (resp && resp.success && resp.data && resp.data.redirect) {
					if (progFill) {
						progFill.style.width = '100%';
						progFill.style.background = '#00a32a';
					}
					if (progLabel) progLabel.textContent = 'Complete! Redirecting...';
					setTimeout(function() {
						window.location.href = resp.data.redirect;
					}, 400);
				} else {
					showUploadErr((resp && resp.data && resp.data.message) || DTPOST.strings.error);
					uploading = false;
					updateCta();
					if (progWrap) progWrap.style.display = 'none';
					if (progFill) progFill.style.width = '0';
				}
			};
			xhr.onerror = function() {
				showUploadErr(DTPOST.strings.error);
				uploading = false;
				updateCta();
				if (progWrap)  progWrap.style.display = 'none';
			};
			xhr.send(fd);
		});
	}

	/* =========================================================================
	   PREVIEW + PUBLISH PAGE
	   ========================================================================= */
	var publishBtn   = qs('#dtpost-publish-btn');
	var saveDraftBtn = qs('#dtpost-save-draft');

	if (publishBtn || saveDraftBtn) {

		/* Elements */
		var titleInput    = qs('#dtpost-post-title');
		var slugDisplay   = qs('#dtpost-slug-display');
		var slugInput     = qs('#dtpost-post-slug');
		var slugEditBtn   = qs('#dtpost-slug-edit-btn');
		var slugEditWrap  = qs('#dtpost-slug-edit-wrap');
		var slugOkBtn     = qs('#dtpost-slug-ok');
		var slugCancelBtn = qs('#dtpost-slug-cancel');
		var statusSel     = qs('#dtpost-post-status');
		var postTypeSel   = qs('#dtpost-post-type');
		var authorSel     = qs('#dtpost-post-author');
		var pubLabel      = qs('#dtpost-pub-label');
		var modal         = qs('#dtpost-modal');
		var modalOk       = qs('#dtpost-modal-ok');
		var modalCancel   = qs('#dtpost-modal-cancel');
		var modalX        = qs('#dtpost-modal-x');
		var modalTitle    = qs('#dtpost-modal-title');
		var modalBody     = qs('#dtpost-modal-body');

		/* ── Slug editing ──────────────────────────────────────────────────── */
		if (slugEditBtn && slugEditWrap) {
			slugEditBtn.addEventListener('click', function(e) {
				e.preventDefault();
				slugEditWrap.style.display = 'flex';
				slugEditBtn.style.display  = 'none';
				if (slugInput) slugInput.focus();
			});
		}
		function applySlug() {
			if (!slugInput) return;
			var s = slugify(slugInput.value);
			slugInput.value = s;
			if (slugDisplay) slugDisplay.textContent = s;
			if (slugEditWrap) slugEditWrap.style.display = 'none';
			if (slugEditBtn)  slugEditBtn.style.display  = 'inline-flex';
		}
		if (slugOkBtn)     slugOkBtn.addEventListener('click', function(e) { e.preventDefault(); applySlug(); });
		if (slugCancelBtn) slugCancelBtn.addEventListener('click', function(e) { e.preventDefault(); applySlug(); });
		if (slugInput) {
			slugInput.addEventListener('keydown', function(e) {
				if (e.key === 'Enter')  { e.preventDefault(); applySlug(); }
				if (e.key === 'Escape') { e.preventDefault(); applySlug(); }
			});
		}

		/* ── Title → slug sync ─────────────────────────────────────────────── */
		// A slug the document gave is the author's choice, so editing the title
		// does not overwrite it. It can still be edited by hand.
		if (titleInput && !(slugInput && slugInput.getAttribute('data-from-document'))) {
			titleInput.addEventListener('input', function() {
				var s = slugify(this.value);
				if (slugInput)   slugInput.value         = s;
				if (slugDisplay) slugDisplay.textContent = s;
			});
		}

		/* ── Status → button label ─────────────────────────────────────────── */
		function syncStatus() {
			if (!statusSel) return;
			var v = statusSel.value;
			var labels = { publish: 'Publish', draft: 'Save Draft', pending: 'Submit for Review', private: 'Publish Privately' };
			if (pubLabel) pubLabel.textContent = labels[v] || 'Publish';
		}
		if (statusSel) { statusSel.addEventListener('change', syncStatus); syncStatus(); }

		/* ── Tags ──────────────────────────────────────────────────────────── */
		initTags();

		/* ── Import SEO check ──────────────────────────────────────────────────
		   Scored on the server, so the rules and their wording live in one place
		   (DTPost_SEO_Check). Re-run a moment after the person stops typing; a
		   slower answer to an older request is ignored. */
		var checkPanel = qs('#dtpost-check-panel');
		var checkTimer = null;
		var checkSeq   = 0;
		function editorContent() {
			var ed = (typeof tinyMCE !== 'undefined') ? tinyMCE.get('dtpost_content_editor') : null;
			if (ed && !ed.isHidden()) return ed.getContent();
			var ta = qs('#dtpost_content_editor');
			return ta ? ta.value : '';
		}
		function refreshCheck() {
			if (!checkPanel) return;
			clearTimeout(checkTimer);
			checkTimer = setTimeout(function() {
				var seq = ++checkSeq;
				var fd  = new FormData();
				fd.append('action',  'dtpost_seo_check');
				fd.append('nonce',   DTPOST.nonce);
				fd.append('title',   titleInput ? titleInput.value : '');
				fd.append('slug',    slugInput ? slugInput.value : '');
				fd.append('content', editorContent());
				fetch(DTPOST.ajax_url, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(resp) {
						if (seq !== checkSeq || !resp || !resp.success) return;
						checkPanel.innerHTML = resp.data.html;
					})
					.catch(function() {});
			}, 700);
		}
		if (checkPanel) {
			[titleInput, slugInput, qs('#dtpost_content_editor')].forEach(function(el) {
				if (el) el.addEventListener('input', refreshCheck);
			});
			if (slugOkBtn)     slugOkBtn.addEventListener('click', refreshCheck);
			if (slugCancelBtn) slugCancelBtn.addEventListener('click', refreshCheck);

			// TinyMCE may start after this script runs.
			var hookEditor = function(ed) {
				if (ed && ed.id === 'dtpost_content_editor') ed.on('change keyup undo redo', refreshCheck);
			};
			if (typeof tinyMCE !== 'undefined') {
				if (tinyMCE.get('dtpost_content_editor')) hookEditor(tinyMCE.get('dtpost_content_editor'));
				tinyMCE.on('AddEditor', function(e) { hookEditor(e.editor); });
			}
			countUp(checkPanel);
		}

		/* ── Modal wiring ──────────────────────────────────────────────────── */
		function closeModal() { if (modal) modal.style.display = 'none'; }
		if (modalCancel) modalCancel.addEventListener('click', closeModal);
		if (modalX)      modalX.addEventListener('click', closeModal);
		if (modal)       modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
		document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });

		if (modalOk) {
			modalOk.addEventListener('click', function() { closeModal(); doPublish(); });
		}

		/* ── Save Draft shortcut ───────────────────────────────────────────── */
		if (saveDraftBtn) {
			saveDraftBtn.addEventListener('click', function() {
				if (statusSel) statusSel.value = 'draft';
				syncStatus();
				triggerPublish(true); // pass true to skip modal
			});
		}

		/* ── Publish button ────────────────────────────────────────────────── */
		if (publishBtn) publishBtn.addEventListener('click', function() { triggerPublish(false); });

		function triggerPublish(skipModal) {
			hideNotice();
			var title = titleInput ? titleInput.value.trim() : '';
			if (!title) {
				showNotice('Please enter a post title before publishing.'); return;
			}

			if (skipModal === true) {
				doPublish();
				return;
			}

			/* Build modal summary */
			var status = statusSel ? statusSel.value : 'publish';
			var postType = postTypeSel ? postTypeSel.options[postTypeSel.selectedIndex].text : 'Post';
			var statusLabels = { publish: 'Publish now', draft: 'Save as draft', pending: 'Submit for review', private: 'Publish privately' };
			var statusLabel = statusLabels[status] || status;

			var html = '<p><strong>Title:</strong> '   + esc(title)       + '</p>' +
			           '<p><strong>Type:</strong> '    + esc(postType)    + '</p>' +
			           '<p><strong>Status:</strong> '  + esc(statusLabel) + '</p>';

			var templateSel = qs('#dtpost-post-template');
			if (templateSel && templateSel.value) {
				html += '<p><strong>Template:</strong> ' + esc(templateSel.options[templateSel.selectedIndex].text) + '</p>';
			}

			var cats = qsa('input[name="dtpost_category[]"]:checked, input[name="dtpost_new_category[]"]:checked').map(function(c) {
				var lbl = c.closest('label');
				return lbl ? (lbl.querySelector('.dtpost-cat-name') ? lbl.querySelector('.dtpost-cat-name').textContent.trim() : lbl.textContent.trim()) : '';
			}).filter(Boolean).join(', ') || '-';
			html += '<p><strong>Categories:</strong> ' + esc(cats) + '</p>';

			if (modalBody)  modalBody.innerHTML  = html;
			if (modalTitle) modalTitle.textContent = status === 'draft' ? 'Save as draft?' : 'Ready to publish?';
			if (modalOk)    modalOk.textContent    = status === 'draft' ? 'Save Draft'     : 'Confirm & Publish';

			if (modal) modal.style.display = 'flex';
		}

		/* ── AJAX publish ──────────────────────────────────────────────────── */
		function doPublish() {
			if (publishBtn) {
				publishBtn.disabled = true;
				var existingSvg = publishBtn.querySelector('svg');
				if (existingSvg) {
					existingSvg.outerHTML = '<svg class="dtpost-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-dasharray="32" stroke-dashoffset="14" opacity="0.3"></circle><path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor"></path></svg>';
				}
			}
			if (saveDraftBtn) { saveDraftBtn.disabled = true; }
			if (pubLabel)     pubLabel.textContent = DTPOST.strings.publishing || 'Publishing…';

			/* The content from whichever editor tab is showing. While the Text
			   tab is open the visual editor still holds the older content. */
			var content = '';
			var visual  = typeof tinyMCE !== 'undefined' ? tinyMCE.get('dtpost_content_editor') : null;
			if (visual && !visual.isHidden()) {
				content = visual.getContent();
			} else if (visual && window.switchEditors) {
				content = window.switchEditors.wpautop(qs('#dtpost_content_editor').value);
			} else {
				var ta = qs('#dtpost_content_editor');
				content = ta ? ta.value : '';
			}

			var fd = new FormData();
			fd.append('action',       'dtpost_publish_post');
			fd.append('nonce',        DTPOST.nonce);
			fd.append('post_title',   titleInput ? titleInput.value.trim() : '');
			fd.append('post_content', content);
			fd.append('post_excerpt', qs('#dtpost-excerpt') ? qs('#dtpost-excerpt').value.trim() : '');
			fd.append('post_status',  statusSel ? statusSel.value : 'publish');
			fd.append('post_slug',    slugInput  ? slugInput.value.trim()  : '');
			fd.append('post_author',  authorSel  ? authorSel.value         : '');
			fd.append('post_type',    postTypeSel ? postTypeSel.value : 'post');

			var templateSel = qs('#dtpost-post-template');
			if (templateSel && templateSel.value) fd.append('post_template', templateSel.value);

			qsa('input[name="dtpost_category[]"]:checked').forEach(function(c) { fd.append('post_category[]', c.value); });
			qsa('input[name="dtpost_new_category[]"]:checked').forEach(function(c) { fd.append('post_new_categories[]', c.value); });

			var tagsHidden = qs('#dtpost-tags-hidden');
			if (tagsHidden && tagsHidden.value) fd.append('post_tags', tagsHidden.value);

			fetch(DTPOST.ajax_url, { method: 'POST', body: fd })
				.then(function(r) { return r.json(); })
				.then(function(resp) {
					if (resp && resp.success && resp.data && resp.data.redirect) {
						window.location.href = resp.data.redirect;
					} else {
						showNotice((resp && resp.data && resp.data.message) || DTPOST.strings.error);
						resetBtns();
					}
				})
				.catch(function(err) {
					showNotice(DTPOST.strings.error + (err.message ? '-' + err.message : ''));
					resetBtns();
				});
		}

		var originalPubHtml = publishBtn ? publishBtn.innerHTML : '';

		function resetBtns() {
			if (publishBtn) {
				publishBtn.disabled = false;
				publishBtn.innerHTML = originalPubHtml;
			}
			if (saveDraftBtn) saveDraftBtn.disabled = false;
			syncStatus();
		}
	}

	/* =========================================================================
	   TAG INPUT
	   ========================================================================= */
	function initTags() {
		var wrap    = qs('#dtpost-tag-wrap');
		var pillBox = qs('#dtpost-tag-pills');
		var input   = qs('#dtpost-tag-input');
		var suggest = qs('#dtpost-tag-suggest');
		var hidden  = qs('#dtpost-tags-hidden');
		if (!input) return;

		var tags = [], results = [], activeIdx = -1, debTimer;

		if (wrap) wrap.addEventListener('click', function(e) { if (e.target === wrap || e.target === pillBox) input.focus(); });

		function renderPills() {
			if (!pillBox) return;
			pillBox.innerHTML = '';
			tags.forEach(function(tag, i) {
				var pill = document.createElement('span');
				pill.className = 'dtpost-tag-pill';
				pill.innerHTML = esc(tag) + '<button type="button" class="dtpost-pill-x" data-i="' + i + '">&#215;</button>';
				pillBox.appendChild(pill);
			});
			if (hidden) hidden.value = tags.join(',');
		}

		// Tags the document gave arrive in the hidden field. Show them as pills.
		if (hidden && hidden.value) {
			hidden.value.split(',').forEach(function(t) {
				t = t.trim();
				if (t && tags.indexOf(t) === -1) tags.push(t);
			});
		}
		renderPills();

		if (pillBox) pillBox.addEventListener('click', function(e) {
			if (e.target.dataset.i !== undefined) { tags.splice(Number(e.target.dataset.i), 1); renderPills(); }
		});

		function addTag(name) {
			name = name.trim();
			if (!name || tags.indexOf(name) !== -1) return;
			tags.push(name); renderPills(); input.value = '';
			if (suggest) suggest.style.display = 'none';
			activeIdx = -1;
		}

		input.addEventListener('keydown', function(e) {
			if (e.key === 'Enter' || e.key === ',') {
				e.preventDefault();
				addTag(activeIdx >= 0 && results[activeIdx] ? results[activeIdx].name : this.value);
			} else if (e.key === 'ArrowDown') {
				activeIdx = Math.min(activeIdx + 1, results.length - 1); hilite();
			} else if (e.key === 'ArrowUp') {
				activeIdx = Math.max(activeIdx - 1, -1); hilite();
			} else if (e.key === 'Backspace' && !this.value && tags.length) {
				tags.pop(); renderPills();
			}
		});

		function hilite() {
			if (!suggest) return;
			qsa('li', suggest).forEach(function(li, i) { li.style.background = i === activeIdx ? '#f0f6fc' : ''; });
		}

		input.addEventListener('input', function() {
			clearTimeout(debTimer);
			var q = this.value.trim();
			if (q.length < 1) { if (suggest) suggest.style.display = 'none'; return; }
			debTimer = setTimeout(function() {
				fetch(DTPOST.ajax_url + '?action=dtpost_tag_search&nonce=' + DTPOST.nonce + '&q=' + encodeURIComponent(q))
					.then(function(r) { return r.json(); })
					.then(function(resp) {
						if (!resp || !resp.success || !suggest) return;
						results = resp.data || [];
						suggest.innerHTML = '';
						if (!results.length) { suggest.style.display = 'none'; return; }
						results.forEach(function(t) {
							var li = document.createElement('li');
							li.textContent = t.name;
							li.addEventListener('mousedown', function(ev) { ev.preventDefault(); addTag(t.name); });
							suggest.appendChild(li);
						});
						suggest.style.display = 'block';
					});
			}, 200);
		});
		document.addEventListener('click', function(e) {
			if (suggest && e.target !== input && !suggest.contains(e.target)) suggest.style.display = 'none';
		});
	}

	/* =========================================================================
	   SETTINGS PAGE. Clear Temp Files
	   ========================================================================= */
	var clearTempBtn = qs('#dtpost-clear-temp');
	if (clearTempBtn) {
		clearTempBtn.addEventListener('click', function() {
			if (!confirm('Clear all temporary files?')) return;
			clearTempBtn.disabled = true;
			var fd = new FormData();
			fd.append('action', 'dtpost_clear_temp');
			fd.append('nonce', DTPOST.nonce);
			fetch(DTPOST.ajax_url, { method: 'POST', body: fd })
				.then(function(r) { return r.json(); })
				.then(function(r) {
					clearTempBtn.disabled = false;
					alert(r.success ? 'Temp files cleared.' : 'Error clearing files.');
				})
				.catch(function() { clearTempBtn.disabled = false; });
		});
	}

	/* =========================================================================
	   1.5.4 SCREENS. View details, release news, feature request
	   ========================================================================= */
	var strings = DTPOST.strings || {};
	var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

	/** Posts one form's fields to admin-ajax and resolves with the JSON reply. */
	function postForm(action, fields) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', DTPOST.nonce);
		Object.keys(fields).forEach(function(k) { fd.append(k, fields[k]); });
		return fetch(DTPOST.ajax_url, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function(r) { return r.json(); });
	}

	function say(el, text, isError) {
		if (!el) return;
		el.textContent = text || '';
		el.classList.toggle('is-error', !!isError);
	}

	// View details / Hide details buttons (Knowledgebase). Release cards use
	// <details>, which needs no script.
	qsa('[data-dtpost-toggle]').forEach(function(btn) {
		btn.addEventListener('click', function() {
			var target = document.getElementById(btn.getAttribute('aria-controls'));
			var open = btn.getAttribute('aria-expanded') !== 'true';
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (target) target.hidden = !open;
		});
	});

	// Release news: one sign-up for every release.
	var news = qs('.dtpost-news__form');
	if (news) {
		news.addEventListener('submit', function(e) {
			e.preventDefault();
			var input = qs('input[name="email"]', news);
			var btn = qs('button[type="submit"]', news);
			var msg = qs('.dtpost-form-msg', news);
			var email = (input.value || '').trim();

			if (!EMAIL_RE.test(email)) {
				say(msg, strings.notify_bad_email, true);
				input.focus();
				return;
			}

			btn.disabled = true;
			say(msg, strings.notify_sending, false);

			postForm('dtpost_notify_signup', { email: email, website: qs('input[name="website"]', news).value })
				.then(function(r) {
					var text = (r && r.data && r.data.message) || strings.error;
					if (r && r.success) {
						var done = document.createElement('p');
						done.className = 'dtpost-news__done';
						done.setAttribute('role', 'status');
						done.innerHTML = '<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ';
						done.appendChild(document.createTextNode(text));
						news.replaceWith(done);
						return;
					}
					btn.disabled = false;
					say(msg, text, true);
				})
				.catch(function() {
					btn.disabled = false;
					say(msg, strings.error, true);
				});
		});
	}

	// Feature request dialog.
	var dialog = qs('#dtpost-feature-request');
	if (dialog && typeof dialog.showModal === 'function') {
		var frForm = qs('.dtpost-fr', dialog);
		var frDone = qs('.dtpost-modal__done', dialog);
		var frMsg = qs('.dtpost-form-msg', dialog);
		var frSubmit = qs('button[type="submit"]', frForm);

		qsa('[data-dtpost-open="dtpost-feature-request"]').forEach(function(opener) {
			opener.addEventListener('click', function() {
				frForm.hidden = false;
				frDone.hidden = true;
				say(frMsg, '', false);
				dialog.showModal();
				var text = qs('textarea', frForm);
				if (text) text.focus();
			});
		});

		qsa('[data-dtpost-close]', dialog).forEach(function(btn) {
			btn.addEventListener('click', function() { dialog.close(); });
		});

		// A click on the backdrop (the dialog element itself) closes it.
		dialog.addEventListener('click', function(e) {
			if (e.target === dialog) dialog.close();
		});

		frForm.addEventListener('submit', function(e) {
			e.preventDefault();
			var email = qs('input[name="email"]', frForm).value.trim();
			var request = qs('textarea[name="request"]', frForm).value.trim();

			if (!EMAIL_RE.test(email)) {
				say(frMsg, strings.notify_bad_email, true);
				qs('input[name="email"]', frForm).focus();
				return;
			}
			if (request.length < 10) {
				say(frMsg, strings.request_too_short, true);
				qs('textarea[name="request"]', frForm).focus();
				return;
			}

			frSubmit.disabled = true;
			say(frMsg, strings.notify_sending, false);

			postForm('dtpost_feature_request', {
				name: qs('input[name="name"]', frForm).value.trim(),
				email: email,
				request: request,
				website: qs('input[name="website"]', frForm).value
			})
				.then(function(r) {
					frSubmit.disabled = false;
					if (r && r.success) {
						qs('textarea[name="request"]', frForm).value = '';
						frForm.hidden = true;
						frDone.hidden = false;
						var close = qs('[data-dtpost-close]', frDone);
						if (close) close.focus();
						return;
					}
					say(frMsg, (r && r.data && r.data.message) || strings.error, true);
				})
				.catch(function() {
					frSubmit.disabled = false;
					say(frMsg, strings.error, true);
				});
		});
	}

}());

/* ── Contextual notice dismissal ──────────────────────────────────────────
   WordPress draws the × on an .is-dismissible notice and hides it, but does
   not persist anything. This records the dismissal so the notice does not
   come back on the next page load.                                        */
(function () {
	function remember(notice) {
		if (typeof DTPOST === 'undefined') { return; }

		var body = new FormData();
		body.append('action', 'dtpost_dismiss_notice');
		body.append('nonce', DTPOST.nonce);
		body.append('key', notice.getAttribute('data-dtpost-notice'));

		fetch(DTPOST.ajax_url, { method: 'POST', body: body, credentials: 'same-origin' })
			.catch(function () { /* It is hidden for this page either way. */ });
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.notice-dismiss');
		if (btn) {
			var notice = btn.closest('[data-dtpost-notice]');
			if (notice) { remember(notice); }
			return;
		}

		/* The review card on the success screen. It is part of the page, so
		   WordPress draws no × on it. "No thanks" and the review link itself
		   both end the ask, and the link still opens normally. */
		var action = e.target.closest('[data-dtpost-dismiss]');
		if (action) {
			var card = action.closest('[data-dtpost-notice]');
			if (card) {
				remember(card);
				card.remove();
			}
		}
	});
})();

/* ── Undo an import ───────────────────────────────────────────────────────
   Trashes the post that was just created, so a first import feels
   reversible. Trash, not delete. It is still recoverable afterwards.   */
(function () {
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-dtpost-trash]');
		if (!btn || typeof DTPOST === 'undefined') { return; }

		if (!window.confirm(DTPOST.strings.confirm_trash)) { return; }

		btn.disabled = true;

		var body = new FormData();
		body.append('action', 'dtpost_trash_post');
		body.append('nonce', DTPOST.nonce);
		body.append('post_id', btn.getAttribute('data-dtpost-trash'));

		fetch(DTPOST.ajax_url, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res && res.success && res.data && res.data.redirect) {
					window.location.href = res.data.redirect;
					return;
				}
				btn.disabled = false;
				window.alert((res && res.data && res.data.message) || DTPOST.strings.error);
			})
			.catch(function () {
				btn.disabled = false;
				window.alert(DTPOST.strings.error);
			});
	});
})();

/* ── Post template picker ─────────────────────────────────────────────────────
   Lists the theme's templates for the chosen post type, and hides itself for a
   type that has none. The preview screen uses it. */
(function () {
	var select = document.querySelector('[data-dtpost-templates]');
	if (!select) return;

	var types = document.querySelector(select.getAttribute('data-type-field'));
	var row   = select.closest('[data-dtpost-template-row]');
	var map   = {};
	try { map = JSON.parse(select.getAttribute('data-dtpost-templates')) || {}; } catch (e) { map = {}; }

	function sync() {
		var list   = map[types ? types.value : 'post'] || [];
		var chosen = select.value;

		while (select.options.length > 1) select.remove(1);
		list.forEach(function (pair) { select.add(new Option(pair[1], pair[0])); });

		// A template two post types share stays chosen; any other goes back to Default.
		select.value = list.some(function (pair) { return pair[0] === chosen; }) ? chosen : '';
		if (row) row.style.display = list.length ? '' : 'none';
	}

	if (types) types.addEventListener('change', sync);
	sync();
}());
