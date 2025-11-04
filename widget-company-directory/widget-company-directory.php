<?php
/**
 * Plugin Name: Widget Company Block
 * Plugin URI: https://github.com/yourusername/widget-company-directory
 * Description: A WordPress plugin take home assessment block for managing widget companies and creating curated recommended lists.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: widget-company-directory
 * Domain Path: /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Currently plugin version.
 */
define( 'WIDGET_COMPANY_DIRECTORY_VERSION', '1.0.0' );
define( 'WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WIDGET_COMPANY_DIRECTORY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 *
 * Flushes rewrite rules to ensure the company post type URLs work correctly.
 * This is a lightweight operation safe to run on activation.
 *
 * @since 1.0.0
 * @return void
 */
function activate_widget_company_directory() {
	// Register post type so rewrite rules are available.
	widget_directory_register_company_cpt();

	// Flush rewrite rules to ensure permalinks work.
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'activate_widget_company_directory' );

/**
 * The code that runs during plugin deactivation.
 *
 * Flushes rewrite rules to clean up company post type URLs.
 *
 * @since 1.0.0
 * @return void
 */
function deactivate_widget_company_directory() {
	// Flush rewrite rules to clean up.
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'deactivate_widget_company_directory' );

/**
 * Register the Gutenberg block.
 *
 * Registers block scripts, styles, and the block type itself.
 * Only registers if build files exist, otherwise shows an admin notice.
 *
 * @since 1.0.0
 * @return void
 */
function widget_directory_register_blocks() {
	$asset_file = WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'build/index.asset.php';

	// Only register if the build files exist.
	if ( file_exists( $asset_file ) ) {
		$asset = require $asset_file;

		// Register the block script.
		wp_register_script(
			'widget-company-directory-block-editor',
			WIDGET_COMPANY_DIRECTORY_PLUGIN_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			false
		);

		// Register the editor styles.
		wp_register_style(
			'widget-company-directory-block-editor-style',
			WIDGET_COMPANY_DIRECTORY_PLUGIN_URL . 'build/index.css',
			array(),
			filemtime( WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'build/index.css' )
		);

		// Register the frontend styles.
		wp_register_style(
			'widget-company-directory-block-style',
			WIDGET_COMPANY_DIRECTORY_PLUGIN_URL . 'build/style-index.css',
			array(),
			filemtime( WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'build/style-index.css' )
		);

		// Register the block type.
		register_block_type(
			'widget-directory/company-list',
			array(
				'editor_script'   => 'widget-company-directory-block-editor',
				'editor_style'    => 'widget-company-directory-block-editor-style',
				'style'           => 'widget-company-directory-block-style',
				'render_callback' => 'widget_directory_render_company_list_block',
			)
		);
	} else {
		// Show admin notice if build doesn't exist.
		add_action( 'admin_notices', 'widget_directory_build_notice' );
	}
}
add_action( 'init', 'widget_directory_register_blocks' );

/**
 * Render the Company List block on the frontend.
 *
 * Server-side rendering callback that outputs HTML for the company list block.
 * Displays selected companies in either grid or list layout with configurable
 * display options for rating, benefits, cons, and free trial badge.
 *
 * @since 1.0.0
 * @param array $attributes Block attributes from the editor.
 * @return string HTML markup for the company list.
 */
function widget_directory_render_company_list_block( $attributes ) {
	$selected_companies = $attributes['selectedCompanies'] ?? array();
	$display_mode       = $attributes['displayMode'] ?? 'grid';
	$show_rating        = $attributes['showRating'] ?? true;
	$show_benefits      = $attributes['showBenefits'] ?? true;
	$show_cons          = $attributes['showCons'] ?? true;
	$show_free_trial    = $attributes['showFreeTrial'] ?? true;

	if ( empty( $selected_companies ) ) {
		return '<div class="company-list-empty">' . esc_html__( 'No companies selected.', 'widget-company-directory' ) . '</div>';
	}

	/**
	 * Add soft hyphens to long words for better text wrapping.
	 *
	 * @param string $text The text to process.
	 * @return string Text with soft hyphens inserted.
	 */
	$add_soft_hyphens = function( $text ) {
		// Add soft hyphens before capital letters in CamelCase words
		$text = preg_replace( '/([a-z])([A-Z])/', '$1&shy;$2', $text );
		return $text;
	};

	ob_start();
	?>
	<div class="company-list company-list--<?php echo esc_attr( $display_mode ); ?>">
		<?php
		foreach ( $selected_companies as $company_id ) {
			$company = get_post( $company_id );

			if ( ! $company || 'company' !== $company->post_type ) {
				continue;
			}

			$rating        = get_post_meta( $company_id, 'rating', true );
			$benefits      = get_post_meta( $company_id, 'benefits', true );
			$cons          = get_post_meta( $company_id, 'cons', true );
			$has_free_trial = get_post_meta( $company_id, 'has_free_trial', true );
			?>
			<div class="company-card">
				<div class="company-card__header">
					<h3 class="company-card__name"><?php echo wp_kses_post( $add_soft_hyphens( $company->post_title ) ); ?></h3>
					<?php if ( $show_rating && $rating ) : ?>
						<div class="company-card__rating">
							<span class="company-card__rating-stars">
								<?php
								$full_stars = floor( $rating / 2 );
								for ( $i = 0; $i < $full_stars; $i++ ) {
									echo '⭐';
								}
								?>
							</span>
							<span class="company-card__rating-number"><?php echo esc_html( $rating ); ?>/10</span>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $show_free_trial && $has_free_trial ) : ?>
					<div class="company-card__badge">
						<span class="company-card__free-trial"><?php esc_html_e( 'Free Trial Available', 'widget-company-directory' ); ?></span>
					</div>
				<?php endif; ?>

				<div class="company-card__summary">
					<?php echo wp_kses_post( $company->post_content ); ?>
				</div>

				<?php if ( $show_benefits && ! empty( $benefits ) && is_array( $benefits ) ) : ?>
					<div class="company-card__benefits">
						<h4><?php esc_html_e( 'Benefits', 'widget-company-directory' ); ?></h4>
						<ul>
							<?php foreach ( $benefits as $benefit ) : ?>
								<li><?php echo esc_html( $benefit ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<?php if ( $show_cons && ! empty( $cons ) && is_array( $cons ) ) : ?>
					<div class="company-card__cons">
						<h4><?php esc_html_e( 'Cons', 'widget-company-directory' ); ?></h4>
						<ul>
							<?php foreach ( $cons as $con ) : ?>
								<li><?php echo esc_html( $con ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}
		?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Display admin notice when block assets haven't been built.
 *
 * Shows a warning notice in the WordPress admin if the npm build
 * process hasn't been run yet.
 *
 * @since 1.0.0
 * @return void
 */
function widget_directory_build_notice() {
	?>
	<div class="notice notice-warning is-dismissible">
		<p>
			<strong><?php esc_html_e( 'Widget Company Directory:', 'widget-company-directory' ); ?></strong>
			<?php esc_html_e( 'Block assets not found. Please run', 'widget-company-directory' ); ?>
			<code>npm run build</code>
			<?php esc_html_e( 'in the plugin directory to build the blocks.', 'widget-company-directory' ); ?>
		</p>
	</div>
	<?php
}


/**
 * Register the Company Custom Post Type.
 *
 * Creates a custom post type for widget companies with full Gutenberg support.
 * Companies are public, searchable, and displayed with the building dashicon.
 *
 * @since 1.0.0
 * @return void
 */
function widget_directory_register_company_cpt() {
	$labels = array(
		'name'               => _x( 'Companies', 'post type general name', 'widget-company-directory' ),
		'singular_name'      => _x( 'Company', 'post type singular name', 'widget-company-directory' ),
		'menu_name'          => _x( 'Widget Companies', 'admin menu', 'widget-company-directory' ),
		'add_new'            => _x( 'Add New', 'company', 'widget-company-directory' ),
		'add_new_item'       => __( 'Add New Company', 'widget-company-directory' ),
		'edit_item'          => __( 'Edit Company', 'widget-company-directory' ),
		'new_item'           => __( 'New Company', 'widget-company-directory' ),
		'view_item'          => __( 'View Company', 'widget-company-directory' ),
		'search_items'       => __( 'Search Companies', 'widget-company-directory' ),
		'not_found'          => __( 'No companies found', 'widget-company-directory' ),
		'not_found_in_trash' => __( 'No companies found in trash', 'widget-company-directory' ),
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'has_archive'        => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true, // Enable Gutenberg editor and REST API.
		'menu_icon'          => 'dashicons-building',
		'supports'           => array( 'title', 'editor', 'custom-fields' ),
		'rewrite'            => array( 'slug' => 'companies' ),
		'capability_type'    => 'post',
	);

	register_post_type( 'company', $args );
}
add_action( 'init', 'widget_directory_register_company_cpt' );

/**
 * Register custom meta fields for companies.
 *
 * Registers meta fields for company data including rating, benefits, cons,
 * and free trial status. All fields are exposed to the REST API for use
 * with Gutenberg blocks.
 *
 * Meta Fields:
 * - rating: Integer (1-10) representing company rating
 * - benefits: Array of strings (typically 3) listing company benefits
 * - cons: Array of strings (typically 3) listing company drawbacks
 * - has_free_trial: Boolean indicating if company offers a free trial
 *
 * @since 1.0.0
 * @return void
 */
function widget_directory_register_company_meta() {
	register_post_meta(
		'company',
		'rating',
		array(
			'type'         => 'integer',
			'single'       => true,
			'show_in_rest' => true,
			'default'      => 0,
		)
	);

	register_post_meta(
		'company',
		'benefits',
		array(
			'type'         => 'array',
			'single'       => true,
			'show_in_rest' => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			'default'      => array(),
		)
	);

	register_post_meta(
		'company',
		'cons',
		array(
			'type'         => 'array',
			'single'       => true,
			'show_in_rest' => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			'default'      => array(),
		)
	);

	register_post_meta(
		'company',
		'has_free_trial',
		array(
			'type'         => 'boolean',
			'single'       => true,
			'show_in_rest' => true,
			'default'      => false,
		)
	);
}
add_action( 'init', 'widget_directory_register_company_meta' );

/**
 * Initialize the plugin.
 *
 * Loads all required classes and initializes plugin functionality.
 * This runs after all plugins are loaded to ensure WordPress core
 * functions are available.
 *
 * @since 1.0.0
 * @return void
 */
function run_widget_company_directory() {
	// Load the Company class.
	require_once WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'includes/class-company.php';

	// Load the importer.
	require_once WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'includes/class-importer.php';

	// Initialize WP-CLI command if available.
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		require_once WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'includes/class-cli-commands.php';
	}
}
add_action( 'plugins_loaded', 'run_widget_company_directory' );
