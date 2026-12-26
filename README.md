=== DocxToWP – Import Word, Google Docs & Markdown to WordPress Posts & Pages ===
Contributors:      nagarajdev
Tags:              docx, word, google docs, markdown, importer
Requires at least: 6.0
Tested up to:      7.2
Requires PHP:      8.0
Stable tag:        1.5.13
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html
Donate link:       https://docxtowp.com/sponsor

Import Word (.docx), Google Docs and Markdown into WordPress posts and pages. Keeps headings, tables, images and alt text. No copy-paste.

== Description ==

Copy a Word document into WordPress and it falls apart. Images go missing. Lists flatten. Tables lose their headers. You spend longer fixing the post than writing it.

**DocxToWP** reads the .docx file itself, not the clipboard. Every heading, list, table and image comes through as real blocks, and every image lands in your Media Library with its alt text.

Markdown works the same way. Notes from Obsidian, Notion or Joplin, a README, or an answer from ChatGPT or Claude all import without reformatting.

= Features =

* Import Word (.docx) to WordPress as posts, pages or custom post types
* Import from a Google Docs link, with no downloading and re-uploading
* Import Markdown (.md) files from Obsidian, Notion, Joplin or ChatGPT
* Headings, lists, tables, links and footnotes become real block editor blocks
* Images go into your Media Library, with their alt text, including ones linked from other sites
* Picture and table captions are kept
* Pick the post type, template, status, author, featured image, categories and tags before you publish
* A Block preview shows the post as blocks before anything is saved
* Works on Elementor sites: the post opens as one Text Editor widget (Pro imports straight into an Elementor layout)
* Free, with no account and no monthly limit

= How it works =

1. Go to DocxToWP in your dashboard and drop in a .docx or .md file, or paste a Google Docs link.
2. Check the preview. Change the title, category, tags or featured image.
3. Publish it, or save it as a draft, pending review or private. You can schedule it from the editor afterwards.

= Google Docs to WordPress =

Paste the link to a Google Doc shared as "Anyone with the link" and DocxToWP brings it in with the same formatting, with the images in your Media Library. DocxToWP Pro also lets you pick private Google Docs straight from your Drive, several at once, with no sharing needed.

**Everything in the free version:**

* **Real blocks, not one big lump:** Your document arrives as proper paragraph, heading, list, image, table and quote blocks you can move and edit individually, not a single Classic block you have to fight. Running the classic editor instead? It detects that and gives you plain HTML.
* **Undo an import:** Changed your mind? One link on the confirmation screen moves the post to the trash.
* **Simple upload:** Drag and drop your .docx or .md file.
* **Import from your Media Library:** Already have Word documents on your site? Pick a .docx from the Media Library and import it. The original is copied for the import and never changed or removed.
* **Import from a Google Docs link:** Paste the link to a shared Google Doc and it imports with its headings, lists, tables and images, no downloading and re-uploading.
* **Markdown too:** `.md` and `.markdown` files import with headings, emphasis, links, nested lists, blockquotes, tables and fenced code blocks intact. Code becomes a real Code block, not a paragraph in a monospace font.
* **Formatting preserved:** Headings, paragraphs, bold, italic, underline, strikethrough, superscript, subscript, blockquotes and paragraph alignment all survive the trip.
* **Footnotes and endnotes:** Numbered and linked both ways, into WordPress's own Footnotes block in the block editor, or a numbered list at the end of the post in the classic editor. On your site, hovering over or tapping a footnote number shows the note in a small pop-up.
* **Real lists:** Bulleted and numbered lists come through as proper lists, nested sub-bullets included.
* **Tables with headers:** Header rows become real table headers, so your tables stay readable and accessible.
* **Picture and table captions:** A caption added with Word's Insert Caption becomes the Image or Table block's own caption, not a loose paragraph under the picture.
* **Section groups (optional):** Each heading and everything under it can go into its own section, nested by heading level, in the block editor and the classic editor, for a proper page outline you can move or style a section at a time.
* **Embeds from 17 sites, 9 of them social networks:** A link on a line of its own becomes the video, track, design or post itself. Video: YouTube, Vimeo, Dailymotion, TED. Audio: Spotify, SoundCloud, Mixcloud. Design: Canva. Social posts: X, Instagram, Facebook, LinkedIn, Threads, TikTok, Bluesky, Reddit, Pinterest. A link inside a sentence stays a link.
* **FAQ schema:** A heading such as FAQs or Frequently asked questions, with questions and answers under it, becomes FAQPage structured data that search engines and AI assistants can read. The questions stay on the page as you wrote them.
* **Embedded image extraction:** Images inside your Word document are pulled out and added to the Media Library, with the alt text you set in Word.
* **Linked images saved to your site:** A picture that loads from another site by its web address is downloaded to your Media Library during the import, so your post keeps it if the other site removes it. An image address on a line of its own becomes the picture. You can turn this off in Settings.
* **All public post types:** Publish to Posts, Pages, or any Custom Post Type registered on your site.
* **Full status options:** Publish immediately, save as Draft, submit for Pending Review, or mark Private.
* **Preview before you publish:** Read and edit the converted document first. A Block preview tab shows the post as blocks, with your theme's editor styles and your latest edits, before anything is saved.
* **Post templates:** Pick one of your theme's templates for the post, such as a full-width layout, from the same list the WordPress editor offers for that post type.
* **Featured images:** Upload a featured image alongside your document, or choose one already in your Media Library.
* **Categories and tags:** Assign both while you import.
* **Post meta:** Edit the slug, excerpt and author.
* **Details from the document:** Markdown front matter fills in the slug, excerpt, tags and categories, and a Word file's Keywords become tags. You see them on the preview screen first.
* **Import SEO check:** A score out of 10 after every import, on the preview screen and again once the post is saved: title and meta description length, a short slug, the focus keyphrase, word count, headings, image alt text, internal links and whether search engines can index the post. Every check shows what to fix, and it updates as you edit.
* **Role-based access:** Choose which user roles can use the plugin.

= Why upgrade to Pro? =

The free plugin imports one document at a time, with no limit. Pro is for the day you have a folder of them, a site built with Elementor, or an AI assistant writing your drafts.

* **Connect your AI assistant (MCP).** Ask Claude Code, Claude Desktop or Cursor to write a post, and it arrives on your site as a properly formatted draft: headings, tables, images, categories, tags, SEO plugin fields and Elementor layouts, with an edit and a preview link. Drafts only: the AI cannot publish or delete anything, and you approve every post. Uses the AI subscription you already have, no credits to buy. [See how it works](https://docxtowp.com/wordpress-mcp?utm_source=wporg&utm_medium=readme&utm_campaign=pro-section)
* **Import straight into Elementor.** Elementor opens an ordinary post as one Text Editor widget. Pro imports your Word document as a fully editable Elementor post instead: a new container at each Heading 2, with separate Heading, Text Editor, Image and Video widgets that follow your global fonts and colours. Each table is its own element, shaded paragraphs stay as boxes, and a line with [image] leaves space for a picture. Works with free Elementor. [See how it works](https://docxtowp.com/blog/how-to-import-word-document-into-elementor?utm_source=wporg&utm_medium=readme&utm_campaign=pro-section)
* **Let AI improve your drafts.** Claude or Cursor fixes the failed Import SEO checks on a draft you imported: SEO title, meta description, headings, alt text and links to your own posts. Off until you turn it on, drafts only, and every change is saved as a revision you can undo.
* **Bulk import, up to 100 files in one run.** Drop in .docx and .md files together. Review every title, featured image and SEO field before anything is created. A bad file fails on its own row and the rest keep going.
* **Drip publishing.** Spread a batch across days or weeks instead of publishing it all at once.
* **Keep each document's original date** when moving an archive, so old posts take their place by year instead of all landing on today.
* **SEO plugin fields** for Yoast SEO, Rank Math, AIOSEO, SEOPress, SiteSEO and SureRank, filled from templates, with per-document overrides.
* **One-click undo of a whole batch**, plus full import history.
* **Add sections to existing posts** in bulk, by post type, category and status, with a revision saved first and an undo for the whole run.
* **Choose from Google Drive.** Pick private Google Docs straight from your Drive, several at once, with no sharing needed. Importing one again updates the same post.
* **Keep newsletter and brochure layouts** as responsive columns instead of one long column.
* **WebP image optimization**, only when it actually makes the file smaller.

Watch the bulk import, start to finish:

https://youtu.be/egCNjhdjiqY

Pro starts at $39/year for one site. Pro is a separate plugin, not a licence key for this one: install Pro, then deactivate this plugin, because both use the same admin menu. Your imported posts are not affected.

The Upgrade screen inside the plugin compares Free and Pro side by side. [See Pro plans](https://docxtowp.com/pricing?utm_source=wporg&utm_medium=readme&utm_campaign=pro-section)

= More from the developer =

[BackupScope](https://wordpress.org/plugins/backupscope/) is a free WordPress backup plugin that shows what is inside a backup before you need it, and [BackupScope Storage Insights](https://wordpress.org/plugins/backupscope-storage-insights/) shows what uses your disk space, read-only. Both are listed on the plugin's More Tools screen.

Documentation, screenshots and example workflows are also on GitHub: [github.com/docxtowp/docxtowp-wordpress-free-plugin](https://github.com/docxtowp/docxtowp-wordpress-free-plugin)

== Installation ==

1. Install through the WordPress plugins screen, or upload the plugin files to `/wp-content/plugins/docxtowp`.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Go to **DocxToWP** in the admin menu and upload your first .docx or .md file.

== Frequently Asked Questions ==

= Is DocxToWP free? =
Yes. The free plugin imports Word, Markdown and shared Google Docs one at a time, with no monthly limit and no account. Pro adds private Google Docs from your Drive, bulk import of up to 100 files, SEO plugin fields, and one-click undo of a whole batch.

= How is DocxToWP different from Mammoth or Wordable? =
DocxToWP works inside WordPress and takes Word, Google Docs and Markdown files. The Mammoth .docx converter plugin converts Word files only, one at a time inside the post editor. Wordable starts from Google Docs and cannot take Word files. See the full comparison at https://docxtowp.com/alternatives

= What post types does this plugin support? =
All registered public post types on your site. Posts, Pages, and any Custom Post Type. You can only create the types your user role already allows.

= Does it work with Elementor? =
Yes, as a normal post. Elementor draws pages from its own layout data, so a post imported with this plugin opens in Elementor as one Text Editor widget, with all of your content in it. To get a separate container for each section, with separate heading, text and image widgets, DocxToWP Pro can import straight into Elementor, including free Elementor.

= Does it preserve formatting from Word? =
Yes. Headings, paragraphs, bold, italic, underline, strikethrough, superscript, subscript, bulleted and numbered lists (including nested levels), tables with header rows, blockquotes, paragraph alignment, and hyperlinks all carry over.

= Can it keep my newsletter's columns and background panels? =
The free plugin reads every word in a document built from text boxes, which newsletters, brochures and flyers are, and gives you that text as ordinary formatted content in one column. It does not reproduce the page: the columns, the coloured panels behind them and the photographs they sit on are not rebuilt.

Keeping those is what layout-preserving import in [DocxToWP Pro](https://docxtowp.com) does. It reads where each text box sits on the page, infers the rows, columns and background panels from the geometry, and rebuilds the design as a responsive layout that stacks on a phone. It aims at a faithful web layout, not a pixel-for-pixel copy of a printed page.

= Can I import Markdown files? =
Yes. Upload a `.md` or `.markdown` file the same way you would a .docx. Headings, paragraphs, bold, italic, strikethrough, links, nested lists, blockquotes, tables, horizontal rules and fenced code blocks are all supported, code blocks become real Code blocks in the editor. The first `# Heading` becomes the post title; if there is none, the filename is used.

Front matter (the `---` block some tools put at the top) is removed rather than shown in the post. Its `title:` is used as the post title, and `slug`, `excerpt`, `tags` and `categories` fill in the preview screen, where you can change them. A category your site does not have yet is marked "new" and created when you publish, unless you untick it. Other keys, such as dates, are not read. Images with a full web address are downloaded to your Media Library, unless you turn that off in Settings. Images with a relative path like `images/photo.jpg` cannot be resolved from a single uploaded file, so they are left out and the preview screen tells you which ones, upload them to the Media Library and add them in the editor.

= Can I import from Google Docs? =
Yes. Open the Google Docs link tab on the upload screen and paste the link to the document. It has to be shared as "Anyone with the link" (view access is enough), because the plugin downloads it the way a browser with the link would. In DocxToWP Pro you can also choose private documents straight from Google Drive, several at once, with no sharing needed.

= Can I import many Word documents at once? =
The free plugin imports one file at a time, with no limit on how many. DocxToWP Pro imports up to 100 .docx and .md files in one run, with a review step before anything is created and one-click undo of the whole batch.

= How much is Pro, and how do I install it? =
Pro starts at $39/year for one site, with plans for more sites at [docxtowp.com/pricing](https://docxtowp.com/pricing?utm_source=wporg&utm_medium=readme&utm_campaign=faq-pricing). It is a separate plugin: buy it, install the Pro .zip, deactivate this plugin, then enter your licence key under DocxToWP Pro → Licence. Your imported posts are ordinary WordPress posts and are not affected.

= Where does Markdown from ChatGPT, Notion or Obsidian fit? =
Save or export it as a `.md` file and upload that. All three produce standard Markdown, which is what the importer reads. Notion's export puts images in a folder next to the file, see the previous answer for how those are handled.

= I imported the wrong document. Can I undo it? =
Yes. The confirmation screen has a "Move it to the trash" link, and the post stays recoverable from the Trash afterwards.

= Why will my file not upload? =
Go to Tools → Site Health → Status. DocxToWP adds a check there that reports the three usual causes: a missing PHP extension, an upload directory that is not writable, or a file size limit set higher than the server will actually accept.

= What happens to images inside my Word document? =
They are extracted, uploaded to the Media Library, and placed inline in the post. If you set alt text on an image in Word, that alt text comes with it.

= What status options are available? =
Publish, Draft, Pending Review, and Private. If your role cannot publish, the post is saved for review instead of being discarded.

= Does it work on WordPress Multisite? =
Yes. Network Activate it or activate it site by site. Each site imports into its own posts and Media Library, with its own settings and its own list of roles that may use it.

= Does it keep picture and table captions? =
Yes, when the caption was added with Word's References → Insert Caption, or uses the Caption style. It becomes the Image or Table block's caption, above or below as Word has it, with its figure number. Plain text under a picture that is not a caption stays a normal paragraph.

= Can readers see a footnote without scrolling to the end? =
Yes, from 1.5.8. On your site, hovering over a footnote number, or tapping it on a phone, shows the note in a small pop-up next to it, and a second tap jumps to the note. It works on posts imported before too and changes nothing in them. Turn it off with the Footnote pop-ups setting.

= Is there an upload limit? =
There is no limit on how many documents you can convert. A per-file size limit (10MB by default) can be changed under Settings, up to whatever your server's PHP configuration allows.

= Do I need the block editor? =
No. By default the plugin looks at which editor your post type actually uses and matches it, block markup for the block editor, plain HTML for the classic editor. You can override that under Settings → Content Format if you would rather always get one or the other.

= Will my imported post be one big Classic block? =
Not any more. Each paragraph, heading, list, image, table and quote becomes its own block, so you can drag, duplicate and edit them the same as anything you wrote in the editor. Anything with no block equivalent is kept intact in an HTML block rather than being dropped.

= Does the plugin send my documents anywhere? =
No. Everything is parsed on your own server, and your documents, their contents and the posts they become never leave your site. The plugin makes outbound requests only when you ask for them: importing from a Google Docs link downloads that document from docs.google.com, importing a document that links to images on other sites downloads those images, and the Get release news and Feature request forms send what you typed to docxtowp.com when you click their button. See External services below.

= What happens when I click one of the links to docxtowp.com? =
It opens our site in a new tab, and as with any link you click anywhere on the web, your browser tells that site which page you came from. WordPress sends only the address of your site, never the full admin URL. We use it to see which sites find the upgrade pages useful.

If you would rather not send it, right-click the link and copy it instead of clicking, or use your browser's setting for referrers. Nothing in the plugin depends on it. The plugin itself contacts docxtowp.com only when you send the Get release news or Feature request form, described under External services below.

== External services ==

This plugin connects to two external services, and to the sites of images linked in your documents, each only when you use the feature that needs it.

**Google Docs (docs.google.com)**, to import a document from a Google Docs link. When you paste a link on the Google Docs link tab and click Convert & Preview, your site requests that one document from Google as a Word (.docx) file: `https://docs.google.com/document/d/{document id}/export?format=docx`. The request contains only the document's id, taken from the link you pasted, plus what any web request carries, such as your server's IP address. No account details, no site data and none of your other content are sent. Nothing is sent to Google if you do not use this feature.

The service is provided by Google: [Terms of Service](https://policies.google.com/terms), [Privacy Policy](https://policies.google.com/privacy).

**The sites of images linked in your document**, to save those images to your Media Library. When you import a document that contains the web address of an image on another site, as a picture or on a line of its own, your site requests that image from that address, once. The request contains the address as written in your document, plus what any web request carries, such as your server's IP address, and names this plugin and its version. No account details, no site data and none of your other content are sent. Which sites these are depends only on your document, and their own terms and privacy policies apply. Nothing is requested if your document links to no images, or if you turn off "Save linked images" under Settings.

**DocxToWP (docxtowp.com)**, for two optional forms. Nothing is sent to docxtowp.com unless you fill in one of them and click its button. Neither sends your site's address, your documents or your content.

* **Get release news**, on the What's New screen. Your site sends `https://docxtowp.com/api/notify/signup` the email address you entered (your account email is filled in, and you can change it) and this plugin's version number. docxtowp.com emails the developer of DocxToWP about the sign-up and sends you one acknowledgement. After that you get one email when a new version is out; reply to any of them to stop. The plugin remembers on your site the address you signed up with, so the form shows it is done.
* **Feature request**, the button in the header of every DocxToWP screen. Your site sends `https://docxtowp.com/api/notify/feature-request` the name, email address and request you typed, and this plugin's version number. docxtowp.com emails the request to the developer, who can reply to you, and sends you a copy.

The service is provided by the developer of this plugin: [Terms](https://docxtowp.com/terms), [Privacy Policy](https://docxtowp.com/privacy).

== Screenshots ==

1. Upload screen, drag and drop your .docx or .md file and an optional featured image
2. Preview and publish: the parsed document with post type, status, author, featured image, categories and tags
3. Confirmation after the post is created
4. Settings: file size limit, post defaults and which roles may use the plugin
5. DocxToWP Pro bulk import, step 1: drop up to 100 .docx files at once, with images named after their documents to become featured images
6. DocxToWP Pro bulk import, step 2: review every title and matched featured image, untick any document to leave it out, and set post type, status, author and tags for the whole batch
7. DocxToWP Pro SEO details for one document: SEO title, focus keyphrase and meta description for Yoast SEO and Rank Math, with the batch template shown in grey
8. DocxToWP Pro bulk import, step 3: live progress, edit and view links for each new post, and one-click undo of the whole batch
9. DocxToWP Pro import history: every past bulk import with its result, and Undo for any of them

== Changelog ==

= 1.5.13 =
* Added: **the Import SEO check reads four more SEO plugins:** AIOSEO, SEOPress, SiteSEO and SureRank, as well as Yoast SEO and Rank Math. For a saved post it uses their SEO title, meta description, focus keyphrase and noindex setting.
* Added: the check's hints name the SEO plugin your site uses, so you know where to set what is missing.
* Fixed: a post set to noindex in Rank Math still passed "Search engines allowed".
* Fixed: values left behind by an SEO plugin you have switched off are no longer counted when another one is active.
* What's New: DocxToWP Pro 1.6.14 fills in the fields of all six plugins from the document.

= 1.5.12 =
* Added: **linked images are saved to your Media Library.** A picture that loads from another site by its web address, in Markdown or in Word, is downloaded once during the import and the post uses your own copy. JPEG, PNG, GIF and WebP.
* Added: an image address on a line of its own becomes the picture. An address inside a sentence, or a link with other words, stays a link.
* Added: a "Save linked images" setting, on by default. Turn it off to leave linked images where they are.
* Fixed: a picture inserted in Word with "Link to File" from a web address was left out of the post.
* Note: an image that cannot be downloaded keeps its web address and the preview tells you which one. It never stops the import. Up to 30 images are downloaded per document.
* What's New: DocxToWP Pro 1.6.13 does the same for every document in a bulk import, with WebP conversion.

= 1.5.11 =
* Added: **post templates.** A Template menu on the preview screen lists the templates your theme offers for the chosen post type, such as a full-width layout. It works with classic themes, block themes and templates added by plugins. Leave it on Default and nothing changes. The menu is hidden when your theme has no templates for that post type.
* Added: **Block preview.** A new tab next to the editor shows the post as the blocks it will be saved as, with your theme's editor styles and the edits you have just made. Nothing is saved, and nothing in the preview can be changed. It is not shown for post types saved as classic HTML.
* Fixed: edits made in the editor's Text tab could be lost if you published without going back to the Visual tab first.
* What's New: DocxToWP Pro 1.6.11 is out, with one template for a whole bulk import.

= 1.5.10 =
* Added: **FAQ schema.** When a document has a heading such as FAQ, FAQs, Frequently asked questions, Questions and answers or Q&A, the imported post gets FAQPage structured data in its page head. The questions stay on the page as you wrote them.
* Added: a question can be a smaller heading under the FAQ heading, a paragraph that is all bold and ends with a question mark, a line starting "Q:", or a Details block. Everything after it, up to the next question, is the answer, and a leading "A:" is dropped.
* Added: the data is read from the post as it is when the page loads, so it follows your later edits. Only imported posts with an FAQ section get it; posts written by hand are left alone.
* Added: nothing is added to a post that already has a Yoast SEO, Rank Math or AIOSEO FAQ block, or to a password-protected post. A site running the free plugin and DocxToWP Pro prints it once.
* Added: a FAQ schema switch in Settings, on by default, and the `dtpost_faq_schema` filter.
* Note: Google stopped showing FAQ rich results for every site in May 2026, so this does not add question drop-downs to your Google results. Other search engines and AI assistants can still read the data.
* What's New: DocxToWP Pro 1.6.10 is out, with the same FAQ schema for bulk imports, Elementor layouts and AI agent drafts.

= 1.5.9 =
* Added: **more embeds.** A link on a line of its own now becomes the real thing for Dailymotion, TED, TikTok, Spotify (tracks, albums, playlists, podcasts), SoundCloud, Mixcloud, X/Twitter, Bluesky, Reddit, Pinterest and Canva, as well as YouTube and Vimeo. YouTube live streams and playlists are new too.
* Added: **Instagram, Threads, Facebook and LinkedIn posts.** WordPress has no built-in embeds for these, so DocxToWP now draws each site's own public embed, with a plain link inside it if the site's script is blocked. Only the link is stored in your post. They also work for links you paste on their own line in any post, and the `dtpost_embed_handlers` filter turns them off.
* Added: x.com links work. WordPress only knows the twitter.com address, so DocxToWP writes that one.
* Added: Share links copied from the Facebook and Reddit apps (facebook.com/share/… and reddit.com/r/…/s/…) work too. DocxToWP looks up the post they point to once, while importing.
* Added: links with tracking parameters (si=, utm_, igsh= and the like) embed as the clean address.
* Added: embed code copied from Spotify, Dailymotion, Instagram, Facebook and LinkedIn becomes the same embed. Frames from any other site are still removed.
* Changed: a provider is only embedded when your WordPress version knows it, so an older site keeps the link instead of a blank box. A link inside a sentence still stays a link.
* Fixed: a video saved from the preview screen could open in the block editor as a Classic block instead of an Embed block. Each embed is now rebuilt when the post is saved. Posts imported before need importing again to change.
* Fixed: Markdown files now get embeds too. Until now only Word documents did, so a YouTube link in a .md file stayed a link.
* What's New: DocxToWP Pro 1.6.9 is out, with the same embeds, in Elementor layouts too.

= 1.5.8 =
* Added: **footnote pop-ups.** On your site, hover over or tap a footnote number to read the note in a small pop-up, the way Wikipedia does, without losing your place. The notes still sit at the end of the post. On a touch screen the first tap opens the pop-up and a second tap jumps to the note. Escape or a tap elsewhere closes it, and it works with the keyboard too.
* Added: it works on every post with footnotes, in the block editor or the classic editor, including posts imported before this version and footnotes added by hand. A new setting, on by default, turns it off. Nothing in your posts is changed.
* Added: the script loads only on a post or page that has footnotes: one small file, no jQuery.
* What's New: DocxToWP Pro 1.6.8 is out, with the same pop-ups.

= 1.5.7 =
* Added: **section groups**, a new setting that is off by default. Each Heading 2 to 6 and everything under it goes into a Group block saved as a section, with smaller headings nested inside bigger ones, so screen readers and search engines get a proper outline and you can move or style a whole section at once. Text before the first heading and the footnotes stay outside. In the classic editor the same parts go into plain `<section>` tags.
* What's New: DocxToWP Pro 1.6.7 is out, with the same setting and a tool that adds sections to the posts you already have.
* Changed: clearer plugin description, with a short feature list, how it works, and new answers on what is free and how DocxToWP differs from Mammoth and Wordable.
* Changed: the plugin is now called **DocxToWP – Import Word, Google Docs & Markdown to WordPress Posts & Pages**, so it names Google Docs, which it already imports from a link. Nothing else changes, and your settings and imported posts are untouched.

= 1.5.6 =
* Added: **picture and table captions.** A caption added with Word's Insert Caption, or in the Caption style, becomes the Image or Table block's own caption, whether Word puts it above or below. Captions in a translated or custom caption style are found too. On the classic editor it is a figure with a caption.
* Fixed: a figure number Word stores as a simple field ("Figure 1") lost its number.
* Fixed: on WordPress Multisite with the plugin network-activated, the daily clean-up of temporary upload files now runs on every site, not only the main one.
* What's New: section groups, footnote pop-ups and more embeds are coming next.

= 1.5.5 =
* Tested with WordPress 7.2.
* What's New: DocxToWP Pro 1.6.4 (AI improves published posts) and 1.6.5 (new screens) move from Coming next to the Pro release notes, now that both are out.

= 1.5.4 =
* Added: **a new look for every screen.** A header across the top of every DocxToWP screen with the version and Upgrade, and a row of tabs to each screen.
* Added: **What's New screen.** Release notes for the free plugin and DocxToWP Pro, each behind View details, and the features that are coming next with the month they are planned for. A dot on the tab marks notes you have not opened yet.
* Added: **Get release news.** One optional sign-up for an email when a new version is out. Nothing is sent unless you click the button; see External services.
* Added: **Feature request.** A button in the header opens a short form; your request reaches the developer and you get a copy by email.
* Added: **Knowledgebase.** Help articles on the Import and What's New screens, behind View details.
* Changed: the Import screen is tidier. The document you choose shows as a card with its name and size, the Google Docs and Media Library tabs are compact, and Convert & Preview lights up once a file, link or document is ready.
* Added: a button to remove a featured image you chose on the Import screen.
* Removed: the notes about Pro's layout and Elementor options on the Import screen.
* Changed: Settings are grouped into cards, with switches for the on and off options. Every setting and its saved value is unchanged.
* Changed: links to the documentation, support forum, changelog, sponsoring and a review, and Compare Free vs Pro, now sit at the foot of every DocxToWP screen.

= 1.5.3 =
* Added: **Import SEO check.** A score out of 10 for SEO basics, in the sidebar of the preview screen and on the screen after you publish: SEO title length, meta description length, a short URL slug, the focus keyphrase in the title and introduction, 300+ words, Heading 2 sections with no skipped levels, image alt text, at least one internal link, and whether search engines can index the post. Each check says what to fix.
* Added: the score updates as you edit the title, slug or content on the preview screen.
* Added: when a check fails, a card on the success screen says DocxToWP Pro can fix it with Claude or Cursor. It sits at the foot of the SEO check card, under the checks it offers to fix.
* Changed: the screen after you publish shows the result and the SEO check side by side, with the follow-up cards underneath.
* Changed: other plugins’ notices no longer appear on DocxToWP’s own screens. They still show everywhere else in the admin.
* Every check runs in the free plugin and every result is shown. The meta description and focus keyphrase come from Yoast SEO or Rank Math, so the check says where to set them. It checks SEO basics an import controls; Yoast SEO or Rank Math still has the full analysis in the editor.

= 1.5.2 =
* Changed: the new name now shows everywhere inside the plugin too: the admin menu, page titles, the Pro page and the Site Health check say DocxToWP. Nothing else changes.

= 1.5.1 =
* Changed: the plugin is now called **DocxToWP**, the same name as its website and as DocxToWP Pro, so it is easy to tell they belong together. Nothing else changes: your settings and imported posts are untouched.

= 1.5.0 =
* Added: **footnotes and endnotes from Word.** A footnote's number used to disappear from the text, and its note was never imported. Now each reference is numbered in the order it appears and linked to its note, and the note links back.
* Added: in the block editor the notes go into WordPress's own Footnotes block, so you edit them the way you would edit any footnote. In the classic editor, or for a post type without the Footnotes block, they become a numbered list at the end of the post, linked both ways.
* Added: footnotes and endnotes share one list, in the order they appear. Formatting and links in a note are kept; pictures in a note are left out.
* Changed: the message for a document with no importable text no longer lists footnotes among the places Word keeps text outside the body.

= 1.4.3 =
* Added: **Markdown front matter fills in the preview screen.** `slug`, `excerpt`, `tags` and `categories` (or `tag` and `category`) are now read, as `title:` already was, from Obsidian, Joplin, Jekyll, Hugo and hand-made files. You see them on the preview screen and can change them. Other keys are still ignored.
* Added: categories a document names are ticked for you. One your site does not have yet is marked "new" and created when you publish, unless you untick it. Users who cannot create categories, such as Authors, are told instead, and nothing is created.
* Added: **Word properties.** The Keywords in a Word file (File → Info) become tags, and its Title becomes the post title when no heading opens the document, before the file name is tried. Leftovers such as "Document1" are ignored.

= 1.4.2 =
* Fixed: a section heading further down a document is no longer taken as the title and removed from the post. A document that opens with a paragraph or two had its first Heading 1 or 2 used as the title, and that heading disappeared from the post. Now a heading is the title only when it opens the document, with nothing but pictures, embeds or empty lines above it. Otherwise the post is named after the document, and every heading stays where it was.
* Added: on sites running Elementor, a dismissible notice, a note on the upload and preview screens and a line on the Upgrade screen about Pro's Elementor import. Sites without Elementor see none of these except the Upgrade screen. Only on this plugin's own screens, and importing is unchanged.
* Added: a small card on the success screen asking for a review, once you have imported a few documents. It goes away for good once you follow it or choose No thanks, and so does the existing review notice.

= 1.4.1 =
* Added: a Black Friday notice, 20% off DocxToWP Pro with code BFDX2026. It appears only from 2 November to 1 December 2026, only on this plugin's own screens, and stays away for good once you dismiss it. Outside those dates nothing is shown, and the plugin still contacts no server to decide.

= 1.4.0 =
* Added: **import from a Google Docs link.** A new Google Docs link tab on the upload screen: paste the link to a shared Google Doc and it is downloaded as a Word file and imported the same way as an upload, with its headings, lists, tables and images, and a preview before anything is published. The document has to be shared as "Anyone with the link"; view access is enough.
* Added: clear messages for the links that will not work: a Google Sheet, a Slides deck, a Drive file, a document that is not shared, and a host that blocks outgoing connections.
* Changed: the plugin now makes one kind of outbound request, only when you import from a Google Docs link, to docs.google.com, for that document. It is described under External services and in the FAQ.

= 1.3.2 =
* Changed: the plugin is now called **DocxToPost – Import Word (DOCX) & Markdown to Posts, Pages & Custom Post Types**, which says what it does in the words people use. Nothing else about it changes, and your settings and imported posts are untouched.
* Changed: clearer plugin description, and new answers on importing from Google Docs, importing many documents at once, and how Pro is priced and installed.

= 1.3.1 =
* Fixed: **1.3.0 could not be activated.** A file the new Media Library import needs was missing from the release, so WordPress stopped the plugin with a fatal error and paused it in recovery mode. Nothing on your site was changed. Update to 1.3.1 and resume or reactivate the plugin.

= 1.3.0 =
* Added: **import a Word document that is already in your Media Library.** WordPress accepts .docx uploads, so many sites already have documents sitting there. Choose one with the Media Library tab on the upload screen and it imports like an upload. The original is copied for the import and never changed or removed.
* Added: **choose the featured image from your Media Library**, as well as uploading one.
* Changed: the upload screen has tabs for where the document comes from, Upload a file or Media Library, and the same for the featured image. Upload is selected by default, switching clears the one you left, and the screen does not jump in height as you switch.

= 1.2.10 =
* Added: the upload and preview screens now describe **layout-preserving import**, a DocxToWP Pro feature that keeps a document's columns, background panels and headings as a responsive layout instead of one column of text. This plugin imports every document as plain formatted text, which it will keep doing; nothing here is locked or restricted, and no part of that feature's code ships in the free plugin.
* Note: if your documents are newsletters, brochures or flyers built from text boxes, the free importer still reads every word in them, as of 1.2.9. What it does not do is keep them in columns.

= 1.2.9 =
* Fixed: **documents whose text is inside Word text boxes imported as "Document appears to be empty".** Newsletters, brochures and most designed templates put every word in floating text boxes, and those live outside the document body where the importer was looking. Their text is now read, using the same paragraph, formatting, list and table handling as ordinary text.
* Fixed: text boxes are no longer imported twice. Word stores the same shape in two forms, a modern one and a legacy fallback, and reading both duplicated the entire document. Only one is used now.
* Added: text inside legacy VML text boxes, and inside a text box nested in another text box.
* Fixed: **pictures used as a shape's background are now imported.** A photo placed as the fill of a shape, which is how most newsletter and brochure templates place their images, sits in a different part of the document from an ordinary inserted picture and was skipped. Shapes containing both a background picture and text now give you both.
* Note: a shape's picture is stored twice in the file, once for each of the two formats Word writes, so only one copy is imported. Importing both would put a duplicate of every image in your Media Library.
* Changed: when a document really does have no importable text, the message now says where the text probably is (a header, footer, footnote, comment or SmartArt graphic, all of which Word stores outside the document body) rather than calling the document empty.
* Note: text boxes are positioned on the page rather than sequenced in the document, so there is no reading order to recover. They are imported in document order, which may not match how a multi-column layout reads on paper, and they are placed after the main body text.

= 1.2.8 =
* Added: **a Free and Pro comparison table** on the Upgrade screen, so the difference is one table rather than six sections of prose.
* Added: **a More Tools screen** listing the developer's other plugins: DocxToWP Pro; BackupScope, a free backup plugin; BackupScope Pro; and BackupScope Storage Insights, a free plugin that shows what uses your disk space. Each shows whether it is installed or active on your site, and free plugins install through WordPress's own installer.
* Added: dropping several files on the upload box now says why only the first was taken, instead of silently ignoring the rest.
* Added: the duplicate-title warning on the preview screen mentions that Pro can skip duplicates or update the existing post.
* Added: on sites running Yoast SEO or Rank Math, the Settings screen mentions that Pro can fill their SEO fields from templates. On other sites nothing is shown.
* Added: a one-time notice after 25 imported documents about Pro's import history and rollback. Like the others it appears only on this plugin's screens, and stays gone once dismissed.
* Changed: the confirmation screen quotes how many documents you have converted, once there are a few.
* Fixed: the Bulk Import screen's top heading read "Scheduling is a Pro feature". It now says bulk import.
* Removed: the lifetime-offer notice and its code. The offer ended on 30 September 2026 and the notice had already stopped showing; this removes what was left.
* Note: importing is unchanged. Documents, Markdown, images, embeds and settings behave exactly as in 1.2.7.

= 1.2.7 =
* Changed: **links to docxtowp.com no longer suppress the referrer.** They carried rel="noreferrer", so clicking one told us nothing about where it was clicked from. They now behave like an ordinary web link: your browser passes the address of your site, and WordPress's own referrer policy means only the site address is sent, never the full admin URL. The security half of that attribute, rel="noopener", is unchanged on every link, and links to WordPress.org keep both. The plugin still makes no outbound requests of its own and never contacts us unless you click a link. See the new FAQ entry.
* Note: nothing about importing changed. Documents, Markdown, images, video embeds and settings all behave exactly as they did in 1.2.6.

= 1.2.6 =
* Added: **Upgrade and Leave a review buttons in the header** of the import, Bulk Import and Upgrade screens, where they are on screen the moment the page loads. Both already existed and both were easy to miss: Pro was a sidebar card that falls below the fold on a short window, and the review ask was a one-time dismissible notice, so anyone who swiped it away had nowhere to go back to it.
* Changed: **the Pro call to action now appears at the top of the Bulk Import and Upgrade screens**, not only at the bottom. The detail is still below, and the Upgrade screen keeps the "Already bought Pro?" block at the top.
* Fixed: the "Or see everything else Pro adds" link rendered left of centre inside a centred panel. It carried a max-width with no automatic margins, so the text centred inside a box that sat hard left.
* Note: nothing about importing changed. Documents, Markdown, images, video embeds and settings all behave exactly as they did in 1.2.5.

= 1.2.5 =
* Added: **"Already bought Pro? Start here"** on the Upgrade screen, above the feature list. Pro is a separate plugin rather than a key that unlocks this one, and nothing on that screen said so. People who had already paid came looking for a licence box, found a sales pitch, and had to write in.
* Added: Settings and Review links on the plugin's row on the Plugins screen, next to the existing Go Pro link. The review nudge after a good run is still there, but it shows once and is dismissible, so there was nowhere to come back to it.
* Note: there is deliberately no licence field in this plugin. The paid features are not present and disabled, they are not here at all. WordPress.org guidelines do not permit shipping locked functionality, so a key would have nothing to unlock. The licence box is inside DocxToWP Pro, which is a separate download.
* Note: nothing about importing changed. Documents, Markdown, images, video embeds and settings all behave exactly as they did in 1.2.4.

= 1.2.4 =
* Added: **a YouTube or Vimeo link on a line of its own becomes a playable video.** Paste a video URL into a document, import it, and the post has the video in it rather than a link to it. Works with youtube.com/watch, youtu.be, YouTube Shorts, the mobile m.youtube.com address and vimeo.com, including links Word has turned into hyperlinks for you.
* Added: video frames copied out of YouTube or Vimeo are converted the same way, so a document built by pasting an embed code gets the same result as one built by pasting a link.
* Added: **Settings -> Video Embeds**, on by default, to turn all of this off.
* Note: a link inside a sentence stays a link. Only a paragraph containing nothing but the URL is converted, because replacing three words mid-sentence with a 16:9 player would wreck the paragraph around it.
* Note: frames from anywhere else are removed rather than kept. WordPress does not allow the iframe tag in post content and deletes it when the post is saved, so converting the two providers we recognise and dropping the rest means a document can never put third-party code onto your site. The same feature ships in DocxToWP Pro 1.3.5.

= 1.2.3 =
* Changed: the Pro description no longer says Smart image optimization is "coming in Pro 1.3.0". It shipped in DocxToWP Pro 1.3.0 on 25 September 2026, so the readme and the Upgrade page now describe it in the present tense.
* Note: nothing functional changed. Importing, settings and Markdown import behave exactly as they did in 1.2.2.

= 1.2.2 =
* Fixed: **the document's heading appeared again as the first line of the post.** The title is taken from the first Heading 1 *or* Heading 2, but only a Heading 1 was ever removed from the body, so a document whose top heading was Heading 2 ended up with that heading repeated directly under the identical post title. Whichever heading supplies the title is now the one removed; later headings of the same level are untouched.
* Added: **Settings → Title From Filename**, with three choices for how a filename becomes a title when a document has no heading to take one from: sentence case ("Annual report for the board", the new default), Title Case ("Annual Report for the Board"), or left as written. It used to be "Annual Report For The Board" always, capitalising every word including *for* and *the*, which matches no house style. Sentence case never lowercases anything, it capitalises the first word and leaves the rest as typed, so `meeting-with-John-Smith.docx` stays "Meeting with John Smith" and `report-NHS.docx` keeps NHS. A document that has a heading keeps that heading's capitalisation exactly as you wrote it; this setting only affects titles taken from a filename.
* Note: a document with a heading is unaffected by the new setting, and Markdown import is unchanged. The same two fixes ship in DocxToWP Pro 1.2.10.

= 1.2.1 =
* Fixed: **headings in some Word documents imported as ordinary paragraphs**, even though the author had applied genuine Heading styles throughout. The importer recognised a heading only when the style's internal ID was literally `Heading1`…`Heading6`, and that ID is not stable: Word in German writes `berschrift1`, in French `Titre1`, in Spanish `Ttulo1`; Word also mints `Heading11` when a heading style is pasted between documents; and a custom style based on a heading has whatever ID its author gave it. The importer now reads the document's style definitions and resolves headings the way Word's own navigation pane does (by the style's canonical name, its outline level, or the heading it is based on), so all of those import as real headings. An outline level set directly on a paragraph is honoured too, and the built-in "TOC Heading" style correctly stays a paragraph.
* Note: Word import is otherwise unchanged, and Markdown import is unchanged. The same fix ships in DocxToWP Pro 1.2.6.

= 1.2.0 =
* Added: **Markdown import.** Upload a `.md` or `.markdown` file and it goes through the same preview-and-publish flow as a Word document. Headings, paragraphs, bold, italic, strikethrough, links, nested lists, blockquotes, tables (with column alignment), horizontal rules and fenced code blocks are all preserved.
* Added: a **Code block** in the block-editor output. Markdown code fences become real `core/code` blocks, with the content escaped so that a `[shortcode]` in a code sample is never executed.
* Added: the first `# Heading` in a Markdown file becomes the post title, as the first Heading 1 does in Word. If there is none the filename is used. A `title:` in front matter takes precedence, and the front matter block itself is removed from the post.
* Added: the preview screen now lists anything the parser had to leave out. Today that is Markdown images with a relative path, which cannot be resolved from a single uploaded file. Images with a full https:// URL are kept.
* Changed: the Site Health check wording distinguishes Word documents, which need the ZipArchive extension, from Markdown files, which do not.
* Security: Markdown permits raw HTML, so every converted document is passed through WordPress's post-content sanitiser before it reaches the preview screen or the post. Markdown files are parsed straight from the upload buffer and never written to disk.
* Note: Markdown parsing uses Parsedown 1.7.4 (MIT licence), bundled under a plugin-specific class name so it cannot collide with another plugin's copy. Word import is unchanged.

= 1.1.1 =
* Added: a dismissible notice on the plugin's own upload screen, letting you know that lifetime access to the Pro version ends on 30 September 2026. It counts down from your own server clock, disappears by itself once the date passes, and never appears anywhere outside this plugin's pages. The free plugin is not affected by the change and stays free.
* Changed: the two pages describing the Pro version no longer say how Pro is sold. They pointed at a one-time purchase, and the pricing model is changing, so they now point at the website for current pricing instead. Wording only.
* Note: nothing else changed. No functional differences, no new settings, and nothing about importing behaves differently.

= 1.1.0 =
* Added: **block editor output.** Imported documents now become real paragraph, heading, list, image, table and quote blocks instead of one Classic block containing the whole document. Anything without a block equivalent is preserved in an HTML block.
* Added: Settings → Content Format, with "Match the editor" (the default, which follows whichever editor the post type uses), "Always block editor" and "Always classic HTML".
* Added: **blockquotes**. Word's Quote and Intense Quote styles now become real blockquotes instead of plain paragraphs.
* Added: **paragraph alignment**: centred, right-aligned and justified paragraphs and headings keep their alignment.
* Added: **undo an import**, a "Move to trash" action on the confirmation screen, for when a document was not what you expected.
* Fixed: the confirmation screen said "Published successfully!" whatever had happened, including directly above a "Draft" badge. It now reports what actually happened: published, saved as a draft, submitted for review, scheduled or published privately.
* Fixed: a draft had no way to see the result. The confirmation screen now offers a Preview link when the post is not published.
* Added: **duplicate warning**: the preview screen tells you when a post with the same title already exists, and links to it. Advisory only; it never blocks.
* Added: **Site Health check**. Tools → Site Health now reports whether the required PHP extensions are present, whether the upload directory is writable, and whether your file size limit exceeds what the server will actually accept.
* Added: an Upgrade page describing what the Pro version does, and a Bulk Import (Pro) page describing that feature specifically. Both are descriptions, no locked or disabled functionality ships in the free plugin.
* Added: occasional dismissible notices on the plugin's own screens once you have converted a few documents. Each appears once, is dismissible, and stays dismissed.
* Note: this affects new imports only. Posts you have already created are ordinary WordPress posts and are not touched.

**Privacy:** the plugin counts how many documents you have converted, stored against your user account on your own site. It is used only to decide when to show the notices above. Nothing is sent anywhere, the plugin still makes no outbound requests.

= 1.0.1 =
* Fixed: three buttons in the admin (including "Upload Another" on the success screen) linked to a page that was never registered and returned a permissions error.
* Fixed: numbered lists were imported as bulleted lists. Word gives both the same paragraph style, so the list format is now read from the document's numbering definitions.
* Fixed: nested sub-bullets were flattened into a single level. List nesting is now preserved to any depth.
* Fixed: table header rows were imported as ordinary cells. They now become real `<thead>` and `<th>` elements.
* Fixed: a slightly corrupt .docx failed on the code path meant to recover it, because of a PHP constant that does not exist.
* Fixed: images lost their sizing, so wide images could overflow their container.
* Fixed: comments were forced on for every imported post, overriding the site's own default.
* Fixed: error messages returned the server's file paths to the browser. They now go to the error log.
* Added: strikethrough, superscript and subscript are now preserved.
* Added: alt text set on an image in Word is now saved to the Media Library attachment, not just the post content.
* Added: a dismissible card describing the Pro version, on the plugin's own screens only.
* Security: creating a post now checks that your role is allowed that post type, that you may publish rather than only draft, and that you may attribute a post to another user.
* Performance: the cleanup task is scheduled on activation instead of being checked on every page load.

= 1.0.0 =
* Initial public release
* Support for .docx to Post, Page, and Custom Post Type conversion
* Formatting preservation and live preview
* Embedded image extraction and auto-upload to Media Library
* Featured image support
* Categories, tags, and author support
* Publish, Draft, Pending, and Private status options
* Role-based access control

== Upgrade Notice ==

= 1.5.13 =
The Import SEO check now works with AIOSEO, SEOPress, SiteSEO and SureRank, as well as Yoast SEO and Rank Math.

= 1.5.12 =
Images linked from other sites are now saved to your Media Library when you import a document. Turn this off under Settings if you do not want it.

= 1.5.11 =
Pick a theme template for the post, and see it as blocks before you save. Also fixes edits lost from the Text tab.

= 1.5.10 =
An FAQs section in your document now becomes FAQ schema that search engines and AI assistants can read.

= 1.5.9 =
Spotify, TikTok, X, Instagram, LinkedIn, Facebook and more: a link on its own line becomes an embed.

= 1.5.8 =
Hover over or tap a footnote number to read the note in a pop-up, without scrolling to the end of the post.

= 1.5.7 =
New optional setting: wrap each heading and its content in a section block, for a proper page outline.

= 1.5.6 =
Captions added with Word's Insert Caption become real Image and Table block captions.

= 1.5.5 =
Tested with WordPress 7.2, and the latest Pro releases on the What's New screen.

= 1.5.4 =
New screens: a header with tabs on every screen, settings as cards, a What's New screen with what is coming next, help articles and a Feature request form.

= 1.5.3 =
A new Import SEO check scores each import out of 10 and says what to fix.

= 1.5.2 =
The admin menu and page titles now say DocxToWP too. Nothing else changes.

= 1.5.1 =
The plugin is now called DocxToWP, the same name as its website. Nothing else changes.

= 1.5.0 =
Footnotes and endnotes in Word documents are now imported, numbered and linked, into WordPress's Footnotes block in the block editor.

= 1.4.3 =
Markdown front matter now fills in the slug, excerpt, tags and categories, and a Word file's Keywords become tags. Everything shows on the preview screen first.

= 1.4.2 =
Fixes a section heading being taken as the title and removed from the post. Also adds dismissible mentions of Pro's Elementor import on sites running Elementor, on this plugin's own screens.

= 1.4.1 =
A dismissible Black Friday notice on the plugin's own screens, 2 November to 1 December only. Importing is unchanged.

= 1.4.0 =
Adds importing from a Google Docs link. Uploads and the Media Library work as before.

= 1.3.2 =
A clearer plugin name and description. Importing is unchanged.

= 1.2.8 =
Adds a Free and Pro comparison and a More Tools screen, and fixes a wrong heading on the Bulk Import screen. Importing is unchanged.

= 1.2.2 =
Stops a document's heading being repeated as the first line of the post, and adds a setting for how a filename becomes a title. Recommended for everyone.

= 1.2.1 =
Fixes Word headings importing as plain paragraphs in documents from non-English Word or with custom heading styles. Recommended for everyone.

= 1.2.0 =
Adds Markdown (.md) import alongside .docx, with real Code blocks in the editor output. Word import is unchanged. Recommended for everyone.

= 1.1.1 =
Wording change on the two Pro description pages. No functional changes. Safe to skip if you never open those pages.

= 1.1.0 =
Imports now produce real editor blocks instead of one Classic block, and numbered lists, nested bullets and table headers all import correctly. Recommended for everyone.

= 1.0.1 =
Fixes numbered lists, nested bullets and table headers importing incorrectly, repairs three broken admin links, and tightens permission checks. Recommended for everyone.

= 1.0.0 =
Initial release, enjoy clean DOCX to WordPress conversion!
