<?php
/**
 * Plugin Name: Witzleb Recipes
 * Description: Custom Recipe post type, visual editor fields, Jekyll-style 2-column recipe layout, and live portion scaling.
 * Version: 1.1.1
 * Author: Hanno Witzleb
 * Text Domain: witzleb-recipes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WITZLEB_RECIPES_VERSION', '1.1.1' );
define( 'WITZLEB_RECIPES_URL', plugin_dir_url( __FILE__ ) );

/**
 * 1. Register Custom Post Type "recipe" and Taxonomy "recipe_category".
 */
function witzleb_register_recipe_post_type() {
	register_taxonomy(
		'recipe_category',
		'recipe',
		array(
			'labels'            => array(
				'name'          => 'Recipe Categories',
				'singular_name' => 'Recipe Category',
				'menu_name'     => 'Categories',
				'all_items'     => 'All Recipe Categories',
				'edit_item'     => 'Edit Recipe Category',
				'add_new_item'  => 'Add New Recipe Category',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'recipe-category' ),
		)
	);

	register_post_type(
		'recipe',
		array(
			'labels'        => array(
				'name'               => 'Recipes',
				'singular_name'      => 'Recipe',
				'menu_name'          => 'Recipes',
				'add_new'            => 'Add New Recipe',
				'add_new_item'       => 'Add New Recipe',
				'edit_item'          => 'Edit Recipe',
				'new_item'           => 'New Recipe',
				'view_item'          => 'View Recipe',
				'search_items'       => 'Search Recipes',
				'not_found'          => 'No recipes found.',
				'not_found_in_trash' => 'No recipes found in Trash.',
			),
			'public'        => true,
			'has_archive'   => false,
			'rewrite'       => array( 'slug' => 'recipes' ),
			'menu_icon'     => 'dashicons-carrot',
			'menu_position' => 5,
			'show_in_rest'  => true,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'comments' ),
			'taxonomies'    => array( 'recipe_category' ),
		)
	);
}
add_action( 'init', 'witzleb_register_recipe_post_type' );

/**
 * Flush rewrite rules on plugin activation/deactivation so /recipes/ works immediately.
 */
function witzleb_recipes_activate() {
	witzleb_register_recipe_post_type();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'witzleb_recipes_activate' );

function witzleb_recipes_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'witzleb_recipes_deactivate' );

/**
 * 2. Enqueue Frontend & Admin Assets.
 */
function witzleb_recipes_enqueue_frontend() {
	if ( is_singular( 'recipe' ) ) {
		wp_enqueue_style(
			'witzleb-recipes-style',
			WITZLEB_RECIPES_URL . 'assets/recipes.css',
			array(),
			WITZLEB_RECIPES_VERSION
		);
		wp_enqueue_script(
			'witzleb-recipes-servings',
			WITZLEB_RECIPES_URL . 'assets/servings.js',
			array(),
			WITZLEB_RECIPES_VERSION,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'witzleb_recipes_enqueue_frontend' );

function witzleb_recipes_enqueue_admin( $hook ) {
	global $post_type;
	if ( ( 'post.php' === $hook || 'post-new.php' === $hook ) && 'recipe' === $post_type ) {
		wp_enqueue_style(
			'witzleb-recipes-admin-style',
			WITZLEB_RECIPES_URL . 'assets/admin.css',
			array(),
			WITZLEB_RECIPES_VERSION
		);
		wp_enqueue_script(
			'witzleb-recipes-admin-script',
			WITZLEB_RECIPES_URL . 'assets/admin.js',
			array(),
			WITZLEB_RECIPES_VERSION,
			true
		);
	}
}
add_action( 'admin_enqueue_scripts', 'witzleb_recipes_enqueue_admin' );

/**
 * 3. Admin Meta Box for Recipe Details (No Markdown Needed).
 */
function witzleb_recipes_add_meta_box() {
	add_meta_box(
		'witzleb_recipe_details',
		'Recipe Details (Overview, Ingredients & Utensils)',
		'witzleb_recipes_render_meta_box',
		'recipe',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'witzleb_recipes_add_meta_box' );

function witzleb_recipes_render_meta_box( $post ) {
	wp_nonce_field( 'witzleb_save_recipe_meta', 'witzleb_recipe_nonce' );

	$servings      = get_post_meta( $post->ID, '_witzleb_servings', true );
	$servings_name = get_post_meta( $post->ID, '_witzleb_servings_name', true );
	$prep          = get_post_meta( $post->ID, '_witzleb_prep', true );
	$cook          = get_post_meta( $post->ID, '_witzleb_cook', true );
	$intro         = get_post_meta( $post->ID, '_witzleb_intro', true );
	$utensils      = get_post_meta( $post->ID, '_witzleb_utensils', true );
	$ingredients   = get_post_meta( $post->ID, '_witzleb_ingredients', true );

	if ( '' === $servings ) {
		$servings = '4';
	}
	if ( '' === $servings_name ) {
		$servings_name = 'Portionen';
	}

	$groups = json_decode( (string) $ingredients, true );
	if ( ! is_array( $groups ) || empty( $groups ) ) {
		$groups = array(
			array(
				'title' => '',
				'items' => array(
					array( 'amount' => '', 'name' => '' ),
				),
			),
		);
	}
	?>
	<div class="witzleb-admin-box">
		<p class="description">
			<strong>Tip:</strong> Write the <em>Zubereitung (Directions)</em> and add step photos in the main WordPress editor above. Use the fields below for the recipe overview bar, ingredients (auto-scaled by portions), and utensils.
		</p>

		<div class="witzleb-grid-4">
			<div>
				<label for="witzleb_servings"><strong>Servings (Number)</strong></label>
				<input type="number" id="witzleb_servings" name="witzleb_servings" min="1" step="1" value="<?php echo esc_attr( $servings ); ?>" class="widefat">
			</div>
			<div>
				<label for="witzleb_servings_name"><strong>Servings Unit</strong></label>
				<input type="text" id="witzleb_servings_name" name="witzleb_servings_name" value="<?php echo esc_attr( $servings_name ); ?>" placeholder="e.g. Portionen, Kekse, Kuchen" class="widefat">
			</div>
			<div>
				<label for="witzleb_prep"><strong>Prep Time</strong></label>
				<input type="text" id="witzleb_prep" name="witzleb_prep" value="<?php echo esc_attr( $prep ); ?>" placeholder="e.g. 30 Minuten" class="widefat">
			</div>
			<div>
				<label for="witzleb_cook"><strong>Cook / Bake Time</strong></label>
				<input type="text" id="witzleb_cook" name="witzleb_cook" value="<?php echo esc_attr( $cook ); ?>" placeholder="e.g. 2x 16 Minuten" class="widefat">
			</div>
		</div>

		<div class="witzleb-field">
			<label for="witzleb_intro"><strong>Short Intro (optional — shown above the recipe bar)</strong></label>
			<textarea id="witzleb_intro" name="witzleb_intro" rows="2" class="widefat" placeholder="Short description or source link..."><?php echo esc_textarea( $intro ); ?></textarea>
		</div>

		<div class="witzleb-field">
			<label><strong>Zutaten (Ingredients)</strong></label>
			<p class="description">Put the numeric amount (e.g. <code>200</code>, <code>1/2</code>, or leave empty for items like <em>Salz und Pfeffer</em>) in the left box so the portion calculator scales it automatically. Wrap helper notes in <code>&lt;em&gt;[1 TL ~ 5g]&lt;/em&gt;</code> if desired.</p>

			<div id="witzleb-ingredient-groups" data-groups="<?php echo esc_attr( wp_json_encode( $groups ) ); ?>"></div>

			<p>
				<button type="button" class="button" id="witzleb-add-group">+ Add Ingredient Group</button>
			</p>
			<input type="hidden" id="witzleb_ingredients_json" name="witzleb_ingredients_json" value="<?php echo esc_attr( wp_json_encode( $groups ) ); ?>">
		</div>

		<div class="witzleb-field">
			<label for="witzleb_utensils"><strong>Utensilien (optional — one per line)</strong></label>
			<textarea id="witzleb_utensils" name="witzleb_utensils" rows="4" class="widefat" placeholder="Backofen&#10;Backblech&#10;große Schüssel"><?php echo esc_textarea( $utensils ); ?></textarea>
		</div>
	</div>
	<?php
}

function witzleb_recipes_save_meta( $post_id ) {
	if ( ! isset( $_POST['witzleb_recipe_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['witzleb_recipe_nonce'] ) ), 'witzleb_save_recipe_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['witzleb_servings'] ) ) {
		update_post_meta( $post_id, '_witzleb_servings', max( 1, intval( $_POST['witzleb_servings'] ) ) );
	}
	if ( isset( $_POST['witzleb_servings_name'] ) ) {
		update_post_meta( $post_id, '_witzleb_servings_name', sanitize_text_field( wp_unslash( $_POST['witzleb_servings_name'] ) ) );
	}
	if ( isset( $_POST['witzleb_prep'] ) ) {
		update_post_meta( $post_id, '_witzleb_prep', sanitize_text_field( wp_unslash( $_POST['witzleb_prep'] ) ) );
	}
	if ( isset( $_POST['witzleb_cook'] ) ) {
		update_post_meta( $post_id, '_witzleb_cook', sanitize_text_field( wp_unslash( $_POST['witzleb_cook'] ) ) );
	}
	if ( isset( $_POST['witzleb_intro'] ) ) {
		update_post_meta( $post_id, '_witzleb_intro', wp_kses_post( wp_unslash( $_POST['witzleb_intro'] ) ) );
	}
	if ( isset( $_POST['witzleb_utensils'] ) ) {
		update_post_meta( $post_id, '_witzleb_utensils', sanitize_textarea_field( wp_unslash( $_POST['witzleb_utensils'] ) ) );
	}
	if ( isset( $_POST['witzleb_ingredients_json'] ) ) {
		$raw    = wp_unslash( $_POST['witzleb_ingredients_json'] );
		$groups = json_decode( $raw, true );
		$clean  = array();
		if ( is_array( $groups ) ) {
			foreach ( $groups as $group ) {
				$title = isset( $group['title'] ) ? sanitize_text_field( $group['title'] ) : '';
				$items = array();
				if ( isset( $group['items'] ) && is_array( $group['items'] ) ) {
					foreach ( $group['items'] as $item ) {
						$amount = isset( $item['amount'] ) ? sanitize_text_field( $item['amount'] ) : '';
						$name   = isset( $item['name'] ) ? wp_kses( $item['name'], array( 'em' => array(), 'strong' => array(), 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) ) : '';
						if ( '' !== $amount || '' !== $name ) {
							$items[] = array(
								'amount' => $amount,
								'name'   => $name,
							);
						}
					}
				}
				if ( ! empty( $items ) ) {
					$clean[] = array(
						'title' => $title,
						'items' => $items,
					);
				}
			}
		}
		update_post_meta( $post_id, '_witzleb_ingredients', wp_json_encode( $clean, JSON_UNESCAPED_UNICODE ) );
	}
}
add_action( 'save_post_recipe', 'witzleb_recipes_save_meta' );

/**
 * 4. Render the Jekyll-Style Recipe Layout Automatically on Single Recipe Pages.
 */
function witzleb_recipes_render_content( $content ) {
	if ( ! is_singular( 'recipe' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$post_id       = get_the_ID();
	$servings      = get_post_meta( $post_id, '_witzleb_servings', true );
	$servings_name = get_post_meta( $post_id, '_witzleb_servings_name', true );
	$prep          = get_post_meta( $post_id, '_witzleb_prep', true );
	$cook          = get_post_meta( $post_id, '_witzleb_cook', true );
	$intro         = get_post_meta( $post_id, '_witzleb_intro', true );
	$utensils_raw  = get_post_meta( $post_id, '_witzleb_utensils', true );
	$groups        = json_decode( (string) get_post_meta( $post_id, '_witzleb_ingredients', true ), true );

	if ( '' === $servings ) {
		$servings = '1';
	}
	if ( '' === $servings_name ) {
		$servings_name = 'Portionen';
	}

	$utensils = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $utensils_raw ) ) );

	ob_start();
	?>
	<div class="witzleb-recipe">
		<div class="take-me">
			<a class="witzleb-button" href="#recipe">Direkt zum Rezept</a>
		</div>

		<?php if ( ! empty( $intro ) ) : ?>
			<div class="recipe-body">
				<?php echo wpautop( wp_kses_post( $intro ) ); ?>
			</div>
		<?php endif; ?>

		<ul id="recipe" class="recipe-overview">
			<li title="Portionen">
				<svg height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
					<path d="M0 0h24v24H0V0z" fill="none"></path>
					<path d="M11 2v20c-5.07-.5-9-4.79-9-10s3.93-9.5 9-10zm2.03 0v8.99H22c-.47-4.74-4.24-8.52-8.97-8.99zm0 11.01V22c4.74-.47 8.5-4.25 8.97-8.99h-8.97z"></path>
				</svg>
				<span>
					<input id="servings_number" type="number" min="1" value="<?php echo esc_attr( $servings ); ?>">
					<label for="servings_number"><?php echo esc_html( $servings_name ); ?></label>
				</span>
			</li>

			<?php if ( ! empty( $prep ) ) : ?>
				<li title="Vorbereitungszeit">
					<svg height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
						<path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8z"></path>
						<path d="M0 0h24v24H0z" fill="none"></path>
						<path d="M12.5 7H11v6l5.25 3.15.75-1.23-4.5-2.67z"></path>
					</svg>
					<span><?php echo esc_html( $prep ); ?></span>
				</li>
			<?php endif; ?>

			<?php if ( ! empty( $cook ) ) : ?>
				<li title="Back-/Kochzeit">
					<svg height="24" viewBox="0 0 25 25" width="24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
						<path d="M1.296,21.654c0-6.055,0-12.108,0-18.163c0.127-0.257,0.34-0.336,0.616-0.335c7.158,0.002,14.316,0.002,21.471,0 C23.66,3.155,23.873,3.234,24,3.491c0,6.055,0,12.108,0,18.163c-0.112,0.257-0.309,0.345-0.586,0.345 c-7.177-0.006-14.354-0.006-21.531,0C1.605,21.999,1.408,21.911,1.296,21.654z M12.629,20.128c2.977,0,5.953,0,8.931,0 c0.429,0,0.55-0.122,0.55-0.551c0-3.866,0-7.732,0-11.598c0-0.415-0.129-0.543-0.542-0.543c-5.945,0-11.893,0-17.839,0 c-0.412,0-0.54,0.128-0.54,0.543c0,3.021,0,6.041,0,9.062c0,0.87-0.006,1.74,0.007,2.611c0.002,0.128,0.06,0.298,0.154,0.377 c0.097,0.079,0.268,0.095,0.407,0.095C6.714,20.129,9.672,20.128,12.629,20.128z"></path>
						<path d="M12.646,9.926c-2.112,0-4.225,0-6.336-0.002c-0.333,0-0.505-0.119-0.504-0.352 C5.808,9.346,5.986,9.22,6.314,9.22c4.225,0,8.449,0,12.672,0c0.014,0,0.025,0,0.038,0c0.294,0.006,0.469,0.14,0.467,0.358 c-0.002,0.221-0.171,0.346-0.472,0.346C16.895,9.926,14.771,9.926,12.646,9.926z"></path>
					</svg>
					<span><?php echo esc_html( $cook ); ?></span>
				</li>
			<?php endif; ?>
		</ul>

		<div class="recipe-contents">
			<div class="ingredients">
				<h2>Zutaten</h2>
				<?php if ( is_array( $groups ) ) : ?>
					<?php foreach ( $groups as $group ) : ?>
						<?php if ( ! empty( $group['title'] ) ) : ?>
							<p class="ingredient-group-title"><strong><?php echo esc_html( $group['title'] ); ?></strong></p>
						<?php endif; ?>
						<?php if ( ! empty( $group['items'] ) && is_array( $group['items'] ) ) : ?>
							<table class="ingredients-table">
								<tbody>
									<?php foreach ( $group['items'] as $item ) : ?>
										<tr>
											<td class="ingredient-amount"><?php echo esc_html( isset( $item['amount'] ) ? $item['amount'] : '' ); ?></td>
											<td class="ingredient-name"><?php echo wp_kses( isset( $item['name'] ) ? $item['name'] : '', array( 'em' => array(), 'strong' => array(), 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>

				<?php if ( ! empty( $utensils ) ) : ?>
					<h2>Utensilien</h2>
					<ul class="utensils-list">
						<?php foreach ( $utensils as $utensil ) : ?>
							<li><?php echo esc_html( $utensil ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="directions">
				<h2>Zubereitung</h2>
				<?php echo $content; ?>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_filter( 'the_content', 'witzleb_recipes_render_content', 20 );

/**
 * 5. Shortcode [witzleb_recipes] — Categorized Recipe Card Grid (Preview Image + Title + Intro).
 *
 * Usage:
 *   [witzleb_recipes]
 *   [witzleb_recipes category="kuchen"]
 *   [witzleb_recipes show_nav="false"]
 */
function witzleb_recipes_index_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'category' => '',
			'show_nav' => 'true',
		),
		$atts,
		'witzleb_recipes'
	);

	wp_enqueue_style(
		'witzleb-recipes-style',
		WITZLEB_RECIPES_URL . 'assets/recipes.css',
		array(),
		WITZLEB_RECIPES_VERSION
	);

	$term_args = array(
		'taxonomy'   => 'recipe_category',
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	);
	if ( ! empty( $atts['category'] ) ) {
		$term_args['slug'] = sanitize_title( $atts['category'] );
	}

	$terms = get_terms( $term_args );
	if ( is_wp_error( $terms ) ) {
		$terms = array();
	}

	$sections = array();

	foreach ( $terms as $term ) {
		$posts = get_posts(
			array(
				'post_type'      => 'recipe',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'tax_query'      => array(
					array(
						'taxonomy' => 'recipe_category',
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				),
			)
		);
		if ( ! empty( $posts ) ) {
			$sections[] = array(
				'slug'  => $term->slug,
				'name'  => $term->name,
				'posts' => $posts,
			);
		}
	}

	// Include uncategorized recipes when showing all categories
	if ( empty( $atts['category'] ) ) {
		$uncategorized = get_posts(
			array(
				'post_type'      => 'recipe',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'tax_query'      => array(
					array(
						'taxonomy' => 'recipe_category',
						'operator' => 'NOT EXISTS',
					),
				),
			)
		);
		if ( ! empty( $uncategorized ) ) {
			$sections[] = array(
				'slug'  => 'allgemein',
				'name'  => 'Allgemein',
				'posts' => $uncategorized,
			);
		}
	}

	if ( empty( $sections ) ) {
		return '<p>Noch keine Rezepte vorhanden.</p>';
	}

	$show_nav = filter_var( $atts['show_nav'], FILTER_VALIDATE_BOOLEAN ) && count( $sections ) > 1;

	ob_start();
	?>
	<div class="witzleb-recipe-index">
		<?php if ( $show_nav ) : ?>
			<ul class="witzleb-category-nav" aria-label="Rezept-Kategorien">
				<?php foreach ( $sections as $section ) : ?>
					<li>
						<a href="#rezept-kategorie-<?php echo esc_attr( $section['slug'] ); ?>">
							<?php echo esc_html( $section['name'] ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php foreach ( $sections as $section ) : ?>
			<section class="witzleb-category-section">
				<h2 id="rezept-kategorie-<?php echo esc_attr( $section['slug'] ); ?>" class="witzleb-category-heading">
					<?php echo esc_html( $section['name'] ); ?>
				</h2>
				<div class="witzleb-recipe-grid">
					<?php foreach ( $section['posts'] as $recipe_post ) : ?>
						<?php
						$post_id = $recipe_post->ID;
						$intro   = get_post_meta( $post_id, '_witzleb_intro', true );
						$preview = trim( wp_strip_all_tags( (string) $intro ) );
						if ( '' === $preview && ! empty( $recipe_post->post_excerpt ) ) {
							$preview = trim( wp_strip_all_tags( $recipe_post->post_excerpt ) );
						}
						?>
						<a class="witzleb-recipe-card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
							<div class="witzleb-recipe-card-thumb">
								<?php if ( has_post_thumbnail( $post_id ) ) : ?>
									<?php echo get_the_post_thumbnail( $post_id, 'medium_large', array( 'loading' => 'lazy' ) ); ?>
								<?php else : ?>
									<div class="witzleb-recipe-card-placeholder">Kein Bild</div>
								<?php endif; ?>
							</div>
							<div class="witzleb-recipe-card-body">
								<h3 class="witzleb-recipe-card-title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
								<?php if ( '' !== $preview ) : ?>
									<p class="witzleb-recipe-card-excerpt"><?php echo esc_html( $preview ); ?></p>
								<?php endif; ?>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'witzleb_recipes', 'witzleb_recipes_index_shortcode' );
