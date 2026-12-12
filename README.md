# Witzleb Recipes (WordPress Plugin)

A lightweight WordPress plugin that adds a dedicated **Recipes** post type with a Jekyll-inspired 2-column layout and live portion scaling.

## Features

- **Custom Post Type (`recipe`) & Taxonomy (`recipe_category`)**: Keeps recipes (`/recipes/<slug>/`) cleanly separated from regular blog posts and categories.
- **Visual Admin Editor (No Markdown)**: Structured fields for servings, unit label, prep/cook times, grouped ingredients, and utensils, while using the native WordPress block editor for directions and step photos.
- **Live Portion Scaling**: Pure vanilla JS (`assets/servings.js`) that scales numeric and fractional (`1/2`, `1 1/2`) ingredient amounts live when readers change the servings input.
- **Theme-Independent Layout**: Scoped CSS (`assets/recipes.css`) with a responsive 2-column layout, SVG overview icons, red `»` ingredient markers, red square step badges, and print styles.

## Installation

1. Copy the `witzleb-recipes` folder into your WordPress `wp-content/plugins/` directory (or zip the folder and upload via **Plugins -> Add New -> Upload Plugin**).
2. Activate **Witzleb Recipes** in **WP Admin -> Plugins** (or via WP-CLI: `wp plugin activate witzleb-recipes`).
3. Create your first recipe under **Recipes -> Add New Recipe**.
