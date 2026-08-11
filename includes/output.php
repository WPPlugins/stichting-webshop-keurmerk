<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function webshop_keurmerk_get_options() {
    $options = get_option( 'webshop_keurmerk_options', webshop_keurmerk_default_options() );
    return is_array( $options ) ? array_merge( webshop_keurmerk_default_options(), $options ) : webshop_keurmerk_default_options();
}

/**
 * Toegestane HTML voor de widgetcode-uitvoer, gelijk aan de allowlist
 * waarmee de widgetcode al bij het opslaan is gesanitized (sanitize.php).
 */
function webshop_keurmerk_widget_allowed_html() {
    return array(
        'div'    => array(
            'class'    => true,
            'id'       => true,
            'style'    => true,
            'data-id'  => true,
            'data-key' => true,
        ),
        'span'   => array(
            'class' => true,
            'id'    => true,
            'style' => true,
        ),
        'a'      => array(
            'href'   => true,
            'class'  => true,
            'id'     => true,
            'target' => true,
            'rel'    => true,
            'style'  => true,
            'title'  => true,
        ),
        'img'    => array(
            'src'     => true,
            'alt'     => true,
            'width'   => true,
            'height'  => true,
            'class'   => true,
            'id'      => true,
            'style'   => true,
            'loading' => true,
            'title'   => true,
        ),
        'p'      => array(
            'class' => true,
            'id'    => true,
            'style' => true,
        ),
        'br'     => array(),
        'script' => array(
            'src' => true,
            'id'  => true,
        ),
        'iframe' => array(
            'src'         => true,
            'width'       => true,
            'height'      => true,
            'frameborder' => true,
            'scrolling'   => true,
            'style'       => true,
            'class'       => true,
            'id'          => true,
            'title'       => true,
        ),
    );
}

function webshop_keurmerk_frontend_html() {
    $options = webshop_keurmerk_get_options();
    if ( '' === $options['member_id'] ) {
        return '';
    }
    $html = webshop_keurmerk_badge_html(
        $options['member_id'],
        WEBSHOP_KEURMERK_URL . 'assets/keurmerk-logo.png',
        $options['widget_code']
    );
    return wp_kses( $html, webshop_keurmerk_widget_allowed_html() );
}

add_action( 'wp_footer', 'webshop_keurmerk_output_footer' );
function webshop_keurmerk_output_footer() {
    $options = webshop_keurmerk_get_options();
    if ( empty( $options['show_footer'] ) ) {
        return;
    }
    // Uitvoer is al geëscaped via wp_kses() in webshop_keurmerk_frontend_html().
    echo webshop_keurmerk_frontend_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

add_shortcode( 'webshop-keurmerk', 'webshop_keurmerk_frontend_html' );

add_action( 'init', 'webshop_keurmerk_register_block' );
function webshop_keurmerk_register_block() {
    if ( ! function_exists( 'register_block_type' ) ) {
        return;
    }
    wp_register_script(
        'webshop-keurmerk-block',
        WEBSHOP_KEURMERK_URL . 'blocks/badge.js',
        array( 'wp-blocks', 'wp-element' ),
        WEBSHOP_KEURMERK_VERSION,
        true
    );
    register_block_type(
        'webshop-keurmerk/badge',
        array(
            'editor_script'   => 'webshop-keurmerk-block',
            'render_callback' => 'webshop_keurmerk_frontend_html',
        )
    );
}
