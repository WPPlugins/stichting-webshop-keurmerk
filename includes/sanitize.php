<?php
/**
 * Pure sanitize-functies. Geen WordPress-afhankelijkheden,
 * zodat ze los testbaar zijn.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function webshop_keurmerk_sanitize_member_id( $value ) {
    return preg_replace( '/\D/', '', (string) $value );
}

function webshop_keurmerk_sanitize_widget_code( $code ) {
    $code = trim( (string) $code );
    if ( '' === $code ) {
        return '';
    }
    $allowed_tags  = array( 'div', 'span', 'a', 'img', 'p', 'br', 'script', 'iframe' );
    $allowed_attrs = array( 'href', 'src', 'class', 'id', 'width', 'height', 'alt', 'title', 'target', 'rel', 'style', 'loading', 'frameborder', 'scrolling', 'data-id', 'data-key', 'data-webshop', 'data-vorm', 'data-kant', 'data-product', 'defer', 'async', 'charset', 'border' );

    $doc = new DOMDocument();
    libxml_use_internal_errors( true );
    $doc->loadHTML( '<?xml encoding="utf-8"?><div id="webshop-keurmerk-root">' . $code . '</div>', LIBXML_NOWARNING | LIBXML_NOERROR );
    libxml_clear_errors();
    $root = $doc->getElementById( 'webshop-keurmerk-root' );
    if ( ! $root ) {
        return '';
    }
    webshop_keurmerk_sanitize_node( $root, $allowed_tags, $allowed_attrs );
    $out = '';
    foreach ( $root->childNodes as $child ) {
        $out .= $doc->saveHTML( $child );
    }
    return trim( $out );
}

function webshop_keurmerk_sanitize_node( $node, $allowed_tags, $allowed_attrs ) {
    $children = array();
    foreach ( $node->childNodes as $c ) {
        $children[] = $c;
    }
    foreach ( $children as $child ) {
        if ( XML_COMMENT_NODE === $child->nodeType ) {
            $node->removeChild( $child );
            continue;
        }
        if ( XML_ELEMENT_NODE !== $child->nodeType ) {
            continue;
        }
        $tag = strtolower( $child->nodeName );
        if ( ! in_array( $tag, $allowed_tags, true ) ) {
            $node->removeChild( $child );
            continue;
        }
        if ( 'script' === $tag || 'iframe' === $tag ) {
            $src    = (string) $child->getAttribute( 'src' );
            $src_ok = (bool) preg_match( '#^https://([a-z0-9-]+\.)*keurmerk\.info/#i', $src );
            $inline = ( 'script' === $tag && '' !== trim( (string) $child->textContent ) );
            if ( ! $src_ok || $inline ) {
                $node->removeChild( $child );
                continue;
            }
        }
        $names = array();
        foreach ( $child->attributes as $attr ) {
            $names[] = $attr->name;
        }
        foreach ( $names as $name ) {
            $lname = strtolower( $name );
            $value = (string) $child->getAttribute( $name );
            if ( ! in_array( $lname, $allowed_attrs, true )
                || 0 === strpos( $lname, 'on' )
                || preg_match( '/^\s*javascript:/i', $value ) ) {
                $child->removeAttribute( $name );
            }
        }
        webshop_keurmerk_sanitize_node( $child, $allowed_tags, $allowed_attrs );
    }
}
