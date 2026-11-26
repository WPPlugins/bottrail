=== BotTrail – llms.txt, AI Crawler Tracker & AI Traffic ===
Contributors: aiorank
Tags: llms.txt, ai crawlers, block ai bots, gptbot, ai seo
Requires at least: 5.6
Tested up to: 7.1
Requires PHP: 7.2
Stable tag: 2.10.1
Donate link: https://www.aiorank.io/tip?from=bottrail
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See which AI bots read your site, which AI answers send you visitors and sales, and fix what stops them. Free, no account.

== Description ==

AI assistants like ChatGPT, Gemini and Perplexity now answer the questions your customers used to search for. BotTrail shows which AI bots read your site, which AI answers send you visitors and sales, and fixes what stops them — all in one free plugin, with your data kept in your own WordPress database.

**Free, works straight away:**

* **AI visitors.** Counts requests from AI crawlers (GPTBot, ClaudeBot, PerplexityBot, OAI-SearchBot, ChatGPT-User, Google-CloudVertexBot, Applebot and more — list version 2026-10-06) and visits that arrive from AI answers, by crawler, by page and by month, for 12 months — kept in your own WordPress database.
* **AI share of your traffic.** Counts page visits without cookies and shows what share came from ChatGPT, Perplexity, Gemini, Copilot and Claude answers, which assistant sent them, and where they land. Works with page caches. Stores only the page, the day and the AI source — no IP address, nothing sent anywhere. Can be turned off.
* **Revenue from AI (WooCommerce).** Orders and revenue from people who came from AI answers, by assistant, and what they bought — from WooCommerce's own order attribution.
* **Broken pages AI asks for.** Lists the addresses AI crawlers and visitors from AI answers request that don't exist — old URLs, or ones an AI assistant made up — with a one-click 301 redirect to the page that answers them.
* **AI crawler access.** Reads your robots.txt and shows which AI crawlers are blocked, and the exact line that blocks them. One click allows the ones you choose (WordPress admin stays off-limits; undo any time). Warns when "Discourage search engines" is on.
* **Block AI training, keep AI search.** One click keeps out the crawlers that collect content to train AI models (GPTBot, ClaudeBot, CCBot, Google-Extended, Applebot-Extended, Bytespider, Meta-ExternalAgent and more) while the AI search and answer crawlers (OAI-SearchBot, ChatGPT-User, Claude-SearchBot, PerplexityBot…) stay allowed, so assistants can still find, quote and link to you. Undo any time.
* **Blocked-crawler alerts.** Checks your robots.txt daily and warns you — in WordPress, and by email if you want — when a security or SEO plugin or a site change starts blocking an AI crawler.
* **AI readiness score.** Open the plugin and get a score out of 100 straight away — no account, no waiting for data: whether AI crawlers can read the site, "Discourage search engines", llms.txt, XML sitemap, structured data, HTTPS, and how well your pages are written for AI to quote. Each check links to its fix.
* **Which pages are ready for AI.** Every published post, page and product checked for what helps AI assistants quote it, weakest first, with how often AI crawlers read each one and how many visits it gets from AI answers.
* **AI score for every post.** Type the question buyers ask ChatGPT about a post and get a score out of 100 in the editor, with what to fix: a direct answer up top, the question in the title, a subheading and the URL, question headings, lists, FAQ, sources, image descriptions. An "AI score" column in the Posts, Pages and Products lists shows which pages need work. Works next to Yoast, Rank Math and other SEO plugins.
* **FAQ block with FAQ schema.** Questions with short answers — the format AI answers quote most — plus FAQPage structured data. Leaves the schema to your SEO plugin's FAQ block if the page has one.
* **Instant indexing (IndexNow).** Optional: new and updated pages are sent to Bing — whose index ChatGPT search and Copilot answer from — and the other IndexNow engines within minutes.
* **llms.txt generator.** Builds an llms.txt from your pages, posts and WooCommerce products, lets you edit it, serves it at /llms.txt and keeps it up to date every time you publish. Optional llms-full.txt with the full text of your pages. Shows which AI crawlers have actually fetched it, and when.
* **Share your numbers.** One click turns the last 30 days' AI crawler visits into an image for LinkedIn or X.
* **Dashboard widget** with this week's AI crawler visits, your AI readiness, and revenue from AI.

Optionally, add your email to get a free AI visibility check for your site by email (whether ChatGPT, Gemini and Perplexity name it), plus tips and offers only if you tick that box. Every feature works without it.

**With a free AIORank account (optional):**

* Your AI visibility score, which AI engines name you, and which competitor they recommend instead — right in WordPress.
* Paid AIORank plans add more questions, daily checks, a to-do list of fixes, and verified AI crawler history (fake bots filtered out using each AI company's published IP list).

== External services ==

This plugin connects to AIORank (https://www.aiorank.io), a service that measures how AI assistants talk about websites. It sends data only in these cases:

* **When you enter your email** — to https://www.aiorank.io/api/wp/lead: the email, your name if given, the site's address and name, its timezone and language setting, the plugin and WordPress versions, and whether you ticked the box for tips and offers. AIORank then sends one email to that address with a link to your free AI visibility check.
* **When you click Connect** — your browser opens https://www.aiorank.io/connect/wordpress (with the site's address and name, and which BotTrail button you clicked); after you sign in there, the plugin sends the one-time code it receives back to https://www.aiorank.io/api/wp/exchange to get its connection key.
* **While connected** — the plugin reads your results from https://www.aiorank.io/api/wp/summary (at most every few hours, and when you open the BotTrail page).
* **IndexNow, only if you turn on Instant indexing** — when you publish or update a post, page or product, its address (and the site's IndexNow key) is sent to https://api.indexnow.org/indexnow, which shares it with Microsoft Bing and the other search engines that take part in IndexNow. The key file is served by your site at /<key>.txt. Nothing else is sent. IndexNow terms (with its privacy section): https://www.indexnow.org/terms
* **While connected on an AIORank plan with AI crawler tracking** — requests from AI crawlers (user agent, page path, status code and the crawler's IP address, to verify it) and visits that came from AI answers (page path and the AI site that referred them — never the visitor's IP address) are sent to https://www.aiorank.io/api/agent-logs/ingest. No other traffic is sent.

The optional weekly email and the robots.txt alert are sent by your own site (wp_mail) to the site's admin email — nothing is sent to AIORank for them. The "Buy us a coffee" link opens https://www.aiorank.io/tip, which forwards to a payment page; nothing is sent unless you click it. The "Share these numbers" button opens https://www.aiorank.io/crawler-card with the last 30 days' AI crawler request count, how many AI crawlers visited, the top three crawler names and the site's address in the link, to make the image; nothing is sent unless you click it.

The robots.txt check reads your own site's robots.txt. AIORank Terms of Service: https://www.aiorank.io/terms — Privacy Policy: https://www.aiorank.io/privacy-policy

== Installation ==

1. Plugins → Add New → search "BotTrail", or upload the zip. Activate.
2. Open **BotTrail** in the admin menu. The free tools work straight away.
3. Optional: click **Check with a free AIORank account** to connect.

== Frequently Asked Questions ==

= Does it slow my site down? =
No. It checks the user agent after the page has been generated. When connected on a plan with crawler tracking, events are sent in the background in small batches; if AIORank can't be reached, your site is unaffected.

= What data is sent to AIORank? =
Only what is listed under External services. Your AI visitor counts stay in your WordPress database.

= Why don't I see AI crawler visits to cached pages? =
Full-page caches serve pages without running WordPress or this plugin, and AI crawlers don't run JavaScript. Visits from people (including those from AI answers) are counted on cached pages too. If your site is on Cloudflare, the AIORank Cloudflare Worker sees every crawler request.

= Does visit counting use cookies or need a consent banner? =
No cookies, and no personal data: for each visit it stores the page address, the day and — if the visitor came from an AI answer — which assistant. No IP address is stored and nothing leaves your site. A suggested privacy policy paragraph is added under Settings → Privacy. Turn counting off under Advanced if you don't want it.

= Where does "Revenue from AI" come from? =
WooCommerce's order attribution (WooCommerce 8.5 or later, on by default): an order counts when the visitor came from an AI assistant's website or a link tagged with its utm_source (ChatGPT adds utm_source=chatgpt.com). Completed, processing and on-hold orders, refunds taken off.

== Screenshots ==

1. AI readiness score: what helps or stops AI from reading and quoting your site, each with its fix.
2. AI visitors: which AI crawlers read your site, which pages they read most, and visits that came from AI answers.
3. AI share of your traffic, which assistant sent visitors, which AI crawlers your robots.txt blocks (with the exact line), and the llms.txt builder.
4. Which pages are ready for AI to quote, weakest first.
5. The dashboard widget.

== Changelog ==

= 2.10.1 =
* BotTrail now appears once in the admin menu. The old Settings entry, which opened an unstyled copy, is gone; its address now opens the BotTrail page.

= 2.10.0 =
* Optional email box: get a free AI visibility check for your site by email (whether ChatGPT, Gemini and Perplexity name it). Just your email, filled in for you; nothing is sent until you click.
* Clearer description of what BotTrail does: which AI bots read your site, which AI answers send you visitors and sales, and how to fix what stops them.

= 2.9.0 =
* llms.txt keeps itself up to date: rebuilt a minute after you publish or update a page, post or product (on by default for sites that never edited their llms.txt by hand).
* llms.txt now lists WooCommerce products, and an optional llms-full.txt serves the full text of your pages.
* See which AI crawlers fetched your llms.txt and llms-full.txt, and when.
* Block AI training, keep AI search: one click blocks AI training crawlers in robots.txt while AI search and answer crawlers stay allowed.
* Share these numbers: makes an image of the last 30 days' AI crawler visits for LinkedIn or X (opens aiorank.io only when you click).

= 2.8.1 =
* The Connect links now say which button was clicked, so AIORank can tell which part of the plugin people find useful. Nothing else is sent.

= 2.8.0 =
* Get started: a short list of what to do on day one, ticked off as you go, and when each number usually shows up.
* Tells you when a page cache (LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache) hides AI crawler visits, and what to add to it.
* Sections with nothing counted yet are grouped into one "Still counting" card.
* No fatal error when a copy from before 2.6.0 (AIORank, BotTrail or Crawlsight) is active too: this one waits until that copy is deactivated.

= 2.7.0 =
* AI score for every post: type the question buyers ask AI, get a 0–100 score with fixes in the editor, and an "AI score" column in the Posts, Pages and Products lists.
* FAQ block (AI-ready) with FAQPage structured data.
* Broken pages AI asks for: addresses AI crawlers and AI-answer visitors hit that don't exist, with one-click 301 redirects.
* Instant indexing with IndexNow (optional): new and updated pages reach Bing — used by ChatGPT search and Copilot — within minutes.

= 2.6.0 =
* Weekly email (optional, off until you tick it): which AI crawlers read your site in the last 7 days, visits from AI answers, and any crawler still blocked. Sent by your own site.
* A one-time, dismissible note asking for a review — only after BotTrail has done something for you (unblocked an AI crawler, or counted real AI crawler visits).
* "Buy us a coffee" link, for anyone who wants to support the plugin.

= 2.5.1 =
* Code clean-up for the WordPress.org review (Plugin Check): output escaping and database table names. No change in features.

= 2.5.0 =
* AI readiness score on first open: robots.txt, "Discourage search engines", llms.txt, sitemap, schema, HTTPS and page content, each with its fix.
* Pages list: every published post, page and product against the AI checks, weakest first, with AI crawler reads and AI visits.
* AI share of traffic: cookieless visit counting (works with page caches) and which AI assistant sent each visit. Visits from AI answers on cached pages are now counted.
* Revenue from AI for WooCommerce stores, with what AI shoppers buy.
* Fix: two Connect buttons on one screen no longer make the first one expire.

= 2.4.0 =
* Plugin name: BotTrail (it connects to the AIORank service).
* Section bar at the top of the plugin screen (Overview, Buyer questions, AI visitors, Crawler access, llms.txt, Settings) with status at a glance.
* Clearer score trend: labelled axis, a dot per check with its score on hover.
* Buyer questions list the misses first, with a named/missed bar.
* AI visitors: monthly chart with 7-day, 30-day and AI-answer totals; crawler table on its own row; page bars.
* Dashboard widget shows the score trend and which AI assistants name you.

= 2.3.0 =
* Redesigned plugin screens: score, trend, buyer questions, share of AI mentions, top fixes, AI visitors by month and crawler, in AIORank's look.
* Redesigned dashboard widget.
* Any AIORank connection key works (including one pasted from Bot Monitor), and a refused key now says why.

= 2.2.0 =
* One-click fix for AI crawlers blocked by robots.txt (when WordPress serves robots.txt), with undo.
* Daily check that warns when an AI crawler becomes blocked; optional email to the site admin.
* "AI check" panel in the block editor.
* robots.txt check works when the site can't fetch its own URL.
* Fix: saving Advanced settings no longer clears the email registration.

= 2.1.0 =
* AI visitor history kept 12 months, with a month-by-month view.
* Optional email sign-up; tips and offers only if you tick the box.

= 2.0.0 =
* Free tools: AI visitor counts, robots.txt AI crawler check, llms.txt builder, dashboard widget.
* One-click connect to a free AIORank account.

= 1.0.0 =
* First release.
