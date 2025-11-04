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
 */
function activate_widget_company_directory() {
    // TODO: Add activation logic here
    // Examples: Create database tables, set default options, flush rewrite rules
}
register_activation_hook( __FILE__, 'activate_widget_company_directory' );

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_widget_company_directory() {
    // TODO: Add deactivation logic here
    // Example: Flush rewrite rules
}
register_deactivation_hook( __FILE__, 'deactivate_widget_company_directory' );

/**
 * Register the Gutenberg block
 */
function widget_directory_register_blocks() {
    $asset_file = WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'build/index.asset.php';

    // Only register if the build files exist
    if ( file_exists( $asset_file ) ) {
        $asset = require $asset_file;

        // Register the block script
        wp_register_script(
            'widget-company-directory-block-editor',
            WIDGET_COMPANY_DIRECTORY_PLUGIN_URL . 'build/index.js',
            $asset['dependencies'],
            $asset['version']
        );

        // Register the editor styles
        wp_register_style(
            'widget-company-directory-block-editor-style',
            WIDGET_COMPANY_DIRECTORY_PLUGIN_URL . 'build/index.css',
            array(),
            filemtime( WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'build/index.css' )
        );

        // Register the frontend styles
        wp_register_style(
            'widget-company-directory-block-style',
            WIDGET_COMPANY_DIRECTORY_PLUGIN_URL . 'build/style-index.css',
            array(),
            filemtime( WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'build/style-index.css' )
        );

        // Register the block type
        register_block_type( 'widget-directory/company-list', array(
            'editor_script' => 'widget-company-directory-block-editor',
            'editor_style'  => 'widget-company-directory-block-editor-style',
            'style'         => 'widget-company-directory-block-style',
        ) );
    } else {
        // Show admin notice if build doesn't exist
        add_action( 'admin_notices', 'widget_directory_build_notice' );
    }
}
add_action( 'init', 'widget_directory_register_blocks' );

/**
 * Display admin notice when block assets haven't been built
 */
function widget_directory_build_notice() {
    ?>
    <div class="notice notice-warning is-dismissible">
        <p>
            <strong>Widget Company Directory:</strong> Block assets not found.
            Please run <code>npm run build</code> in the plugin directory to build the blocks.
        </p>
    </div>
    <?php
}


/**
 * Register the Company Custom Post Type
 */
function widget_directory_register_company_cpt() {
    $labels = array(
        'name'               => 'Companies',
        'singular_name'      => 'Company',
        'menu_name'          => 'Widget Companies',
        'add_new'            => 'Add New',
        'add_new_item'       => 'Add New Company',
        'edit_item'          => 'Edit Company',
        'new_item'           => 'New Company',
        'view_item'          => 'View Company',
        'search_items'       => 'Search Companies',
        'not_found'          => 'No companies found',
        'not_found_in_trash' => 'No companies found in trash',
    );

    $args = array(
        'labels'              => $labels,
        'public'              => true,
        'has_archive'         => true,
        'publicly_queryable'  => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'show_in_rest'        => true, // Enable Gutenberg editor
        'menu_icon'           => 'dashicons-building',
        'supports'            => array( 'title', 'editor', 'custom-fields' ),
        'rewrite'             => array( 'slug' => 'companies' ),
        'capability_type'     => 'post',
    );

    register_post_type( 'company', $args );
}
add_action( 'init', 'widget_directory_register_company_cpt' );

/**
 * Register custom meta fields for companies
 */
function widget_directory_register_company_meta() {
    register_post_meta( 'company', 'rating', array(
        'type'         => 'integer',
        'single'       => true,
        'show_in_rest' => true,
        'default'      => 0,
    ) );

    register_post_meta( 'company', 'benefits', array(
        'type'         => 'array',
        'single'       => true,
        'show_in_rest' => array(
            'schema' => array(
                'type'  => 'array',
                'items' => array( 'type' => 'string' ),
            ),
        ),
        'default'      => array(),
    ) );

    register_post_meta( 'company', 'cons', array(
        'type'         => 'array',
        'single'       => true,
        'show_in_rest' => array(
            'schema' => array(
                'type'  => 'array',
                'items' => array( 'type' => 'string' ),
            ),
        ),
        'default'      => array(),
    ) );

    register_post_meta( 'company', 'has_free_trial', array(
        'type'         => 'boolean',
        'single'       => true,
        'show_in_rest' => true,
        'default'      => false,
    ) );
}
add_action( 'init', 'widget_directory_register_company_meta' );

/**
 * Initialize the plugin
 */
function run_widget_company_directory() {
    // Load the Company class
    require_once WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'includes/class-company.php';
    
    // Load the importer
    require_once WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'includes/class-importer.php';
    
    // Initialize WP-CLI command if available
    if ( defined( 'WP_CLI' ) && WP_CLI ) {
        require_once WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR . 'includes/class-cli-commands.php';
    }
}
add_action( 'plugins_loaded', 'run_widget_company_directory' );
