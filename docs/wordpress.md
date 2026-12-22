# WordPress setup

Install WordPress separately with its own database and database user. Use a current WordPress installation with the HTML Tag Processor available. Only the theme belongs in WordPress.

1. Copy [auracle-gym](../wordpress/auracle-gym) into the WordPress themes directory, or create a ZIP containing that folder and upload it under **Appearance → Themes**. Activate **Auracle Gym**.
2. Under **Appearance → Customize → Site Identity**, set the HTTPS portal URL to the origin, for example `https://members.example.org`. Leave off the registration path.
3. With WP-CLI in the WordPress installation, run `wp auracle pages` to create missing drafts, or create the pages below manually. Publish the reviewed pages and set Home as the static front page under **Settings → Reading**. Use post-name permalinks and save them.
4. Set the public support email, website and other details in the portal's [branding editor](branding.md). Verify the branding endpoint from the WordPress server. WordPress cron must run for the background refresh.
5. Replace the illustrative schedule, photography and service descriptions with approved material before launch. The home layout and schedule are in [index.php](../wordpress/auracle-gym/index.php). The inner pages use WordPress content.

| Slug | Purpose |
| --- | --- |
| `home` | Static front page with the theme's hero, schedule, gallery and calls to action |
| `about` | Gym story and facilities |
| `membership-packages` | Public plan summaries and prices |
| `services` | Services and member benefits |
| `contact` | Address, opening times and contact options |
| `faqs` | Questions about membership and check-in |
| `register` | Registration redirect |
| `member-login` | Member sign-in redirect |

For buttons inside page content, use links to `/register/` and `/member-login/`. The theme renders them as absolute portal links. WordPress generates other internal links from its configured URL. Preview a domain move using [the migration checklist](deployment.md#changing-domains).

The portal owns membership and financial records. Public branding comes from `GET /api/branding`. Its cached response can remain visible for five minutes plus the next cron run. The theme can fall back to the previous response for a day. Clear any separate page cache when testing updates.

## Live prices

Replace the old rate cards on `membership-packages` with one Shortcode block containing `[auracle_prices]`. Publish and exclude the page from WordPress and CDN page caches. The theme fetches the configured portal's `/api/prices` on each render. The request allows four seconds and follows no redirects. If it fails or returns no rates, visitors see a reception link.

The feed publishes positive branch 1 rates for enabled or enquiry-only plans. Prices use minor units (100 kobo per naira). Archive a plan to remove it from the feed. Corporate and extra-child examples are for enquiries. Do not collect child details through the adult registration flow.

To verify, compare the public page with the feed after a demo price edit. If the feed is correct but the page is stale, check the shortcode, page cache, HTTPS origin and outbound connectivity from WordPress. Branding refreshes separately on cron.

## Live chat

The theme adds a **Live chat** link through `wp_footer` when **Appearance → Customize → Site Identity → HTTPS portal URL** contains a valid HTTPS origin. After changing domains, update this setting, clear the WordPress page cache and open the link in a private browser. Confirm it opens the new portal’s `/chat` page without a login prompt. If the link is missing, check the active theme, URL and footer hook.

Visitor messages go directly to the portal. WordPress needs no chat credentials or access to the portal database. The existing email enquiry form remains separate. See [support setup and role checks](../README.md#support-and-audit).
