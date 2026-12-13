<?php
declare(strict_types=1);

/*
Plugin Name: PgnViewerJS
Plugin URI: https://github.com/mliebelt/PGNViewerJS-WP
Description: Integrates the PgnViewerJS into WordPress
Version: 2.0.6
Requires at least: 4.6
Requires PHP: 7.4
Author: Markus Liebelt
Author URI: https://github.com/mliebelt
License: GPL-3.0-or-later
Text Domain: pgn-viewer
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

define('PGNVJS_VERSION', '2.0.6');

// Load plugin text domain for translations
function pgn_viewer_load_textdomain(): void {
    load_plugin_textdomain('pgn-viewer', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('plugins_loaded', 'pgn_viewer_load_textdomain');

// Register and enqueue scripts and styles
function pgn_viewer_enqueue_assets(): void {
    // Only enqueue these scripts and styles on the front-end
    if (!is_admin()) {
        wp_enqueue_script('pgnviewerjs', plugins_url('js/dist.js', __FILE__), [], PGNVJS_VERSION, true);
        wp_enqueue_script('pgnviewerjs-init', plugins_url('js/init.js', __FILE__), ['pgnviewerjs'], PGNVJS_VERSION, true);
        wp_enqueue_style('wp-pgnviewerjs-styles', plugins_url('css/wp-pgnv.css', __FILE__), [], PGNVJS_VERSION);
    }

    // Enqueue scripts and styles conditionally
    global $post;
    if ($post && (
        has_shortcode($post->post_content, 'pgnv') ||
        has_shortcode($post->post_content, 'pgne') ||
        has_shortcode($post->post_content, 'pgnb') ||
        has_shortcode($post->post_content, 'pgnp') ||
        has_block('pgn-viewer/block-editor', $post->post_content)
    )) {
        wp_enqueue_style('pgnv-styles', plugins_url('css/pgnv_styles.css', __FILE__), [], PGNVJS_VERSION);
    }

    // Register the script for later use if needed
    wp_register_script('pgnviewerjs', plugins_url('js/dist.js', __FILE__), [], PGNVJS_VERSION, true);
}

// Only add this action for the front-end
add_action('wp_enqueue_scripts', 'pgn_viewer_enqueue_assets');

// Encode a value for use inside an inline <script>. The JSON_HEX_* flags encode < > & ' "
// so that user content (e.g. a PGN containing </script>) cannot end the script element.
function pgn_viewer_js_encode($value): string {
    return (string) wp_json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function pgn_viewer_render($attributes, $content = '', string $mode = 'pgnView'): string {
    $attributes = is_array($attributes) ? $attributes : [];
    $content = (string) $content;

    // Only the viewer modes of PgnViewerJS are allowed as function name.
    $allowed_modes = ['pgnView', 'pgnBoard', 'pgnEdit', 'pgnPrint'];
    if (!in_array($mode, $allowed_modes, true)) {
        $mode = 'pgnView';
    }

    // Extract block attributes
    $position = $attributes['position'] ?? $attributes['fen'] ?? ''; // Allow 'fen' as alias for 'position'
    $layout = $attributes['layout'] ?? 'left';
    $orientation = $attributes['orientation'] ?? 'white';
    $piecestyle = $attributes['piecestyle'] ?? 'merida';
    $theme = $attributes['theme'] ?? 'zeit';
    $boardsize = $attributes['boardsize'] ?? '400px';
    $width = $attributes['width'] ?? $attributes['size'] ?? '500px'; // Allow 'size' as alias for 'width'
    $movesheight = $attributes['movesheight'] ?? null;
    $moveswidth = $attributes['moveswidth'] ?? null;
    $timertime = $attributes['timertime'] ?? null;
    $notationLayout = $attributes['notationLayout'] ?? 'inline';
    $notation = $attributes['notation'] ?? 'short';
    $headers = $attributes['headers'] ?? true;
    $showCoords = isset($attributes['showCoords']) ? filter_var($attributes['showCoords'], FILTER_VALIDATE_BOOLEAN) : true;
    $coordsInner = isset($attributes['coordsInner']) ? filter_var($attributes['coordsInner'], FILTER_VALIDATE_BOOLEAN) : true;
    $coordsFactor = $attributes['coordsFactor'] ?? 1;
    $coordsFontSize = $attributes['coordsFontSize'] ?? null;
    $figurine = $attributes['figurine'] ?? '';
    $locale = $attributes['locale'] ?? 'en';
    $resizable = $attributes['resizable'] ?? true;
    $colorMarker = $attributes['colorMarker'] ?? null;

    // Unique ID for the viewer element
    $id = (string) ($attributes['id'] ?? pgn_viewer_generate_id());

    // Build config options passed to the viewer
    $config = array_filter([
        'position' => $position,
        'orientation' => $orientation,
        'pieceStyle' => $piecestyle,
        'theme' => $theme,
        'boardSize' => $boardsize,
        'width' => $width,
        'movesHeight' => $movesheight,
        'movesWidth' => $moveswidth,
        'notationLayout' => $notationLayout,
        'timerTime' => $timertime,
        'notation' => $notation,
        'headers' => $headers,
        'showCoords' => $showCoords,
        'coordsInner' => $coordsInner,
        'coordsFactor' => $coordsFactor,
        'coordsFontSize' => $coordsFontSize,
        'layout' => $layout,
        'figurine' => $figurine,
        'locale' => $locale,
        'resizable' => $resizable,
        'colorMarker' => $colorMarker,
    ], function ($value) { return $value !== null && $value !== ''; });
    // The PGN is always passed, also when empty (as before).
    $config['pgn'] = $content;

    // Render the PGN Viewer block. All dynamic values in the script are JSON-encoded with
    // pgn_viewer_js_encode(), the id in the HTML attribute with esc_attr().
    return sprintf(
        '<div id="%s" class="pgn-viewer-block-wrapper"></div>
            <script type="application/javascript">
            document.addEventListener("DOMContentLoaded", function() {
                if (typeof initPGNV === "function") {
                    initPGNV(%s, %s, %s);
                } else {
                    console.error("initPGNV function not found");
                }
            });
            </script>',
        esc_attr($id),
        pgn_viewer_js_encode($mode),
        pgn_viewer_js_encode($id),
        pgn_viewer_js_encode($config)
    );
}

// Shortcode callbacks. WordPress passes '' as attributes when a shortcode has none,
// and null as content for self-closing shortcodes, so the parameters are not typed.
function pgn_viewer_shortcode($atts, $content = null): string {
    $content = html_entity_decode((string) $content, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // Convert smart quotes to straight quotes and handle ellipsis
    $content = preg_replace(
        array('/\x{201C}|\x{201D}/u', '/\x{2018}|\x{2019}/u', '/\x{2026}/u'),
        array('"', "'", '...'),
        $content
    );

    // Clean up common issues
    $content = str_replace(array('<br />', '<br>', '<p>', '</p>'), ' ', $content);
    $content = preg_replace('/\s+/', ' ', $content);
    $content = trim($content);

    // Now render the PGN viewer
    return pgn_viewer_render($atts, $content, 'pgnView');
}
add_shortcode('pgnv', 'pgn_viewer_shortcode');

function pgn_board_shortcode($attributes, $content = null): string {
    return pgn_viewer_render($attributes, (string) $content, 'pgnBoard');
}

function pgn_edit_shortcode($attributes, $content = null): string {
    return pgn_viewer_render($attributes, pgn_viewer_cleanup_pgn((string) $content), 'pgnEdit');
}

function pgn_print_shortcode($attributes, $content = null): string {
    return pgn_viewer_render($attributes, pgn_viewer_cleanup_pgn((string) $content), 'pgnPrint');
}
add_shortcode('pgnb', 'pgn_board_shortcode');
add_shortcode('pgne', 'pgn_edit_shortcode');
add_shortcode('pgnp', 'pgn_print_shortcode');

// Utility: PGN Cleaning
function pgn_viewer_cleanup_pgn(string $string): string {
    // First, decode HTML entities
    $string = html_entity_decode($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $search = [
        '…', '...', '&#8230;', '&#8201;', '&#8221;', '&#8220;', '&#8222;', '“', '”',
        "\r\n", "\n", "\r", '<br />', '<br>', '<p>', '</p>', '&nbsp;'
    ];
    $replace = [
        '...', '...', '...', '"', '"', '"', '"', '"', '"',
        ' ', ' ', ' ', '', '', '', '', ' '
    ];
    $string = str_replace($search, $replace, $string);
    return trim(preg_replace('/\s+/', ' ', $string));
}

// Generate a unique element id
function pgn_viewer_generate_id(): string {
    return 'id' . wp_generate_uuid4();
}

// Register (not enqueue) the block editor assets. They are attached to the block in
// pgn_viewer_register_block(), so WordPress loads them only in the block editor, also inside the
// iframe editor, and not on the public site.
function pgnv_block_assets(): void {
    // Styles of the block form in the editor
    wp_register_style('pgnviewerjs-editor-style', plugins_url('css/pgnv_styles.css', __FILE__), [], PGNVJS_VERSION);

    $deps = ['wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-components'];
    // js/index.js is built with the automatic JSX runtime (see build/index.asset.php), available since WP 6.6.
    if (wp_script_is('react-jsx-runtime', 'registered')) {
        $deps[] = 'react-jsx-runtime';
    }
    wp_register_script('pgnviewerjs-editor', plugins_url('js/index.js', __FILE__), $deps, PGNVJS_VERSION, true);
}

// Registration of element block
function pgn_viewer_register_block() {
    if (function_exists('register_block_type')) {
        pgnv_block_assets();
        register_block_type('pgn-viewer/block-editor', array(
            'api_version' => 3,
            'editor_script' => 'pgnviewerjs-editor',
            'editor_style' => 'pgnviewerjs-editor-style',
            'render_callback' => 'pgn_viewer_render_block'
        ));
    }
}
add_action('init', 'pgn_viewer_register_block');

function pgn_viewer_render_block($attributes, $content) {
    $mode = $attributes['mode'] ?? 'view';
    $jsFunction = 'pgn' . ucfirst((string) $mode); // pgnView, pgnEdit, pgnPrint or pgnBoard

    // Use content if pgn is not set in attributes
    $pgn = $attributes['pgn'] ?? $content;

    return pgn_viewer_render($attributes, (string) $pgn, $jsFunction);
}
