<?php
/**
 * Resolve SVG sprite paths inside the active theme.
 *
 * A leading slash is theme-relative (`/images/social.svg`). A filesystem path
 * is accepted only when realpath() stays inside the stylesheet or template directory.
 *
 * @package ACF_SVG_Icon
 */

if ( ! defined( 'WPINC' ) ) {
    die( 'Something went wrong.' );
}

/**
 * Whether a path is absolute on this operating system.
 *
 * @param string $path Path to test.
 * @return bool
 */
function swp_acf_svg_icon_is_absolute_path( $path ) {
    $path = wp_normalize_path( (string) $path );

    return str_starts_with( $path, '/' ) || (bool) preg_match( '#^[A-Za-z]:/#', $path );
}

/**
 * Real paths of the child theme and the parent theme.
 *
 * @return string[]
 */
function swp_acf_svg_icon_theme_directories() {
    $directories = array();

    foreach ( array( get_stylesheet_directory(), get_template_directory() ) as $directory ) {
        $real = realpath( $directory );
        if ( false === $real ) {
            continue;
        }

        $directories[] = wp_normalize_path( $real );
    }

    return array_values( array_unique( $directories ) );
}

/**
 * Whether a real filesystem path lives inside the active theme.
 *
 * @param string $path Absolute path.
 * @return bool
 */
function swp_acf_svg_icon_is_inside_theme( $path ) {
    $path = wp_normalize_path( (string) $path );

    foreach ( swp_acf_svg_icon_theme_directories() as $directory ) {
        if ( $path === $directory || str_starts_with( $path, $directory . '/' ) ) {
            return true;
        }
    }

    return false;
}

/**
 * Normalize a theme-relative path and reject traversal.
 *
 * @param string $file Relative path.
 * @return string Empty when the path is unsafe or empty.
 */
function swp_acf_svg_icon_normalize_relative( $file ) {
    $file = wp_normalize_path( (string) $file );
    $file = ltrim( $file, '/' );

    if ( '' === $file || str_contains( $file, "\0" ) ) {
        return '';
    }

    $parts = array();

    foreach ( explode( '/', $file ) as $part ) {
        if ( '' === $part || '.' === $part ) {
            continue;
        }

        if ( '..' === $part ) {
            return '';
        }

        $parts[] = $part;
    }

    return implode( '/', $parts );
}

/**
 * Whether the path points at an SVG file.
 *
 * @param string $path Filesystem path.
 * @return bool
 */
function swp_acf_svg_icon_is_svg( $path ) {
    return 'svg' === strtolower( (string) pathinfo( (string) $path, PATHINFO_EXTENSION ) );
}

/**
 * Resolve a sprite to a real SVG path inside the theme.
 *
 * Child theme files win. If the child does not have the file, the parent theme is used.
 *
 * @param string $file Theme-relative path, `/images/file.svg`, or an absolute theme path.
 * @return string Absolute path, or an empty string.
 */
function swp_acf_svg_icon_resolve_file( $file ) {
    $file = wp_normalize_path( (string) $file );

    if ( '' === $file || str_contains( $file, "\0" ) ) {
        return '';
    }

    if ( swp_acf_svg_icon_is_absolute_path( $file ) ) {
        $real = realpath( $file );

        if ( false !== $real ) {
            $real = wp_normalize_path( $real );

            if ( swp_acf_svg_icon_is_inside_theme( $real ) && swp_acf_svg_icon_is_svg( $real ) ) {
                return $real;
            }

            return '';
        }

        // `/images/social.svg` is theme-relative, not a filesystem root path.
        if ( str_starts_with( $file, '/' ) && ! preg_match( '#^[A-Za-z]:/#', $file ) ) {
            $file = ltrim( $file, '/' );
        } else {
            return '';
        }
    }

    $relative = swp_acf_svg_icon_normalize_relative( $file );

    if ( '' === $relative || ! swp_acf_svg_icon_is_svg( $relative ) ) {
        return '';
    }

    $stylesheet = wp_normalize_path( get_stylesheet_directory() . '/' . $relative );
    $template   = wp_normalize_path( get_template_directory() . '/' . $relative );
    $candidate  = '';

    if ( file_exists( $stylesheet ) ) {
        $candidate = $stylesheet;
    } elseif ( file_exists( $template ) ) {
        $candidate = $template;
    }

    if ( '' === $candidate ) {
        return '';
    }

    $real = realpath( $candidate );

    if ( false === $real ) {
        return '';
    }

    $real = wp_normalize_path( $real );

    if ( ! swp_acf_svg_icon_is_inside_theme( $real ) || ! swp_acf_svg_icon_is_svg( $real ) ) {
        return '';
    }

    return $real;
}

/**
 * Public URL for a sprite that resolved inside the theme.
 *
 * @param string $file Path accepted by swp_acf_svg_icon_resolve_file().
 * @return string
 */
function swp_acf_svg_icon_file_uri( $file ) {
    $real = swp_acf_svg_icon_resolve_file( $file );

    if ( '' === $real ) {
        return '';
    }

    $stylesheet = realpath( get_stylesheet_directory() );
    $stylesheet = false === $stylesheet ? '' : wp_normalize_path( $stylesheet );

    foreach ( swp_acf_svg_icon_theme_directories() as $directory ) {
        if ( $real !== $directory && ! str_starts_with( $real, $directory . '/' ) ) {
            continue;
        }

        $relative = ltrim( substr( $real, strlen( $directory ) ), '/' );
        $base     = ( $directory === $stylesheet ) ? get_stylesheet_directory_uri() : get_template_directory_uri();

        return $base . '/' . $relative;
    }

    return '';
}

/**
 * Theme directories that contain a relative folder of sprites.
 *
 * @param string $relative_dir Directory relative to the theme, such as `images`.
 * @return string[] Absolute directories. The child theme is listed first.
 */
function swp_acf_svg_icon_locate_directories( $relative_dir ) {
    $relative_dir = swp_acf_svg_icon_normalize_relative( $relative_dir );

    if ( '' === $relative_dir ) {
        return array();
    }

    $found = array();

    foreach ( array( get_stylesheet_directory(), get_template_directory() ) as $root ) {
        $candidate = wp_normalize_path( $root . '/' . $relative_dir );

        if ( ! is_dir( $candidate ) ) {
            continue;
        }

        $real = realpath( $candidate );

        if ( false === $real ) {
            continue;
        }

        $real = wp_normalize_path( $real );

        if ( swp_acf_svg_icon_is_inside_theme( $real ) ) {
            $found[ $real ] = $real;
        }
    }

    return array_values( $found );
}
