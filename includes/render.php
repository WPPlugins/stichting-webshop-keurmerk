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
