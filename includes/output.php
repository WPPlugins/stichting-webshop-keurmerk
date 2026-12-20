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
            'src'          => true,
            'id'           => true,
            'data-webshop' => true,
            'data-vorm'    => true,
            'data-kant'    => true,
            'data-product' => true,
            'defer'        => true,
            'async'        => true,
            'charset'      => true,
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

/**
 * Vraagt bij keurmerk.info op of dit lidnummer nog een actieve/goedgekeurde
 * aansluiting heeft, met caching zodat dit niet bij elke paginaweergave
 * hoeft te worden opgevraagd.
 *
 * Faalt bewust "closed": als de check niet vers uitgevoerd kan worden
 * (timeout, netwerkfout, onverwachte respons), wordt het lidmaatschap als
 * niet-actief beschouwd zodat het keurmerk nooit ongeverifieerd getoond
 * wordt. Een eerder succesvol resultaat blijft 1 uur uit de transient-cache
 * komen; pas bij het verlopen daarvan wordt opnieuw live gecontroleerd.
 */
function webshop_keurmerk_member_is_active( $member_id ) {
    $member_id = trim( (string) $member_id );
    if ( '' === $member_id ) {
        return false;
    }

    $transient_key = 'wk_member_active_' . $member_id;
    $cached        = get_transient( $transient_key );
    if ( false !== $cached ) {
        return '1' === $cached;
    }

    $active   = false;
    $endpoint = 'https://www.keurmerk.info/wp-json/keurmerk/v1/member-status?key=' . rawurlencode( $member_id ) . '&platform=woocommerce';
    $response = wp_remote_get( $endpoint, array( 'timeout' => 5 ) );

    if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( is_array( $body ) && ! empty( $body['active'] ) ) {
            $active = true;
        }
    }

    set_transient( $transient_key, $active ? '1' : '0', 3600 );
    return $active;
}

/**
 * Het artikelnummer van de productpagina die nu getoond wordt, of '' op elke andere pagina.
 *
 * Zelfde regel als bij de review-uitnodiging: het artikelnummer (SKU) van het
 * hoofdproduct, en zonder SKU het product-ID. Zo hoort de beoordeling die een klant
 * via de uitnodiging geeft bij het artikel dat de widget op deze pagina toont.
 */
function webshop_keurmerk_page_product_id() {
    $id = '';
    if ( function_exists( 'is_product' ) && function_exists( 'wc_get_product' ) && is_product() ) {
        $product_id = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
        $product    = $product_id > 0 ? wc_get_product( $product_id ) : null;
        if ( $product && is_object( $product ) && method_exists( $product, 'get_sku' ) ) {
            $id = trim( (string) $product->get_sku() );
        }
        if ( '' === $id && $product_id > 0 ) {
            $id = (string) $product_id;
        }
    }
    if ( function_exists( 'apply_filters' ) ) {
        /**
         * Pas het artikelnummer voor de widget aan, of geef '' terug om het weg te laten.
         *
         * @param string $id Artikelnummer (SKU) of product-ID, of '' buiten een productpagina.
         */
        $id = (string) apply_filters( 'webshop_keurmerk_page_product_id', $id );
    }
    return $id;
}

function webshop_keurmerk_frontend_html() {
    $options = webshop_keurmerk_get_options();
    if ( '' === $options['member_id'] ) {
        return '';
    }
    if ( ! webshop_keurmerk_member_is_active( $options['member_id'] ) ) {
        return '';
    }
    $html = webshop_keurmerk_badge_html(
        $options['member_id'],
        WEBSHOP_KEURMERK_URL . 'assets/keurmerk-logo.png',
        webshop_keurmerk_widget_with_product( $options['widget_code'], webshop_keurmerk_page_product_id() )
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
