# Plandalf for HumHub

Add a Buy button to open a Checkout, an inline Checkout to take payment on the page or a Deadline timer to show time remaining. Sellers need a Plandalf account. Free for your first $2k in sales.

Setup guide with screenshots: https://plandalf.com/docs/websites/humhub

Visitors load https://<host>/js/plandalf-sdk.js asynchronously once when an element appears, or throughout the site with Load on every page. The script can fetch Checkout and timer data. No API key or server calls to Plandalf. Remove other SDK tags. For restrictive policies see https://plandalf.com/docs/help/troubleshooting#csp.

## Options

Enter a Checkout link (last path segment) or slug in `link`. Enter a Timer slug in `timer` for a Deadline timer or to apply one to a button. Deadline timers need your shop's own Plandalf host. Use admin.plandalf.dev (default) or a subdomain of plandalf.dev.

- Button text (label) defaults to Buy now. CSS class (class) defaults to btn btn-primary.
- Opens as (frame) modal Centred box, slideout Panel from the side, bottom Sheet from the bottom, fullscreen Full screen.
- Shows as (timer frame) inline In the page, bar Floating bar, banner Strip at the top of the page.
- Checkout size (size) standard, compact, wide, fullscreen.
- Alignment (align) left, center, right.
- Mode (mode) leave out for the site default (initially live), live or test. Add your site's address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account. Without both the checkout is live even when you choose Test.

## Installation and placement

Extract [1.0.0](https://github.com/plandalf/humhub-plandalf/releases/download/v1.0.0/plandalf-1.0.0.zip) into protected/modules. Check for protected/modules/plandalf/module.json. In Administration > Modules enable Plandalf and select Configure as a system administrator.

1. Choose Element type in one of three placements. Enter the Checkout link or Timer slug and set Button text if applicable. Choose the display options for that type.
2. In Pages, type dashboard, or open a space and paste its address. The module saves a space as its number, such as space:12. Separate pages with commas. Choose Above the feed for mobile visibility. The default theme hides the Sidebar on small screens. Guest access depends on the network and space permissions.
3. Review Site settings and save. Check the chosen dashboard or space feed in a new session. Off removes a placement. The module registers the script through HumHub's view and extends the page's checkout resource policy. With stricter proxy policies or partial navigation, configure the site policy using the CSP guide above.

Disable the module before deleting its directory. Disabling removes its settings. HumHub disables a module in its job queue, so the elements stay until cron has run.

Run php84 test.php. PHP 8.4.19 unit tests and offline tests using classes from HumHub 1.19.6 covered rendering, controls, the non-admin guard and SDK registration. Also tested on a HumHub 1.19.6 site with MariaDB 11.4 in Chrome at 1280 and 390 pixels: settings, feed and sidebar placement, guest visits, moving between pages and disabling. No test payment was made. AGPL-3.0-only.
