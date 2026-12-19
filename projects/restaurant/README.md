# keoraEats (work in progress)
## Local setup (XAMPP / any PHP 8+ + MySQL)
1. Copy this folder to `htdocs/keoraeats`.
2. Import `database/install.sql` (phpMyAdmin or `mysql < database/install.sql`).
3. Copy `.env.example` to `.env`; set DB credentials (DB_NAME must match the database in install.sql, default `keoraeats`), currency, tax, delivery fee. APP_URL can stay empty for local XAMPP.
4. Create the first admin: `php database/create-admin.php`.
5. Open `APP_URL`.
## Status
Built: schema, config, security helpers, server-side cart pricing, header/footer/product card, home, menu (filter/search/sort/pagination), search, product details (options, gallery, tabs), cart (qty, remove, promo code), responsive CSS.
Also built (untested): login (rate-limited), register, forgot/reset password, logout, account (orders, profile, addresses). Also built (untested): checkout (server-side totals, transactional order creation, cash on delivery only), order confirmation. Online card/PayPal payment is NOT integrated (see PAYMENT INTEGRATION POINT in actions/process-checkout.php). Also built (untested): About, Contact (server-validated, saved to contact_messages, honeypot + rate limit), sitemap.php, robots.txt. Admin (untested): dashboard, orders + status/payment updates, product add/edit/deactivate with validated image upload, categories, customers, messages, delivery fee/tax settings. Per-area delivery fees, order emails, online payment and favourites are NOT built.
Not tested: no PHP/MySQL runtime was available when this was written; nothing has been executed.
Contact details, currency and payment provider are placeholders — set them in `.env`. Images in `assets/images` were cropped from your reference screenshots (lower resolution); replace with originals using the same filenames.

## Review notes (static checks only)
- Bracket balance and JS syntax checked automatically; PHP was never executed, so run through these first: register → login → add to cart → checkout (COD) → confirmation → account order → admin order update.
- Not verified at any screen width and not compared pixel-by-pixel to the reference images.
- Hosting: point the web root at this folder; `.htaccess` files deny direct access to includes/, database/, storage/ and .env (Apache). On nginx add equivalent deny rules.
