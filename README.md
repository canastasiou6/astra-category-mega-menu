# Category Mega Menu for Astra (beta)

A lightweight mega menu for WordPress sites running the **Astra** theme and **WooCommerce**. It replaces two top-level menu items with fast, accessible panels:

- **Shop panel:** every product category, three levels deep, read live from WooCommerce. Categories sit on the left; hovering one shows its subcategories on the right.
- **Brands panel:** logo tiles for the brand links under your "Brands" menu item, with product counts from WooCommerce Brands.

On desktop the panels open on hover. On phones and tablets the first tap opens a level and the second tap follows the link, so customers never land on a page by accident.

> **Status: beta (0.1.0-beta).** It runs in production on one WooCommerce store. Please test it on a staging site first and [open an issue](../../issues) if something breaks.

## Why

Astra Pro's mega menu needs every category added to the menu by hand and adds around 40 KB of inline CSS per page. This plugin builds the category panel automatically from WooCommerce, so new categories appear on their own, and it ships about 9 KB of CSS and 7 KB of JavaScript with no dependencies.

## Requirements

- WordPress 6.3 or later, PHP 7.4 or later
- Astra theme (free or Pro), using the header builder
- WooCommerce. The brands panel uses the `product_brand` taxonomy from WooCommerce Brands (built into WooCommerce 9.6 and later)

## Installation

1. Download this repository as a ZIP, or clone it into `wp-content/plugins/astra-category-mega-menu`.
2. Activate **Category Mega Menu for Astra** in Plugins.
3. Go to **Appearance → Category Mega Menu**. The plugin starts in **Preview** mode, so only pages opened with `?acmm` show the new menu.
4. In **Appearance → Menus**, make sure you have a top-level item linking to your shop page (e.g. `/shop/`) and, optionally, a top-level item linking to `/brand/` with each brand as a child item.
5. Check the preview, then set the mode to **Live**.

## Settings

| Setting | What it does |
| --- | --- |
| Mode | Off, Preview (`?acmm` pages only, never cached or indexed) or Live |
| Shop / Brands item link path | Which top-level menu items become panels, matched by their link (`shop`, `brand`) |
| Language prefixes | URL prefixes added by translation plugins (e.g. `en`) to ignore when matching links |
| Accent colour | Active and link colour |
| Panel width, Subcategory columns | Size and layout of the shop panel |
| Show product counts | Show or hide the numbers beside categories and brands |
| Remove Astra Pro's mega menu stylesheet | Drops Astra's mega menu CSS once these panels take over |
| Brand tile colours | One `slug=#hex` per line for the background behind each logo |
| Labels | Text for "All in", "All products", "All brands" and so on |
| Category cache | How long the category tree is cached. It also clears whenever a category or product changes |

You can also force the mode in `wp-config.php`:

```php
define( 'ACMM_MODE', 'off' ); // off | preview | live
```

Brand logos come from each brand's image in **Products → Brands**.

## Developer hooks

| Hook | Type | Use |
| --- | --- | --- |
| `acmm_default_settings` | filter | Change the default settings |
| `acmm_item_kind` | filter | Return `'shop'` or `'brands'` to turn any other top-level item into a panel |
| `acmm_tree` | filter | Change the category tree before it is cached |
| `acmm_brand_colours` | filter | Supply brand tile colours in code |
| `acmm_brand_info` | filter | Change the logo, colour or count for a brand tile |

CSS custom properties `--acmm-accent`, `--acmm-width` and `--acmm-cols` can be overridden in your theme.

## Roadmap

- Other themes besides Astra
- Category images in the shop panel
- Block editor (navigation block) support
- Translation files (`.pot`)

## Contributing

Issues and pull requests are welcome. Please describe your WordPress, WooCommerce and Astra versions when reporting a bug.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
