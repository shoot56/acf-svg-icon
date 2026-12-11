<?php
/*
Plugin Name: Advanced Custom Fields: SVG Icon
Plugin URI: https://github.com/shoot56/acf-svg-icon
Update URI: https://github.com/shoot56/acf-svg-icon
Description: Add a new ACF field type: "SVG Icon" which allows you to select icon(s) from a SVG sprite.
Version: 1.2.0
Requires PHP: 8.0
Author: org100h
Author URI: http://www.7studio.fr
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Text Domain: swp-acf-si
Domain Path: /lang

GitHub Plugin URI: shoot56/acf-svg-icon
Primary Branch: main
*/



// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die( 'Something went wrong.' );
}

if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
    add_action(
        'admin_notices',
        static function () {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'Advanced Custom Fields: SVG Icon requires PHP 8.0 or newer.', 'swp-acf-si' ) . '</p></div>';
        }
    );
    return;
}

define( 'SWP_ACF_SVG_ICON_VERSION', '1.2.0' );
define( 'SWP_ACF_SVG_ICON_FILE', __FILE__ );
define( 'SWP_ACF_SVG_ICON_URL', plugin_dir_url( SWP_ACF_SVG_ICON_FILE ) );
define( 'SWP_ACF_SVG_ICON_DIR', plugin_dir_path( SWP_ACF_SVG_ICON_FILE ) );

require_once SWP_ACF_SVG_ICON_DIR . 'includes/theme-files.php';



if ( ! class_exists( 'swp_acf_plugin_svg_icon' ) ) {
    class swp_acf_plugin_svg_icon {
        // vars
        var $settings;

        /**
         * __construct
         *
         * This function will setup the class functionality
         *
         * @type   function
         * @date   17/02/2016
         * @since  1.0.0
         *
         * @param  void
         * @return void
         */
        function __construct() {
            $this->settings = array(
                'version'   => SWP_ACF_SVG_ICON_VERSION,
                'url'       => SWP_ACF_SVG_ICON_URL,
                'path'      => SWP_ACF_SVG_ICON_DIR
            );

            // ACF 5+ field API. ACF 6 still passes ACF_FIELD_API_VERSION 5.
            add_action( 'acf/include_field_types', array( $this, 'include_field' ) );
        }

        /**
         * include_field
         *
         * This function will include the field type class and load textdomain
         *
         * @type   function
         * @date   17/02/2016
         * @since  1.0.0
         *
         * @return void
         */
        function include_field() {
            load_plugin_textdomain( 'swp-acf-si', false, dirname( plugin_basename( SWP_ACF_SVG_ICON_FILE ) ) . '/lang' );

            require_once SWP_ACF_SVG_ICON_DIR . 'fields/class-swp-acf-svg-icon-v5.php';
        }
    }

    new swp_acf_plugin_svg_icon();

    if(!function_exists('acf_sprite_svg')){
        /**
         * Retrieves the SVG icon from a sprite and generates the HTML for displaying it.
         *
         * @param string $spriteName The name of the sprite icon.
         * @param string $svgWidth Optional. The width of the SVG icon. Default is '24'.
         * @param string $svgHeight Optional. The height of the SVG icon. Default is '24'.
         * @param string $return Optional. Whether to return the HTML or echo it. Default is an empty string.
         * @param string $file Optional. The path to the SVG sprite file. Default is "/images/icons.svg".
         * @return string|null If $return is set to true, returns the HTML for the SVG icon. Otherwise, echoes it.
         */
        function acf_sprite_svg( $sprite_name, $svg_width = '24', $svg_height = '24', $return = '', $file = '/images/icons.svg' ) {
            $sprite_name = is_scalar( $sprite_name ) ? (string) $sprite_name : '';
            $svg_width   = is_scalar( $svg_width ) ? (string) $svg_width : '';
            $svg_height  = is_scalar( $svg_height ) ? (string) $svg_height : '';
            $file        = is_scalar( $file ) ? (string) $file : '';

            $path = swp_acf_svg_icon_resolve_file( $file );
            $uri  = swp_acf_svg_icon_file_uri( $file );

            if ( '' === $path || '' === $uri ) {
                return '';
            }

            $version = is_readable( $path ) ? (string) filemtime( $path ) : SWP_ACF_SVG_ICON_VERSION;
            $href    = $uri . '?ver=' . rawurlencode( $version ) . '#' . rawurlencode( $sprite_name );

            $icon_html = sprintf(
                '<svg class="svg-icon %1$s" width="%2$s" height="%3$s"><use href="%4$s" xlink:href="%4$s"></use></svg>',
                sanitize_html_class( $sprite_name ),
                esc_attr( $svg_width ),
                esc_attr( $svg_height ),
                esc_url( $href )
            );

            if ( $return ) {
                return $icon_html;
            }

            echo $icon_html;
        }
    }
}
