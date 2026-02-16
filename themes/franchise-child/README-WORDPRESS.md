# Franchise Child Theme

A child theme of Twenty Twenty-Five for the franchise project. This theme handles **presentation** while the [Franchise Location Manager](../../plugins/franchise-location-manager/) plugin handles **data** (custom post type, meta fields, REST API, maps, and schema).

## Requirements

- WordPress 6.0+
- PHP 7.4+
- [Franchise Location Manager](../../plugins/franchise-location-manager/) plugin (active)
- Parent theme: Twenty Twenty-Five
- Node.js and NPM (for SASS compilation)

## How It Works

- The plugin registers the `franchise_location` custom post type, meta fields (`_flm_*`), REST API, `[location_map]` shortcode, and JSON-LD schema.
- This theme overrides the plugin's single location template (`single-franchise_location.php`) with a Bootstrap-styled layout that pulls dynamic data from the plugin via `FLM\Schema::get_location_meta()`.
- Navigation is managed via **Appearance > Menus** (Primary and Footer locations).
- Footer contact info is managed via **Appearance > Widgets** (Footer Contact area).

## Setup

1. Activate the parent theme (Twenty Twenty-Five) and then this child theme.
2. Activate the Franchise Location Manager plugin.
3. Create menus under **Appearance > Menus** and assign them to the Primary and Footer locations.
4. Add a widget to the Footer Contact area under **Appearance > Widgets**.
5. Create `franchise_location` posts and fill in the location details.

## SASS Compilation

```bash
# Install dependencies
npm install

# Development (one-time)
npm run sass

# Development (watch for changes)
npm run sass:watch

# Production (compressed)
npm run sass:production
```

## SASS File Structure

```
scss/
├── style.scss          # Main entry point (imports all partials)
├── _variables.scss     # Colors, typography, spacing variables
├── _mixins.scss        # Reusable SASS mixins
├── _base.scss          # Base styles and utilities
├── _header.scss        # Header component styles
├── _footer.scss        # Footer component styles
└── _location.scss      # Single location page styles
```

## Theme Files

| File | Purpose |
|------|---------|
| `style.css` | Compiled theme stylesheet (generated from SCSS) |
| `functions.php` | Theme setup, asset enqueuing, widget areas |
| `header.php` | Site header with dynamic navigation (`wp_nav_menu`) |
| `footer.php` | Site footer with menu, widget area, and copyright |
| `single-franchise_location.php` | Single location template (overrides plugin default) |
| `theme.json` | Block editor configuration |

## Customization

### Colors and Variables

Edit `scss/_variables.scss` and recompile:

```scss
$primary-color: #0d6efd;
$gray-100: #f8f9fa;
// ...
```

### Location Page Layout

The single location template uses a two-column Bootstrap grid:
- **Left (col-lg-8):** Leaflet map powered by the plugin
- **Right (col-lg-4):** Location details sidebar (address, phone, hours, services, directions)
- **Below:** About section with featured image and post content
