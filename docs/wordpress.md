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
