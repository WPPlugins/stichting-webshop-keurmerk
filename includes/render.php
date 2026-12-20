<?php
/**
 * Bouwt de front-end HTML. Pure functie: alle context komt binnen als parameter.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function webshop_keurmerk_badge_html( $member_id, $logo_url, $widget_code = '' ) {
    $member_id = trim( (string) $member_id );
    if ( '' === $member_id ) {
        return '';
    }
    $link  = 'https://www.keurmerk.info/webwinkel/?key=' . rawurlencode( $member_id );
    $html  = '<div class="webshop-keurmerk-badge">';
    $html .= '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener nofollow">';
    $html .= '<img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr__( 'Webshop Keurmerk', 'stichting-webshop-keurmerk' ) . '" width="140" loading="lazy" style="max-width:140px;height:auto;" />';
    $html .= '</a>';
    if ( '' !== trim( (string) $widget_code ) ) {
        $html .= '<div class="webshop-keurmerk-widget">' . $widget_code . '</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Zet op een productpagina het artikelnummer in de zijbalk- of popupcode, zodat
 * de widget ook de beoordelingen van dat artikel toont. Pure functie.
 *
 * Alleen de scripttag van keurmerk-zijbalk.js op (een subdomein van) keurmerk.info
 * wordt aangevuld, en alleen als er nog geen data-product in staat: wat de winkel
 * zelf heeft ingevuld blijft staan. Zonder bruikbaar nummer (leeg of langer dan
 * 100 tekens) komt de code ongewijzigd terug.
 */
function webshop_keurmerk_widget_with_product( $widget_code, $product_id ) {
    $widget_code = (string) $widget_code;
    if ( ! is_scalar( $product_id ) ) {
        return $widget_code;
    }
    $id = trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', strip_tags( (string) $product_id ) ) );
    $length = function_exists( 'mb_strlen' ) ? mb_strlen( $id, 'UTF-8' ) : strlen( $id );
    if ( '' === $id || $length > 100 || false === stripos( $widget_code, 'keurmerk-zijbalk.js' ) ) {
        return $widget_code;
    }
    $attr   = ' data-product="' . htmlspecialchars( $id, ENT_QUOTES, 'UTF-8' ) . '"';
    $result = preg_replace_callback(
        '/<script\b[^>]*>/i',
        function ( $m ) use ( $attr ) {
            $tag = $m[0];
            if ( ! preg_match( '/\ssrc\s*=\s*(["\'])https:\/\/([a-z0-9.-]+\.)?keurmerk\.info\/[^"\']*keurmerk-zijbalk\.js[^"\']*\1/i', $tag ) ) {
                return $tag;
            }
            if ( preg_match( '/\sdata-product\s*=/i', $tag ) ) {
                return $tag;
            }
            return preg_replace( '/\s*\/?>$/', $attr . '>', $tag, 1 );
        },
        $widget_code
    );
    return is_string( $result ) ? $result : $widget_code;
}
