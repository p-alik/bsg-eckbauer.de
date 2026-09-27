<?php
/**
 * Eckbauer Modern — block theme functions.
 *
 * @package EckbauerModern
 */

defined( 'ABSPATH' ) || exit;

const ECKBAUER_MODERN_WPM = 200; // Reading speed used for the reading-time block.

function eckbauer_modern_version() {
    return wp_get_theme()->get( 'Version' );
}

// ── Setup ─────────────────────────────────────────────────────────────────────

add_action( 'after_setup_theme', function () {
    add_theme_support( 'editor-styles' );
    add_editor_style( [ 'style.css', 'assets/css/content-compat.css' ] );
    add_theme_support( 'responsive-embeds' );
    load_theme_textdomain( 'eckbauer-modern', get_template_directory() . '/languages' );
} );

// Privacy: no requests to wordpress.org pattern directory, no emoji CDN.
add_filter( 'should_load_remote_block_patterns', '__return_false' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );

add_action( 'init', function () {
    foreach ( [ 'theme-toggle', 'breadcrumbs', 'reading-time' ] as $block ) {
        register_block_type( __DIR__ . '/blocks/' . $block );
    }
    register_block_pattern_category( 'eckbauer', [ 'label' => 'Eckbauer' ] );
} );

// ── Assets ────────────────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', function () {
    $ver = eckbauer_modern_version();
    $uri = get_template_directory_uri();

    wp_enqueue_style( 'eckbauer-modern', get_stylesheet_uri(), [], $ver );
    wp_enqueue_style( 'eckbauer-modern-compat', $uri . '/assets/css/content-compat.css', [ 'eckbauer-modern' ], $ver );
    wp_enqueue_style( 'eckbauer-modern-print', $uri . '/assets/css/print.css', [ 'eckbauer-modern' ], $ver, 'print' );

    wp_enqueue_script( 'eckbauer-modern-nav', $uri . '/assets/js/nav-accordion.js', [], $ver, [ 'strategy' => 'defer', 'in_footer' => true ] );

    if ( defined( 'TABLEPRESS_ABSPATH' ) || class_exists( 'TablePress' ) ) {
        wp_enqueue_style( 'eckbauer-modern-tablepress', $uri . '/assets/css/tablepress.css', [ 'eckbauer-modern' ], $ver );
        wp_enqueue_script( 'eckbauer-modern-tablepress', $uri . '/assets/js/tablepress.js', [], $ver, [ 'strategy' => 'defer', 'in_footer' => true ] );
    }

    if ( is_singular() ) {
        wp_enqueue_script( 'eckbauer-modern-lightbox', $uri . '/assets/js/lightbox.js', [], $ver, [ 'strategy' => 'defer', 'in_footer' => true ] );
    }
} );

// ── <head> output ─────────────────────────────────────────────────────────────

// Apply the stored colour scheme before first paint (no flash of the wrong theme).
add_action( 'wp_head', function () {
    ?>
<script>(function(){try{var t=localStorage.getItem('eb-theme');if(t==='light'||t==='dark'){document.documentElement.setAttribute('data-theme',t);}}catch(e){}})();</script>
<meta name="theme-color" content="#1e1e1e" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0c0c0b" media="(prefers-color-scheme: dark)">
<link rel="preload" href="<?php echo esc_url( get_template_directory_uri() . '/assets/fonts/source-serif-4-latin-wght-normal.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="manifest" href="<?php echo esc_url( add_query_arg( 'eb_manifest', '1', home_url( '/' ) ) ); ?>">
    <?php
}, 1 );

// Open Graph / Twitter card — skipped when an SEO plugin already handles it.
add_action( 'wp_head', function () {
    if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'All_in_One_SEO_Pack' ) || defined( 'AIOSEO_VERSION' ) ) {
        return;
    }

    $site  = get_bloginfo( 'name' );
    $title = is_singular() ? single_post_title( '', false ) : wp_get_document_title();
    $desc  = get_bloginfo( 'description' );
    $url   = is_singular() ? get_permalink() : home_url( add_query_arg( [] ) );
    $image = get_template_directory_uri() . '/assets/images/banner.png';
    $type  = is_singular( 'post' ) ? 'article' : 'website';

    if ( is_singular() ) {
        $post    = get_queried_object();
        $excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
        if ( $excerpt ) {
            $desc = wp_trim_words( $excerpt, 30, '…' );
        }
        if ( has_post_thumbnail( $post ) ) {
            $image = get_the_post_thumbnail_url( $post, 'large' );
        }
    }

    $tags = [
        'og:site_name'   => $site,
        'og:locale'      => get_locale(),
        'og:type'        => $type,
        'og:title'       => $title,
        'og:description' => $desc,
        'og:url'         => $url,
        'og:image'       => $image,
    ];
    foreach ( $tags as $property => $content ) {
        if ( $content ) {
            printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
        }
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 5 );

// ── Web app manifest (served from ?eb_manifest=1, no rewrite rules needed) ────

add_action( 'template_redirect', function () {
    if ( empty( $_GET['eb_manifest'] ) ) {
        return;
    }
    $icons = [];
    foreach ( [ 192, 512 ] as $size ) {
        $src = get_site_icon_url( $size );
        if ( $src ) {
            $icons[] = [ 'src' => $src, 'sizes' => "{$size}x{$size}", 'type' => 'image/png' ];
        }
    }
    $manifest = [
        'name'             => get_bloginfo( 'name' ),
        'short_name'       => 'Eckbauer',
        'description'      => get_bloginfo( 'description' ),
        'lang'             => get_bloginfo( 'language' ),
        'start_url'        => home_url( '/' ),
        'scope'            => home_url( '/' ),
        'display'          => 'standalone',
        'background_color' => '#faf8f3',
        'theme_color'      => '#1e1e1e',
        'icons'            => $icons,
    ];
    header( 'Content-Type: application/manifest+json; charset=utf-8' );
    header( 'Cache-Control: public, max-age=86400' );
    echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    exit;
} );

// ── Content helpers ───────────────────────────────────────────────────────────

/**
 * Estimated reading time in minutes (at least 1).
 */
function eckbauer_modern_reading_time( $post_id ) {
    $text  = wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $post_id ) ) );
    $words = count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
    return max( 1, (int) round( $words / ECKBAUER_MODERN_WPM ) );
}

add_filter( 'excerpt_more', fn () => '…' );

// The hero banner is the LCP element on the front page.
add_filter( 'render_block_core/image', function ( $html, $block ) {
    if ( false === strpos( $block['attrs']['className'] ?? '', 'eb-hero' ) ) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    if ( $tags->next_tag( 'img' ) ) {
        $tags->set_attribute( 'fetchpriority', 'high' );
        $tags->set_attribute( 'decoding', 'async' );
        $tags->remove_attribute( 'loading' );
    }
    return $tags->get_updated_html();
}, 10, 2 );

// Core marks page links as current, but not the custom "Startseite" link.
// Compare paths only, so it also works when the menu holds an absolute URL of another host.
$eckbauer_modern_mark_home = function ( $html, $block ) {
    if ( ! ( is_front_page() || ( is_home() && ! is_paged() ) ) ) {
        return $html;
    }
    $url  = $block['attrs']['url'] ?? '';
    $path = fn ( $u ) => untrailingslashit( (string) wp_parse_url( $u, PHP_URL_PATH ) );
    if ( '' === $url || $path( $url ) !== $path( home_url( '/' ) ) ) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    if ( $tags->next_tag( 'li' ) ) {
        $tags->add_class( 'current-menu-item' );
        if ( $tags->next_tag( 'a' ) ) {
            $tags->set_attribute( 'aria-current', 'page' );
        }
    }
    return $tags->get_updated_html();
};
add_filter( 'render_block_core/navigation-link', $eckbauer_modern_mark_home, 10, 2 );
add_filter( 'render_block_core/navigation-submenu', $eckbauer_modern_mark_home, 10, 2 );

// Parent pages without content of their own (e.g. "BMM", "Archiv") list their sub-pages.
// The hierarchy lives in the menu, not in post_parent, so children come from the menu items.
function eckbauer_modern_menu_children( $page_id ) {
    $parents = get_posts( [
        'post_type'   => 'nav_menu_item',
        'numberposts' => 1,
        'fields'      => 'ids',
        'meta_query'  => [
            [ 'key' => '_menu_item_object_id', 'value' => $page_id ],
            [ 'key' => '_menu_item_object', 'value' => 'page' ],
        ],
    ] );
    if ( ! $parents ) {
        return [];
    }
    $children = get_posts( [
        'post_type'   => 'nav_menu_item',
        'numberposts' => -1,
        'orderby'     => 'menu_order',
        'order'       => 'ASC',
        'meta_key'    => '_menu_item_menu_item_parent',
        'meta_value'  => $parents[0],
    ] );
    return array_map( 'wp_setup_nav_menu_item', $children );
}

add_filter( 'render_block_core/post-content', function ( $html, $block, $instance ) {
    $post_id = $instance->context['postId'] ?? 0;
    if ( ! $post_id || 'page' !== get_post_type( $post_id ) || '' !== trim( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) ) ) {
        return $html;
    }
    $items = '';
    foreach ( eckbauer_modern_menu_children( $post_id ) as $item ) {
        $items .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( $item->url ), esc_html( $item->title ) );
    }
    if ( '' === $items ) {
        return $html;
    }
    return '<div class="wp-block-post-content"><ul class="eb-subpages">' . $items . '</ul></div>';
}, 10, 3 );
