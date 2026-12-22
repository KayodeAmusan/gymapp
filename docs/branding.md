# Soho24 Gym · Branding guide

Sign in as the Super Administrator and open **Branding** in the navigation. One installation has one public gym identity shared by all branches. The configured branch name, currency, timezone and permissions remain independent.

1. **Identity** sets the gym name, logo, browser icon, sign-in photo, font, corner shape and background style. The default three-stripe symbol and Ember colours are placeholders. Upload a transparent PNG logo, a square icon and a landscape photo as needed. JPEG, WebP and PNG are accepted up to 3 MB and 3200 × 3200 pixels each. Uploads become public.
2. **Colours** offers five presets and seven individual colour controls. Use the picker or enter a six-digit hex code. The preview updates before saving. Text and links need a contrast ratio of at least 4.5 to 1 against page and panel backgrounds. Check uploaded artwork visually. Status badges retain standard success, warning and error colours.
3. **Content** changes the portal label, headline, sign-in and registration text, footer credit and receipt note. Use a line break to split the headline. Clear the footer to hide the default credit. If you set a website, its link uses the gym name when the footer is empty.
4. **Contact** sets public support email, telephone, address and HTTPS website. Enter only details intended for publication.
5. Choose **Save branding**. Other open sessions see changes after reloading. If another administrator saves first, reload before trying again. **Restore defaults** resets the design to Soho24 Gym and removes custom images. Keep the originals separately.

## Scope

The name appears on login screens, member cards, email and SMS messages. The SMS body includes the gym name and may use extra billable segments. The configured sender ID and email transport remain unchanged. The editor cannot change the collecting merchant or switch payment accounts. New receipts keep the gym name, accent, contact information and note from issuance. Earlier receipts keep their previous details.

The public endpoint /api/branding exposes the design and contact settings. It excludes members, account credentials and finance records. Enable PHP GD with WebP support, allow the expected upload size and back up storage/app/private/branding together with the database. For upgrades, keep the existing APP_KEY, deploy all built assets, migrate and refresh Laravel caches before opening the site.

## WordPress

[Install the companion theme](wordpress.md) and set the HTTPS portal URL. WordPress reads the public branding endpoint on a background schedule. Allow five minutes plus the next cron run for changes. The last successful result may be reused for up to a day. A portal cover image overrides the theme hero. The website keeps its own typography and red navigation styling. Review changes in both interfaces.

## Browser icons

Portal pages use the uploaded favicon or the bundled PNG. The theme prefers the portal favicon, then the WordPress Site Icon, then its bundled PNG. Allow for the branding refresh interval and browser icon caching. The portal also ships a multiresolution favicon.ico for clients that request it directly.
