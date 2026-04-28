# Promo Page Slider

Beautiful vertical promotional banner sliders (1080×1350 portrait format) linked to WooCommerce product grids, with role-based visibility and an easy setup wizard. Embed anywhere with `[promo_slider id="X"]`.

## Features

- **Portrait Banner Sliders** — Optimised for 1080×1350 promotional images with smooth vertical slide transitions
- **Linked Product Grid** — Each slider instance connects to a WooCommerce product grid displayed below or beside the banner
- **Role-Based Visibility** — Show sliders only to specific WordPress user roles or hide from guests
- **Setup Wizard** — Step-by-step wizard for configuring new slider instances without touching code
- **Multiple Slider Instances** — Create and manage multiple independent sliders for different promotions
- **Shortcode Embedding** — Place any slider on any page, post, or widget with `[promo_slider id="X"]`
- **Admin Panel** — Full management interface with drag-and-drop slide ordering, image uploads, and link configuration

## Requirements

- WordPress 5.8+
- PHP 7.4+
- WooCommerce 6.0+

## Installation

1. Upload the `promo-page-slider` folder to `/wp-content/plugins/`
2. Activate via **Plugins → Installed Plugins**

## Plugin Structure

```
promo-page-slider/
├── admin/
│   ├── css/pps-admin.css     — Admin panel styles
│   └── js/pps-admin.js       — Admin interactions and drag-drop ordering
├── includes/                 — Core plugin classes
├── public/                   — Front-end assets
└── promo-page-slider.php     — Plugin bootstrap
```

## Usage

### Creating a Slider
1. Go to **Promo Sliders → Add New** in the WordPress admin
2. Follow the setup wizard to configure:
   - Banner images (recommended: 1080×1350 px)
   - Linked product category or product IDs
   - Role visibility settings
   - Slide transition speed
3. Click **Save** and copy the shortcode

### Embedding a Slider
```
[promo_slider id="X"]
```
Replace `X` with the slider's post ID. Place the shortcode on any page, post, or page builder block.

## Slide Configuration

| Option | Description |
|--------|-------------|
| Image | Banner image (1080×1350 recommended) |
| Link | URL the banner links to on click |
| Caption | Optional overlay text on the slide |
| Visible Roles | Which user roles see this slide |

## Author

Domonique Dantu
