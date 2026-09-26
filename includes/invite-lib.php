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

/**
 * Claimen, versturen, bij fout de claim vrijgeven.
 * Geeft 'skipped' (geen geldig e-mailadres of sleutel), 'duplicate', 'sent' of 'failed:<code>'.
 */
function webshop_keurmerk_process_invite( $api_key, $email, $language, $claim, $release, $http_post ) {
    $email   = trim( (string) $email );
    $api_key = webshop_keurmerk_sanitize_api_key( $api_key );
    if ( false === filter_var( $email, FILTER_VALIDATE_EMAIL ) || '' === $api_key ) {
        return 'skipped';
    }
    if ( ! call_user_func( $claim ) ) {
        return 'duplicate';
    }
    $json = json_encode( array(
        'apiKey'         => $api_key,
        'language'       => ( 'nl' === $language ) ? 'nl' : 'en',
        'emailAddresses' => array( $email ),
    ) );
    $res  = call_user_func( $http_post, WEBSHOP_KEURMERK_INVITE_ENDPOINT, $json );
    $code = ( is_array( $res ) && isset( $res['code'] ) ) ? (int) $res['code'] : 0;
    if ( 202 === $code || 200 === $code ) {
        return 'sent';
    }
    call_user_func( $release );
    return 'failed:' . $code;
}
