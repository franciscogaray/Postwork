<?php
/**
 * Plugin Name: Woven & Wild: Contextual Post Footer
 * Plugin URI: https://github.com/your-repo/woven-wild-footer
 * Description: Appends dynamic disclaimers and CTAs to post footers with category-based exclusion.
 * Version: 1.0.0
 * Author: Francisco Garay
 * Text Domain: woven-wild-footer
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class WovenWildFooter {

    public function __construct() {
        // Register settings and menu
        add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );

        // Inject content into posts
        add_filter( 'the_content', [ $this, 'inject_footer_content' ], 20 );

        // Inject custom CSS into the head
        add_action( 'wp_head', [ $this, 'inject_custom_css' ] );
    }

    public function add_admin_menu() {
        add_options_page(
            'Woven & Wild Settings',
            'Woven & Wild Footer',
            'manage_options',
            'woven-wild-footer',
            [ $this, 'settings_page_html' ]
        );
    }

    public function register_settings() {
        register_setting( 'ww_footer_settings', 'ww_footer_text', 'wp_kses_post' );
        register_setting( 'ww_footer_settings', 'ww_excluded_cats', [ 'sanitize_callback' => [ $this, 'sanitize_array' ] ] );
        register_setting( 'ww_footer_settings', 'ww_custom_css', 'sanitize_textarea_field' );
    }

    public function sanitize_array( $input ) {
        return is_array( $input ) ? array_map( 'intval', $input ) : [];
    }

    public function settings_page_html() {
        $categories = get_categories( [ 'hide_empty' => 0 ] );
        $excluded = get_option( 'ww_excluded_cats', [] );
        ?>
        <div class="wrap">
            <h1>Woven & Wild Footer Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'ww_footer_settings' ); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Footer Content (HTML allowed)</th>
                        <td>
                            <?php wp_editor( get_option( 'ww_footer_text' ), 'ww_footer_text', [ 'textarea_name' => 'ww_footer_text', 'teeny' => true ] ); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Exclude Categories</th>
                        <td>
                            <?php foreach ( $categories as $cat ) : ?>
                                <label>
                                    <input type="checkbox" name="ww_excluded_cats[]" value="<?php echo $cat->term_id; ?>" <?php checked( in_array( $cat->term_id, $excluded ) ); ?>>
                                    <?php echo esc_html( $cat->name ); ?>
                                </label><br>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Custom CSS</th>
                        <td>
                            <textarea name="ww_custom_css" rows="5" cols="50" class="large-text code"><?php echo esc_textarea( get_option( 'ww_custom_css' ) ); ?></textarea>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function inject_footer_content( $content ) {
        if ( ! is_single() || ! is_main_query() ) return $content;

        $excluded = get_option( 'ww_excluded_cats', [] );
        if ( has_category( $excluded ) ) return $content;

        $footer_html = get_option( 'ww_footer_text' );
        if ( empty( $footer_html ) ) return $content;

        $wrapped_footer = '<div class="ww-custom-footer">' . wp_kses_post( $footer_html ) . '</div>';
        return $content . $wrapped_footer;
    }

    public function inject_custom_css() {
        $css = get_option( 'ww_custom_css' );
        if ( ! empty( $css ) ) {
            echo '<style type="text/css">' . esc_html( $css ) . '</style>';
        }
    }
}

new WovenWildFooter();