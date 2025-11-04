<?php
/**
 * WP-CLI Commands for Company Import
 *
 * Usage: wp company import <file>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

class WCD_CLI_Commands {

    /**
     * Import companies from a JSON or CSV file
     *
     * ## OPTIONS
     *
     * [<file>]
     * : Path to the JSON or CSV file to import. If not specified, uses the default data file.
     *
     * ## EXAMPLES
     *
     *     wp company import
     *     wp company import /path/to/companies.json
     *     wp company import /path/to/companies.csv
     *
     * @param array $args Positional arguments
     * @param array $assoc_args Associative arguments
     */
    public function import( $args, $assoc_args ) {
        // Determine file path
        if ( isset( $args[0] ) ) {
            $file_path = $args[0];
        } else {
            // Use default data file
            $file_path = dirname( dirname( WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR ) ) . '/data/companies_data.json';
        }

        if ( ! file_exists( $file_path ) ) {
            WP_CLI::error( "File not found: {$file_path}" );
            return;
        }

        WP_CLI::log( "Importing companies from: {$file_path}" );

        // Determine file type and import
        $extension = pathinfo( $file_path, PATHINFO_EXTENSION );
        
        if ( $extension === 'json' ) {
            $result = WCD_Importer::import_from_json( $file_path );
        } elseif ( $extension === 'csv' ) {
            $result = WCD_Importer::import_from_csv( $file_path );
        } else {
            WP_CLI::error( "Unsupported file type: {$extension}. Please use JSON or CSV." );
            return;
        }

        if ( ! $result['success'] ) {
            WP_CLI::error( $result['message'] );
            return;
        }

        // Display results
        WP_CLI::success( 
            sprintf(
                'Import complete! Imported: %d, Updated: %d, Skipped: %d',
                $result['imported'],
                $result['updated'],
                $result['skipped']
            )
        );

        if ( ! empty( $result['errors'] ) ) {
            WP_CLI::warning( 'Errors encountered:' );
            foreach ( $result['errors'] as $error ) {
                WP_CLI::log( '  - ' . $error );
            }
        }
    }

    /**
     * List all companies
     *
     * ## EXAMPLES
     *
     *     wp company list
     */
    public function list_companies( $args, $assoc_args ) {
        $companies = get_posts( array(
            'post_type'      => 'company',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );

        if ( empty( $companies ) ) {
            WP_CLI::log( 'No companies found.' );
            return;
        }

        $table_data = array();
        foreach ( $companies as $company ) {
            $rating = get_post_meta( $company->ID, 'rating', true );
            $has_trial = get_post_meta( $company->ID, 'has_free_trial', true );
            
            $table_data[] = array(
                'ID'         => $company->ID,
                'Name'       => $company->post_title,
                'Rating'     => $rating ? $rating . '/10' : 'N/A',
                'Free Trial' => $has_trial ? 'Yes' : 'No',
            );
        }

        WP_CLI\Utils\format_items( 'table', $table_data, array( 'ID', 'Name', 'Rating', 'Free Trial' ) );
    }
}

// Register WP-CLI commands
if ( defined( 'WP_CLI' ) && WP_CLI ) {
    WP_CLI::add_command( 'company import', array( 'WCD_CLI_Commands', 'import' ) );
    WP_CLI::add_command( 'company list', array( 'WCD_CLI_Commands', 'list_companies' ) );
}
