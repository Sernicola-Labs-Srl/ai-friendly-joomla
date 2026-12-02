# Changelog

## 2.8.0

- **Manual Markdown per article.** The `AI Friendly` tab of the article editor has a new "Manual Markdown" field. When filled in, it replaces the Markdown generated from the article body (or, with "Append", follows it); the front matter and the `# Title` are still generated. An empty field changes nothing. It applies to the `.md` endpoint, the static files, regeneration and `llms-full.txt`. The text is stored in three new columns of `#__aifriendly_content_state` (update `2.8.0.sql`), not in the article. A note under the field warns when the article was changed after the manual text was saved.
- **Generate from content.** A button under the field fills it with the automatic conversion of the saved article, to correct by hand. It needs the Manage permission on AI Friendly and works for published articles.
- **The article editor shows the saved state again.** On Joomla 5 the "Exclude from AI Friendly" switch and the generation date were never filled in when an article was opened (the plugin read an empty object instead of the article), so saving an excluded article from the editor switched the exclusion off. They are read from the article now.
- **YOOtheme Builder JSON in the Markdown.** The builder stores its layout as a JSON comment that contains HTML with comments of its own; the converter stopped at the first inner `-->` and left the rest of the JSON in the page. The whole builder comment is now dropped.
- A brand-new article saved with a manual text gets its static file written without it; the next save, or the live `.md`, has it.

## 2.7.0

- **Public addresses in `llms.txt`, `llms-full.txt` and the Markdown front matter.** Links used the address Joomla's router builds (`/section/1226-alias.html`), which a site running forSEF or sh404SEF may answer with a 404 or a redirect. The public address those components keep in `#__forsef_urls` and `#__sh404sef_urls` is now used; with none of them installed nothing changes. Two articles that end up at the same address are listed once.
- **`.md` at the technical address is a 301.** A `.md` request that reaches an article by any path other than its public one (the technical path, another case, a missing language prefix) is redirected permanently to `<public address>.md`. `/page.md` and `/page.html.md` still both answer.
- A public address kept by forSEF or sh404SEF resolves to its article even before Joomla's router runs, so the `.md` of a public address is served whatever the plugin order.
- **Readable descriptions.** Removing tags no longer glues words: `<br>`, the end of a block and two adjacent inline elements become spaces (`<strong>CLUSTER</strong><br />GRAPPOLO` is "CLUSTER GRAPPOLO"). The same fix applies to headings and links in the Markdown body.
- **Where a description comes from** (new Rules → "Descriptions in llms.txt" section): the article's meta description, then the custom meta description of 4SEO (`#__forseo_custom_meta`, `custom.description`) when 4SEO is installed, then the first paragraph of prose with at least 80 characters, cut at the end of a sentence. Headings in capitals, buttons and calls to action ("Book an Open Day") are skipped, as are YOOtheme Builder layout comments, `<style>`, `<script>` and the inline CSS of buttons. A layout that holds only the builder JSON is read for its text. A description identical to the site-wide one is ignored. New options: `llms_description_source` (`auto` by default, `meta`, `text`), `llms_description_length` (200), `llms_description_skip` (extra phrases to skip).
- **Noindex.** A category's robots setting is read from the place Joomla stores it (`metadata`); until now only `params` was read, so an article inherited nothing from a noindex category. A menu item that points at an article or a category and sets robots is honoured too. The `.md` of a noindex category answers 404 when "Exclude noindex content" is on, and so does the `.md` of a category that has nothing to list, in it or below it (the empty letters of a glossary).
- **Events.** The venue can be set per event: Custom Fields of the article (`evento_luogo`, `evento_indirizzo`, `evento_url`, `evento_sameas`) or the table of recurring venues in the Hub, matched by keyword in the title and then in the text, with the article's field taking precedence. A venue emits a `Place` with `PostalAddress`, `url` or `hasMap` and `sameAs`; `@online` venues and the `evento_online` field emit a `VirtualLocation`. `eventAttendanceMode` is online, mixed or offline (`evento_modalita` to state it); `eventStatus` follows `evento_stato` or a "cancelled"/"postponed" title. `endDate` is read from a time range in the text ("18:15-20:00", "from 6 pm to 8 pm"), from the Custom Field `evento_fine`, or from a date range. With no venue stated an event keeps the school as its place.
- New command line check, `tools/verify-llms.mjs`: walks every link of a site's `llms.txt` and reports HTTP status, redirects, noindex, canonical mismatches and technical-looking paths.

## 2.6.1

- Fixed an invalid regular expression in the `sameAs` filter that raised `preg_match(): Unknown modifier ']'` on every call. Google Maps URLs are now correctly excluded from `sameAs`, and the PHP error log no longer fills with warnings.

## 2.6.0

- Joomla core schema pages now have URL-specific WebPage IDs and one page node. Article pages keep their Article entity; other rules attach their data to the WebPage.
- Descriptions prefer article metadata, then a specific page description from 4SEO, then a cleaned sentence from the introduction. Configured generic descriptions are excluded.
- Image URLs are absolute. Timed events include the configured time zone and may use custom venue fields or named venue rules. Course, teacher, program, collection and music event schemas accept richer page rules and custom fields.
- Organization language lists accept commas, and Google Maps URLs are excluded from sameAs when used as hasMap. The Hub explains partial founding dates.
- The release includes the previously unreleased routing and regeneration fixes listed below.

- Published addresses no longer carry Joomla's `lang=*` routing hint: the items of listing pages (for example a glossary) in the CollectionPage schema, the `url` in the front matter of `.md` pages, the canonical `Link` header, the page node when AI Friendly writes it, and the sources in `/llms-full.txt`. Other query parameters are kept.
- A complete regeneration no longer fails at the cleanup step on a site that has published tags with no entries and no description: those tags are not pages, and the scan now accounts for them instead of reporting an incomplete catalogue. Until now such a run ended as failed and `/llms-full.txt` was never published.

## 2.5.0

- Full regeneration now runs as a persistent, resumable job with a fixed content queue, bounded steps, progress in the Hub, and separate timing for queries, generation, cleanup and index construction.
- Optional `/llms-full.txt` publishes the public Markdown corpus only after a successful complete pass. An existing file is replaced or removed only when AI Friendly still owns its recorded hash.
- Author name changes refresh the author's Markdown in batches and invalidate the dynamic cache. The short `/llms.txt` index decodes HTML entities.
- Joomla Schema page rules support `Service`; FAQ rules can read numbered Joomla Custom Fields. Founders accept an optional profile URL, and Event pages reuse the configured Place where available.

An Italian version of this file is kept in `CHANGELOG.it.md`.

## 2.4.1

- The package is now named "AI Friendly" in the Extensions manager, matching the name of its Joomla Extensions Directory listing, the component and the plugins. Nothing else changes.

## 2.4.0

- **Update server.** The package now declares an update server, so Joomla can offer new releases from System → Update → Extensions. The first release that carries it has to be installed by hand; later ones arrive through Joomla.
- The package manifest declares the minimum PHP version (8.1), and the installer refuses Joomla releases older than 5.4 or in the 6.0 line, which the package does not support.
- All sub-extension manifests carry the author contact and copyright, like the package manifest.
- The error raised when a static Markdown file cannot be saved is now in English, like the rest of the code.
- The package validation script also checks `update.xml` against the declared version and download URL.
- **Optional 4SEO bridge, now with a button.** Instead of asking you to edit a 4SEO file by hand, the Schema section has an **Enable the 4SEO bridge** button, after a confirmation. Installing AI Friendly changes nothing in 4SEO and only shows a notice when 4SEO is detected. The bridge adds one fenced block to `libraries/weeblr/forseo_functions.php`, guarded so that 4SEO keeps working if the bridge file is ever missing. A **Remove** button and uninstalling AI Friendly take exactly those lines out again, and a file AI Friendly created is deleted once empty. Manual instructions remain available for files that cannot be edited.
- Fixed the title of the first-time setup panel in the Hub, which took the dark heading colour of Joomla's admin theme and was almost unreadable on the blue background.
- Language files for the package and the library, so both show a proper name in the Extensions manager instead of a raw language key.
- The Markdown converter, the HTML text helper and the static store no longer use hexadecimal escapes, which security scanners flag; behaviour is unchanged.
- Files inside the package are always built with LF line endings.
- The changelog is now in English; the Italian original lives in `CHANGELOG.it.md`.

## 2.3.1

- The service catalogue no longer carries the `provider` property, which schema.org does not define on `OfferCatalog` and which the validator flagged. The link to the organisation stays: `hasOfferCatalog` on the organisation and `provider` on each `Service`, where the property is defined.

## 2.3.0

- **Listing pages.** Joomla's Schema.org plugin publishes a graph only for articles; the com_content listing views (category, categories, archive, featured) had none. In Joomla core mode these pages now receive the same graph as articles (organisation and site with the same `@id`s) plus a `CollectionPage` listing what the page shows (`ItemList`, up to 50 entries: the articles of the category and its subcategories, excluding non-public or noindex ones).
- The Joomla content provider accepts the `category_ids` filter.

## 2.2.1

- Identifiers and URLs of page entities (Course, Person, Event, DefinedTerm) use the address of the visited page, without query string or fragment. Previously they were derived from the article's internal route and came out with parameters such as `?lang=*`.

## 2.2.0

- **Page types.** New Schema option "Page types": one rule per line (`article:43=FAQPage`, `category:24=Course`, `category:23=Person|Teacher`) says what a page really is. Joomla publishes every article as a generic `Article`; with rules the page node becomes `FAQPage`, `ProfilePage`, `AboutPage`, `ContactPage` or `WebPage`, and the right entity is attached to it. A rule on a category also applies to its subcategories; rules on an article take precedence. Works with Joomla's Schema.org mode.
- **FAQPage.** Questions and answers are read from the YOOtheme builder layout (accordion items; hidden or repeated ones are discarded) and, for pages written without the builder, from accordion and `<details>` markup. Answers keep paragraphs, lists, emphasis and links, with links made absolute; scripts, attributes and foreign tags are removed.
- **Course, Person, Event, DefinedTerm.** Each type becomes an entity linked to the page (`mainEntity`) and to the organisation (`provider`, `worksFor`, `organizer`). Glossary terms share a single `DefinedTermSet`.
- **Events without invented dates.** The date is read from the text ("Saturday 11 April 2026, 6:15 pm", "From Thursday 2 July to Sunday 5 July"); the year can come from the category title ("Events 2026"). Without a readable date the event is not published and the page stays a `WebPage`.
- Publication and modification dates, image, publisher and author on page nodes.
- The plugin reads the current article once per request instead of twice.

## 2.1.1

- Fixed the organisation `url`: it used the site creator's URL (the "Credits" field) instead of the home page. In Joomla core mode, which overlays the identity on Joomla's nodes, the wrong value ended up in the graph.
- In Joomla core mode the 4SEO bridge removes the site entities (`WebSite`, `Organization`, `LocalBusiness`, address, coordinates, logo) from 4SEO's documents, since they are already published in Joomla's graph; breadcrumbs and page nodes stay.

## 2.1.0

- Fixed the **Joomla core** Schema mode: the plugin listened to `onSchemaPrepareData`, an administrator form event that publishes nothing to the graph. It now uses `onSchemaBeforeCompileHead`, with which Joomla publishes JSON-LD on every page.
- The identity is overlaid on the nodes Joomla already publishes (`Organization/base`, `WebSite/base`) instead of adding a second set: one organisation per site, with the same `@id` on every page, and all references in the graph stay valid. If Joomla does not publish the base organisation, the graph is left untouched.
- New entity fields: additional schema.org types (for example `EducationalOrganization` and `LocalBusiness`), telephone, price range, opening hours (one line per group of days, `Mo-Th 10:30-22:00`), coordinates, map URL, site search URL (publishes the `SearchAction`).
- The service catalogue is now linked to the organisation with `hasOfferCatalog`.
- New tests for graph merging.

## 2.0.3

- Fixed the article Markdown endpoints, which answered 404 on any page reached through the menu. The segment of an SEF URL is the menu item alias, not the content alias, so looking it up among article aliases could not work.
- The path is now resolved by Joomla itself: the plugin strips the `.md` suffix from the URI **before** the application routes, then reads the router's result. Menus, SEF suffix, language filter and third-party routers are therefore already accounted for, without duplicating their logic.
- A `.md` that the router does not resolve keeps answering `text/plain` instead of the site's error page. An error that is not a 404 passes through.
- 404 responses declare `X-AI-Friendly-Version` and `X-AI-Friendly-Reason`: `unresolved` when the path points to nothing, `excluded` when the content exists but a rule holds it back, `route-failed` when the router rejects it. From outside the three cases were indistinguishable.

## 2.0.2

- Fixed resolution of SEF paths built from the menu. A URL such as `/courses/singing-course-milan.html.md` returned 404 because the segment is the menu item alias, not the article's. The path is now interpreted by Joomla's router, which knows menus, SEF suffix and language prefixes; lookup by alias remains as a fallback.
- The same resolution applies to contacts and tags.
- A path that cannot be resolved during `onAfterInitialise` no longer answers 404: the router is not usable at that point, so the request continues and is retried on `onAfterRoute`.

## 2.0.1

- Fixed the fatal error on Markdown endpoints with static files enabled: `Joomla\Filesystem\File::read()` was called, a method of the old CMS class that does not exist in the framework package. Every `.md` with a static file answered 500.
- Fixed path resolution on sites with the SEF suffix enabled: `/page.html.md` found nothing because the alias was searched including `.html`, and `/page.md` failed the comparison with the rebuilt route. Both forms now resolve, for articles, contacts, tags and categories.

## 2.0.0

First stable release of the 2.x line. The package installs a shared library, the AI Content Hub component and three plugins: system, content and task.

### Interface

- The AI Content Hub interface is fully translated: every label, message and diagnostic comes from the language files instead of being hard-coded in Italian.
- The section rail is an ARIA tab list with keyboard navigation; panels have a visible focus.
- Notifications are a status message announced to screen readers, which stays on screen on errors instead of disappearing after a few seconds.
- Busy state on every asynchronous button, unsaved-changes indicator with a save bar, and confirmation before leaving the page.
- The 33 Schema fields are grouped into fieldsets with inline help; the result of regenerations is a readable summary instead of raw JSON.
- Dark theme support, accessible names on row actions, pagination disabled at the edges and safe escaping in table attributes.
- llms.txt editor tools: document outline from headings with jump to line, link syntax check and counters updated while typing. All local, no network calls.
- Colophon with the Sernicola Labs logo, which follows the light or dark administrator theme.

### Exposed content

- New providers for `com_contact` and `com_tags`, both disabled by default.
- Contact fields are published only when com_contact already shows them publicly; email addresses require an additional consent, because Joomla obfuscates them precisely to discourage automated harvesting.
- YOOtheme extraction preserves structure: headings, lists, links and emphasis reach the Markdown. Previously `strip_tags()` was applied to fields that were already HTML.
- Article bodies go through Joomla's content plugins; form tags are always removed.
- Noindex is inherited along the category branch instead of looking only at the article field.

### Markdown conversion

- Relative URLs are made absolute: a link `/courses/singing` could not be resolved by a client reading the document outside the site.
- Option to point internal links to their `.md` version, limited to clean routes.
- Nested and numbered lists keep indentation and numbering.
- Bold, italic and links survive inside list items and table cells.
- Added definition lists, `figcaption` and `mark`; pipes in cells no longer break tables.

### JSON-LD

- **4SEO** integration: the AI Friendly identity is merged into the entity 4SEO already publishes, through the `forseo_structured_data` filter. The bridge enriches a single node inside a single document and leaves the rest of the payload intact.
- The target must be compatible with the configured entity type, and without a recognisable entity the bridge does nothing instead of creating a graph 4SEO did not have.
- `Schema\OutputMode` resolves the configured mode against the extensions actually installed and falls back to standalone when the chosen provider is missing.
- Integration status card in the Schema section, with the snippet to register in 4SEO's functions file.

### Automation

- Cleanup of stale Markdown files: deleted, renamed or excluded content used to leave its `.md` on disk, and that file kept being served. The cleanup refuses to operate on a partial catalogue scan.
- Optional cache of dynamic responses with configurable TTL, `ETag` and 304 responses. Disabled by default; entries are separated by language and access level, and debug output is never stored.
- Fixed the scheduled regeneration cursor, which stayed on the initial offset and always reprocessed the same batch.
- Diagnostics raised from 8 to 15 checks, including SEF disabled, scheduled task not configured and errors from the last run.

### Extensibility

- Providers and rules can be registered by plugins of the `aifriendly` group, through `onAiFriendlyCollectProviders` and `onAiFriendlyCollectRules`.
- Invalid contributions are discarded and announced on `onAiFriendlyRuntimeError`; a rule that throws is ignored instead of making content disappear.
- The six public events are documented in the README.
- New `Content - AI Friendly` plugin: exclusion and last generation date inside the article editor, on the same key used by the Hub.

### Fixes

- The "Include Joomla articles" toggle was not read by any code: articles were exposed regardless of the setting.
- Public output no longer contains hard-coded Italian strings: llms.txt, Markdown endpoints and notification emails go through the language files, with an English fallback in code.
- Removed options that were declared and never read, and the interval field that governed nothing.
- Added `Link rel="canonical"` to the category endpoint, the only one of the four that did not declare it.

### Upgrade notes

- No update server was configured in this release: the package had to be installed manually.
- The 4SEO integration requires an `include` line in 4SEO's functions file; the path and snippet are shown in the Schema section.
- Contacts, tag pages, rewriting of links to `.md` and the cache are all disabled by default: an upgrade does not change what the site publishes.

## 2.0.0-beta.2

- Fixed Joomla 6 filesystem compatibility and component SQL installation/upgrade paths.
- Made virtual public endpoints available before Joomla routing on both supported major versions.
- Added working `/llms.txt` security, canonical and diagnostic headers.
- Added `/index.html.md` homepage collection output and explicit HTTP status handling.
- Fixed nullable boolean handling in public debug and administrative regeneration requests.
- Added authenticated Hub JSON and standalone Schema smoke tests.

## 2.0.0-beta.1

- New modular package for Joomla 5.4 and 6.1.
- AI Content Hub with Overview, Content, Rules, Schema and Automation.
- Joomla com_content and YOOtheme providers, Custom Fields and multilingual support.
- Granular rules, manual exclusions, snapshots and timeline.
- Dynamic/static Markdown, batch scheduler, cleanup and diagnostics.
- Semantic Schema JSON-LD standalone or integrated with Joomla Schema.org.
- Automatic migration of settings from the 1.0.0 plugin.
