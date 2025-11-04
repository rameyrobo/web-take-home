<?php
/**
 * Company Data Importer
 *
 * Handles importing company data from JSON/CSV files
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

class WCD_Importer {

    /**
     * Import companies from JSON file
     *
     * @param string $json_file Path to JSON file
     * @return array Results of import
     */
    public static function import_from_json( $json_file ) {
        if ( ! file_exists( $json_file ) ) {
            return array(
                'success' => false,
                'message' => 'JSON file not found',
            );
        }

        $json_data = file_get_contents( $json_file );
        $companies = json_decode( $json_data, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return array(
                'success' => false,
                'message' => 'Invalid JSON: ' . json_last_error_msg(),
            );
        }

        return self::import_companies( $companies );
    }

    /**
     * Import companies from CSV file
     *
     * @param string $csv_file Path to CSV file
     * @return array Results of import
     */
    public static function import_from_csv( $csv_file ) {
        if ( ! file_exists( $csv_file ) ) {
            return array(
                'success' => false,
                'message' => 'CSV file not found',
            );
        }

        $companies = array();
        $handle = fopen( $csv_file, 'r' );
        
        if ( $handle === false ) {
            return array(
                'success' => false,
                'message' => 'Could not open CSV file',
            );
        }

        // Get headers
        $headers = fgetcsv( $handle );
        
        // Read data rows
        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            $company = array();
            foreach ( $headers as $index => $header ) {
                $value = isset( $row[ $index ] ) ? $row[ $index ] : '';
                
                // Parse arrays and boolean
                if ( $header === 'benefits' || $header === 'cons' ) {
                    $company[ $header ] = array_map( 'trim', explode( '|', $value ) );
                } elseif ( $header === 'has_free_trial' ) {
                    $company[ $header ] = filter_var( $value, FILTER_VALIDATE_BOOLEAN );
                } elseif ( $header === 'rating' ) {
                    $company[ $header ] = intval( $value );
                } else {
                    $company[ $header ] = $value;
                }
            }
            $companies[] = $company;
        }
        
        fclose( $handle );

        return self::import_companies( $companies );
    }

    /**
     * Import array of company data
     *
     * @param array $companies Array of company data
     * @return array Results of import
     */
    private static function import_companies( $companies ) {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = array();

        foreach ( $companies as $company_data ) {
            $result = self::import_single_company( $company_data );
            
            if ( $result['success'] ) {
                if ( $result['action'] === 'imported' ) {
                    $imported++;
                } else {
                    $updated++;
                }
            } else {
                $skipped++;
                $errors[] = $result['message'];
            }
        }

        return array(
            'success'  => true,
            'imported' => $imported,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'errors'   => $errors,
        );
    }

    /**
     * Import a single company
     *
     * @param array $data Company data
     * @return array Result
     */
    private static function import_single_company( $data ) {
        if ( empty( $data['name'] ) ) {
            return array(
                'success' => false,
                'message' => 'Company name is required',
            );
        }

        // Check if company already exists
        $existing = get_posts( array(
            'post_type'   => 'company',
            'title'       => $data['name'],
            'post_status' => 'any',
            'numberposts' => 1,
        ) );

        $post_id = null;
        $action = 'imported';

        if ( ! empty( $existing ) ) {
            $post_id = $existing[0]->ID;
            $action = 'updated';
        }

        // Prepare post data
        $post_data = array(
            'post_type'    => 'company',
            'post_title'   => sanitize_text_field( $data['name'] ),
            'post_content' => isset( $data['summary'] ) ? wp_kses_post( $data['summary'] ) : '',
            'post_status'  => 'publish',
        );

        if ( $post_id ) {
            $post_data['ID'] = $post_id;
            $result = wp_update_post( $post_data );
        } else {
            $result = wp_insert_post( $post_data );
        }

        if ( is_wp_error( $result ) || $result === 0 ) {
            return array(
                'success' => false,
                'message' => 'Failed to create/update post for: ' . $data['name'],
            );
        }

        $post_id = is_wp_error( $result ) ? 0 : $result;

        // Update meta fields
        if ( isset( $data['rating'] ) ) {
            update_post_meta( $post_id, 'rating', intval( $data['rating'] ) );
        }

        if ( isset( $data['benefits'] ) ) {
            update_post_meta( $post_id, 'benefits', $data['benefits'] );
        }

        if ( isset( $data['cons'] ) ) {
            update_post_meta( $post_id, 'cons', $data['cons'] );
        }

        if ( isset( $data['has_free_trial'] ) ) {
            update_post_meta( $post_id, 'has_free_trial', (bool) $data['has_free_trial'] );
        }

        return array(
            'success' => true,
            'action'  => $action,
            'post_id' => $post_id,
        );
    }

    /**
     * Add admin menu for importer
     */
    public static function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=company',
            'Import Companies',
            'Import Data',
            'manage_options',
            'import-companies',
            array( __CLASS__, 'render_import_page' )
        );
    }

    /**
     * Render the import admin page
     */
    public static function render_import_page() {
        // Handle form submission
        $message = '';
        if ( isset( $_POST['import_companies_nonce'] ) && wp_verify_nonce( $_POST['import_companies_nonce'], 'import_companies' ) ) {
            $data_dir = dirname( WIDGET_COMPANY_DIRECTORY_PLUGIN_DIR ) . '/data/';
            $json_file = $data_dir . 'companies_data.json';
            
            $result = self::import_from_json( $json_file );
            
            if ( $result['success'] ) {
                $message = sprintf(
                    '<div class="notice notice-success"><p><strong>Import Complete!</strong> Imported: %d, Updated: %d, Skipped: %d</p></div>',
                    $result['imported'],
                    $result['updated'],
                    $result['skipped']
                );
            } else {
                $message = '<div class="notice notice-error"><p>' . esc_html( $result['message'] ) . '</p></div>';
            }
        }

        ?>
        <div class="wrap">
            <h1>Import Company Data</h1>
            <?php echo $message; ?>
            
            <div class="card">
                <h2>Import from JSON</h2>
                <p>This will import all companies from the <code>data/companies_data.json</code> file.</p>
                <p><strong>Note:</strong> If a company with the same name already exists, it will be updated.</p>
                
                <form method="post">
                    <?php wp_nonce_field( 'import_companies', 'import_companies_nonce' ); ?>
                    <p>
                        <button type="submit" class="button button-primary">Import Companies</button>
                    </p>
                </form>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h2>How to Add New Companies</h2>
                <p>There are several ways to add new companies to the directory:</p>
                <ol>
                    <li><strong>WordPress Admin:</strong> Go to <a href="<?php echo admin_url( 'post-new.php?post_type=company' ); ?>">Companies → Add New</a></li>
                    <li><strong>WP-CLI:</strong> Use the command: <code>wp company import /path/to/data.json</code></li>
                    <li><strong>Programmatically:</strong> Use the <code>WCD_Importer</code> class methods</li>
                </ol>
                
                <h3>Company Data Structure</h3>
                <pre>{
  "name": "Company Name",
  "rating": 8,
  "benefits": ["Benefit 1", "Benefit 2", "Benefit 3"],
  "cons": ["Con 1", "Con 2", "Con 3"],
  "has_free_trial": true,
  "summary": "Company description..."
}</pre>
            </div>
        </div>
        <?php
    }
}

// Register admin menu
add_action( 'admin_menu', array( 'WCD_Importer', 'add_admin_menu' ) );
