# Furnora — Furniture Website Template

A responsive furniture storefront built with **Bootstrap 5**, vanilla JavaScript and a small **PHP** backend for the contact, newsletter and checkout forms. Includes the original Sass/SCSS source and full documentation.

## Premium features included

| Feature | Implementation |
| --- | --- |
| PHP and AJAX contact form | `php/contact.php` + `js/forms.js` (`#contactForm`) |
| Newsletter signup (all pages) | Same endpoint with `form_type=newsletter`, subscribers saved to `data/newsletter-subscribers.csv` |
| Working checkout | `#placeOrder` on `checkout.html` sends the localStorage cart and delivery details to the PHP endpoint |
| Sass/SCSS source files | `scss/style.scss` → compiled `css/style.css` |
| Documentation & demo files | `documentation.html` and this README |

## Requirements

- Any web server with **PHP 7.4+** (PHP 8 recommended) — Apache, Nginx, XAMPP, Laragon, or `php -S localhost:8000`
- Node.js + npm (only to recompile SCSS; not needed to run the site)

## Installation

1. Upload the whole folder to your PHP hosting (or run `php -S localhost:8000` inside it).
2. Copy `php/config.php` to `php/config.local.php`.
3. Set `recipient_email`, `from_email`, `from_name`.
4. Choose a mail transport:
   - `mail_method => 'mail'` uses PHP's `mail()` function (works on most shared hosts).
   - `mail_method => 'smtp'` uses the built-in SMTP client: set `smtp.host`, `port`, `encryption` (`tls`, `ssl` or `none`), `username`, `password`.
5. Make the `data/` folder writable by PHP (the `.htaccess` blocks direct web access to subscriber data).

Open `documentation.html` in a browser for the full guide.

## Form endpoint

`php/contact.php` accepts `POST` with `form_type`:

- `contact` — `name`, `email`, `subject`, `message`
- `newsletter` — `email`
- `order` — `first_name`, `last_name`, `email`, `phone`, `address`, `city`, `postcode`, `note`, `payment` (`card` / `mobile` / `cod`), `items` (JSON array of `{name, price, qty}`)

Protection: hidden honeypot field `website`, server-side validation, session rate limit (5 submissions / 300 s by default). AJAX requests (`X-Requested-With: XMLHttpRequest`) receive JSON; normal form posts redirect back with `?form=success|error`. Contact and newsletter forms work without JavaScript; checkout requires JavaScript because the cart is stored in `localStorage`.

## Checkout behaviour

The cart is stored in `localStorage` (`furnoraCart`). Placing an order validates the delivery fields, sends the order email to the site owner, clears the cart on success and shows the confirmation with the generated order number (`FRN-YYMMDD-XXXX`).

## SCSS

```bash
npx sass --no-source-map scss/style.scss css/style.css
```

## Licensing

Template designed by [HTML Codex](https://htmlcodex.com). See `LICENSE.txt` for usage terms. The footer credit link is kept for the free license; a paid **Credit Removal License** is available from HTML Codex if you wish to remove it.

Premium support for the original template is provided by HTML Codex via email. The PHP/AJAX form backend and SCSS documentation were added for this repository.
