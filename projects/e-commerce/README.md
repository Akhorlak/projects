# WishCraft: redesigned e-commerce store

A redesign of the birthday-card store at `https://digital.akhorlak.com/e-commerce/`.
PHP 7.4+ / 8.x, MySQL or MariaDB, vanilla JavaScript, hand-written CSS. No frameworks, no build step,
no external fonts, CDNs or API keys.

> **Demo store.** Checkout is a simulation: no payments, no card details, nothing is shipped.

---

## 1. What changed from the original

The original `index.php` was a single page: Bootstrap from a CDN, three category cards, a cart panel and
a login pop-up driven by `https://akhorlak.com/css/script.js`, with no server-side code behind login, cart
or checkout. That external script and the shared `styles.css` / `style.css` were not available to inspect,
so this project **does not depend on them** and replaces them. Nothing on your main site is touched.

Kept: PHP pages, the WishCraft name and the birthday-card niche, the three original categories (plus two new ones).
Replaced: Bootstrap CDN with a small custom stylesheet; hot-linked Google/third-party images with local files.

## 2. Folder contents

```
index.php  shop.php  product.php  cart.php  cart_action.php  checkout.php
order-confirmation.php  order.php  register.php  login.php  logout.php  account.php
about.php  contact.php  subscribe.php  .htaccess
includes/    bootstrap.php, header.php, footer.php, products_data.php, config.example.php, .htaccess
assets/css/  style.css
assets/js/   app.js
assets/img/  logo.svg, logo-mark.svg, favicon.svg, hero.svg, categories/*.svg, products/*.svg (16)
database/    schema.sql
```

## 3. Install (upload to /e-commerce/)

1. Extract the ZIP. Open the `wishcraft-ecommerce` folder.
2. **Create a MySQL database + user** in your hosting control panel.
3. In phpMyAdmin, select that (empty) database, choose **Import**, and import `database/schema.sql`.
4. Copy `includes/config.example.php` to `includes/config.php` and fill in your database host, name, user and
   password. Keep `config.php` private; it is never part of this ZIP.
5. Upload **the contents** of the `wishcraft-ecommerce` folder (not the folder itself) into your `/e-commerce/`
   directory (back up the old `index.php` first). The `database/` folder and `README.md` do not need uploading.
6. Visit `https://digital.akhorlak.com/e-commerce/`.

All links and assets are generated relative to the folder the site runs in, so the same files also work in
the web root or any other sub-directory.

If you open a page that needs the database before step 4, you will see a friendly setup message instead of an error.
Browsing the catalogue and using the cart work without the database; register, login, checkout, account,
contact and newsletter need it.

## 4. Features

- **Home:** hero, categories, featured, new arrivals, best sellers, promo band, testimonials, newsletter.
- **Catalogue:** 16 cards in 5 categories; search, category filter, price/name/newest sorting; product pages with
  stock status, quantity picker and related cards.
- **Cart:** add, change quantity, remove, empty; live item count; totals with flat delivery fee (free over a threshold);
  kept in the PHP session.
- **Accounts:** registration (server-side validation, duplicate-email prevention, `password_hash`), login, logout,
  protected account page with order history, change name and password.
- **Demo checkout:** delivery form, order summary, order saved to the database, confirmation page. Guests can check out;
  logged-in orders appear in the account.
- **Extras:** contact form and newsletter sign-up (both saved to the database), About page, responsive layout, mobile menu.

## 5. Security notes

Passwords hashed with `password_hash()`; PDO prepared statements everywhere; output escaped; CSRF token on every
POST form; session cookie is HttpOnly, SameSite=Lax, Secure on HTTPS; session ID regenerated at login; open
redirects blocked; PHP errors are logged, never displayed; `includes/` blocked from the web by `.htaccess`.
Login attempts are throttled per browser session (a simple measure, not a substitute for server-level protection).
Order totals are recalculated on the server from the catalogue; browser-sent prices are never trusted.

## 6. Customising

- **Products / prices / stock:** edit `includes/products_data.php`. Stock is display-and-limit only (it caps the
  quantity per order); it is not decremented when an order is placed because the catalogue is a file, not a table.
- **Currency and delivery fees:** `includes/config.php` (`currency_symbol`, `shipping_flat`, `free_shipping_over`).
- **Images:** the product, category and hero images are **original SVG illustrations created for this project,
  not photographs**, so there are no licensing concerns. To use photos, drop JPG/PNG/WebP files into
  `assets/img/products/` and change the `'image'` path for that product.
- **Colours:** CSS variables at the top of `assets/css/style.css`.

## 7. Testing status (please read)

Checked while building: the front-end layout, images, navigation menu and quantity stepper were exercised in a
headless browser at desktop, tablet and phone widths (no horizontal overflow, no broken images); the JavaScript passes a
syntax check; PHP files passed a structural bracket check.

**Not run:** the PHP code and SQL were written without access to PHP or MySQL, so they have **not been executed**.
Registration, login, cart actions, checkout, account pages and every database query still need a first run on your
hosting. Please walk through: register, log out, log in, add to cart, change quantity, checkout, view the
order in My account, contact form, newsletter. If anything errors, check the PHP error log and send me the message.
