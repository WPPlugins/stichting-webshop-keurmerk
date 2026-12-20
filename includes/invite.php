<?php
/**
 * Review-uitnodigingen voor WooCommerce-bestellingen.
 *
 * Krijgt een bestelling een van de gekozen statussen, dan vraagt de plugin
 * bij Webshop Keurmerk een review-uitnodiging aan voor het e-mailadres van
 * de klant. Staat uit zolang er geen API-sleutel is ingevuld.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Bekende WooCommerce-statussen, of een lege lijst zonder WooCommerce. */
function webshop_keurmerk_known_statuses() {
    return function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
}

add_action( 'woocommerce_order_status_changed', 'webshop_keurmerk_on_status_changed', 10, 3 );
function webshop_keurmerk_on_status_changed( $order_id, $from, $to ) {
    $options = webshop_keurmerk_get_options();
    if ( ! webshop_keurmerk_should_invite( $options['invite_api_key'], $order_id, $from, $to, (array) $options['invite_statuses'] ) ) {
        return;
    }
    // Op de achtergrond, zodat het opslaan van de bestelling niet wacht op keurmerk.info.
    if ( function_exists( 'as_enqueue_async_action' ) ) {
        as_enqueue_async_action( 'webshop_keurmerk_send_invite', array( (int) $order_id ), 'stichting-webshop-keurmerk' );
        return;
    }
    webshop_keurmerk_send_invite( (int) $order_id );
}

/**
 * Het eerste artikel van de bestelling, voor de productreview.
 *
 * Een bestelling krijgt een uitnodiging, ook met meerdere artikelen: het
 * eerste artikel op de bon gaat mee. Het productId is het artikelnummer (SKU)
 * van het hoofdproduct, en zonder SKU het product-ID. Dat is hetzelfde nummer
 * dat de winkel bij data-product in de widgetcode zet.
 *
 * @return array Leeg, of productId met eventueel productName.
 */
function webshop_keurmerk_first_item_product( $order ) {
    $fields = array();
    foreach ( (array) $order->get_items() as $item ) {
        if ( ! is_object( $item ) || ! method_exists( $item, 'get_product_id' ) ) {
            continue;
        }
        $product_id = (int) $item->get_product_id();
        $product    = ( $product_id > 0 && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : null;
        $id         = $product ? (string) $product->get_sku() : '';
        if ( '' === trim( $id ) && $product_id > 0 ) {
            $id = (string) $product_id;
        }
        $fields = webshop_keurmerk_invite_product( $id, $item->get_name() );
        break; // Alleen het eerste artikel.
    }
    if ( function_exists( 'apply_filters' ) ) {
        /**
         * Pas de productvelden aan, of geef een lege array terug om ze weg te laten.
         *
         * @param array    $fields Leeg, of productId met eventueel productName.
         * @param WC_Order $order  De bestelling.
         */
        $fields = (array) apply_filters( 'webshop_keurmerk_invite_product', $fields, $order );
    }
    return $fields;
}

add_action( 'webshop_keurmerk_send_invite', 'webshop_keurmerk_send_invite' );
function webshop_keurmerk_send_invite( $order_id ) {
    if ( ! function_exists( 'wc_get_order' ) ) {
        return;
    }
    $order = wc_get_order( $order_id );
    if ( ! $order || 'sent' === $order->get_meta( '_webshop_keurmerk_invite' ) ) {
        return;
    }
    $options = webshop_keurmerk_get_options();
    $claim   = 'webshop_keurmerk_invite_claim_' . (int) $order_id;
    $lang    = webshop_keurmerk_invite_language( $options['invite_language'], $order->get_billing_country() );

    $result = webshop_keurmerk_process_invite(
        $options['invite_api_key'],
        $order->get_billing_email(),
        $lang,
        function () use ( $claim ) {
            // add_option faalt als de optie al bestaat: zo krijgt maar een proces de claim.
            return add_option( $claim, time(), '', 'no' );
        },
        function () use ( $claim ) {
            delete_option( $claim );
        },
        function ( $url, $json ) {
            $r = wp_remote_post(
                $url,
                array(
                    'timeout'    => 8,
                    'headers'    => array( 'Content-Type' => 'application/json' ),
                    'body'       => $json,
                    'user-agent' => 'WebshopKeurmerk-WooCommerce/' . WEBSHOP_KEURMERK_VERSION,
                )
            );
            return array( 'code' => is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r ) );
        },
        webshop_keurmerk_first_item_product( $order )
    );

    if ( 'sent' === $result ) {
        $order->update_meta_data( '_webshop_keurmerk_invite', 'sent' );
        $order->add_order_note( __( 'Webshop Keurmerk: review-uitnodiging aangevraagd. Webshop Keurmerk verstuurt de uitnodiging met de wachttijd uit je ledenportaal.', 'stichting-webshop-keurmerk' ) );
        $order->save();
        delete_option( $claim );
    } elseif ( 0 === strpos( $result, 'failed:' ) ) {
        /* translators: %s: HTTP-statuscode of 0 bij geen verbinding */
        $order->add_order_note( sprintf( __( 'Webshop Keurmerk: review-uitnodiging kon niet worden aangevraagd (code %s). Controleer de API-sleutel in Instellingen, Webshop Keurmerk.', 'stichting-webshop-keurmerk' ), substr( $result, 7 ) ) );
    }
}
