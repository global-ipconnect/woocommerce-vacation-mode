<?php
/**
 * Plugin Name: Vacation Mode
 * Description: Disables purchases of all physical products that require shipping. Virtual and downloadable products remain purchasable.
 * Version: 1.0.1
 * Author: Global IPconnect
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check if vacation mode is enabled (optional future setting).
 */
function vm_is_vacation_mode_enabled() {
    // You can make this configurable later via settings.
    return true;
}

/**
 * Disable Add to Cart button for physical (non-virtual) products.
 */
add_filter( 'woocommerce_is_purchasable', function( $purchasable, $product ) {
    if ( ! vm_is_vacation_mode_enabled() ) {
        return $purchasable;
    }

    if ( ! $product->is_virtual() && ! $product->is_downloadable() ) {
        return false;
    }

    return $purchasable;
}, 10, 2 );

/**
 * Replace Add to Cart button text with "Unavailable during vacation".
 */
add_filter( 'woocommerce_product_single_add_to_cart_text', function( $text ) {
    global $product;
    if ( vm_is_vacation_mode_enabled() && ! $product->is_virtual() && ! $product->is_downloadable() ) {
        return __( 'Unavailable During Vacation', 'vacation-mode' );
    }
    return $text;
});

add_filter( 'woocommerce_product_add_to_cart_text', function( $text, $product ) {
    if ( vm_is_vacation_mode_enabled() && ! $product->is_virtual() && ! $product->is_downloadable() ) {
        return __( 'Unavailable', 'vacation-mode' );
    }
    return $text;
}, 10, 2 );

/**
 * Prevent physical items from being added to cart by any means.
 */
add_filter( 'woocommerce_add_to_cart_validation', function( $valid, $product_id ) {
    if ( ! vm_is_vacation_mode_enabled() ) {
        return $valid;
    }

    $product = wc_get_product( $product_id );

    if ( $product && ! $product->is_virtual() && ! $product->is_downloadable() ) {
        wc_add_notice( __( 'This product is temporarily unavailable during vacation.', 'vacation-mode' ), 'error' );
        return false;
    }

    return $valid;
}, 10, 2 );

/**
 * Optional: Remove any physical products already in the cart when vacation mode activates.
 */
add_action( 'woocommerce_before_calculate_totals', function( $cart ) {
    if ( ! vm_is_vacation_mode_enabled() ) {
        return;
    }

    foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
        $product = $cart_item['data'];
        if ( $product && ! $product->is_virtual() && ! $product->is_downloadable() ) {
            $cart->remove_cart_item( $cart_item_key );
        }
    }
});

