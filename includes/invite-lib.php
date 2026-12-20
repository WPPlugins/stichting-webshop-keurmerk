<?php
/**
 * Pure regels voor review-uitnodigingen. Geen WordPress-afhankelijkheden,
 * zodat ze los testbaar zijn.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'WEBSHOP_KEURMERK_INVITE_ENDPOINT' ) ) {
    define( 'WEBSHOP_KEURMERK_INVITE_ENDPOINT', 'https://api.keurmerk.info/v1/reviews/invitations' );
}

function webshop_keurmerk_sanitize_api_key( $value ) {
    return substr( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $value ), 0, 64 );
}

/**
 * Alleen statussen die de winkel kent, zonder 'wc-'-voorvoegsel, uniek.
 *
 * @param mixed $value Ingezonden waarde.
 * @param array $known Bekende statussen (sleutels met of zonder 'wc-').
 */
function webshop_keurmerk_sanitize_statuses( $value, $known ) {
    if ( ! is_array( $value ) ) {
        return array();
    }
    $allowed = array();
    foreach ( array_keys( (array) $known ) as $k ) {
        $allowed[ webshop_keurmerk_strip_wc_prefix( $k ) ] = true;
    }
    $out = array();
    foreach ( $value as $s ) {
        $s = webshop_keurmerk_strip_wc_prefix( preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ) );
        if ( '' !== $s && isset( $allowed[ $s ] ) ) {
            $out[ $s ] = $s;
        }
    }
    return array_values( $out );
}

function webshop_keurmerk_strip_wc_prefix( $status ) {
    $status = (string) $status;
    return 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
}

function webshop_keurmerk_sanitize_language_setting( $value ) {
    return in_array( $value, array( 'auto', 'nl', 'en' ), true ) ? $value : 'auto';
}

/** De API kent alleen nl en en. Automatisch: Nederlands voor NL en BE. */
function webshop_keurmerk_invite_language( $setting, $country ) {
    if ( 'nl' === $setting || 'en' === $setting ) {
        return $setting;
    }
    $c = strtoupper( trim( (string) $country ) );
    return ( 'NL' === $c || 'BE' === $c ) ? 'nl' : 'en';
}

/** Moet deze statuswijziging een uitnodiging opleveren? */
function webshop_keurmerk_should_invite( $api_key, $order_id, $from, $to, $statuses ) {
    if ( '' === webshop_keurmerk_sanitize_api_key( $api_key ) || (int) $order_id <= 0 ) {
        return false;
    }
    $to   = webshop_keurmerk_strip_wc_prefix( $to );
    $from = webshop_keurmerk_strip_wc_prefix( $from );
    if ( $to === $from ) {
        return false;
    }
    return in_array( $to, (array) $statuses, true );
}

/** Lengte in tekens, niet in bytes (een e met trema telt als een). */
function webshop_keurmerk_text_length( $text ) {
    return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}

/** Platte tekst op een regel: geen HTML, geen stuurtekens, geen dubbele spaties. */
function webshop_keurmerk_plain_text( $value ) {
    if ( ! is_scalar( $value ) ) {
        return '';
    }
    $text = html_entity_decode( strip_tags( (string) $value ), ENT_QUOTES, 'UTF-8' );
    $text = preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $text );
    return trim( preg_replace( '/ {2,}/', ' ', (string) $text ) );
}

/**
 * Productvelden voor de uitnodiging (productreview).
 *
 * De API neemt een artikel per aanroep aan: productId (max 100 tekens) en
 * productName (max 255 tekens, alleen samen met productId). Zonder bruikbaar
 * productId komen er geen productvelden mee en blijft het een gewone
 * uitnodiging. Een te lang productId wordt niet afgekapt, want een afgekapt
 * nummer hoort bij geen enkel artikel. Een te lange naam wordt wel ingekort.
 *
 * @return array Leeg, of productId met eventueel productName.
 */
function webshop_keurmerk_invite_product( $id, $name ) {
    $id = webshop_keurmerk_plain_text( $id );
    if ( '' === $id || webshop_keurmerk_text_length( $id ) > 100 ) {
        return array();
    }
    $out  = array( 'productId' => $id );
    $name = webshop_keurmerk_plain_text( $name );
    if ( webshop_keurmerk_text_length( $name ) > 255 ) {
        $name = rtrim( function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 255, 'UTF-8' ) : substr( $name, 0, 255 ) );
    }
    if ( '' !== $name ) {
        $out['productName'] = $name;
    }
    return $out;
}

/**
 * Claimen, versturen, bij fout de claim vrijgeven.
 * Geeft 'skipped' (geen geldig e-mailadres of sleutel), 'duplicate', 'sent' of 'failed:<code>'.
 *
 * @param array $product Optioneel: uitkomst van webshop_keurmerk_invite_product().
 */
function webshop_keurmerk_process_invite( $api_key, $email, $language, $claim, $release, $http_post, $product = array() ) {
    $email   = trim( (string) $email );
    $api_key = webshop_keurmerk_sanitize_api_key( $api_key );
    if ( false === filter_var( $email, FILTER_VALIDATE_EMAIL ) || '' === $api_key ) {
        return 'skipped';
    }
    if ( ! call_user_func( $claim ) ) {
        return 'duplicate';
    }
    $payload = array(
        'apiKey'         => $api_key,
        'language'       => ( 'nl' === $language ) ? 'nl' : 'en',
        'emailAddresses' => array( $email ),
    );
    if ( is_array( $product ) && isset( $product['productId'] ) ) {
        // Nog een keer door de regels, zodat er nooit een te lang of leeg veld meegaat.
        $payload += webshop_keurmerk_invite_product( $product['productId'], isset( $product['productName'] ) ? $product['productName'] : '' );
    }
    $json = json_encode( $payload );
    $res  = call_user_func( $http_post, WEBSHOP_KEURMERK_INVITE_ENDPOINT, $json );
    $code = ( is_array( $res ) && isset( $res['code'] ) ) ? (int) $res['code'] : 0;
    if ( 202 === $code || 200 === $code ) {
        return 'sent';
    }
    call_user_func( $release );
    return 'failed:' . $code;
}
