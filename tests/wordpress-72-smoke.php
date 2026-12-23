<?php
/**
 * Run only in an isolated WordPress 7.2 installation.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit( 1 );
}

global $wp_version, $wp_query;
if ( 0 !== strpos( $wp_version, '7.2' ) || ! class_exists( 'Multi_Favicons' ) ) {
    throw new RuntimeException( 'WordPress 7.2 or the favicon plugin is missing.' );
}

wp_set_current_user( 1 );
$post_id = wp_insert_post( array( 'post_title' => 'Favicon smoke test', 'post_status' => 'publish', 'post_type' => 'post' ) );
if ( is_wp_error( $post_id ) || ! $post_id ) {
    throw new RuntimeException( 'Could not create a test post.' );
}

$plugin = new Multi_Favicons();
$good_url = 'https://example.invalid/icon.png?x=1&y=2';
$_POST = array( 'multi_favicon_nonce_field' => wp_create_nonce( 'multi_favicon_nonce' ), 'custom_favicon_url' => $good_url );
$plugin->save_favicon_meta( $post_id );
if ( $good_url !== get_post_meta( $post_id, '_custom_favicon', true ) ) {
    throw new RuntimeException( 'A valid favicon URL was not saved.' );
}

$wp_query = new WP_Query( array( 'p' => $post_id ) );
$wp_query->the_post();
ob_start();
$plugin->output_favicon();
$head = ob_get_clean();
wp_reset_postdata();
if ( false === strpos( $head, 'https://example.invalid/icon.png?x=1&#038;y=2' ) ) {
    throw new RuntimeException( 'The favicon URL was not escaped in the page head.' );
}

$subscriber_id = wp_create_user( 'favicon_subscriber', wp_generate_password(), 'favicon-subscriber@example.invalid' );
if ( is_wp_error( $subscriber_id ) ) {
    throw new RuntimeException( 'Could not create a subscriber.' );
}
wp_set_current_user( $subscriber_id );
$_POST = array( 'multi_favicon_nonce_field' => wp_create_nonce( 'multi_favicon_nonce' ), 'custom_favicon_url' => 'https://example.invalid/unauthorized.png' );
$plugin->save_favicon_meta( $post_id );
if ( $good_url !== get_post_meta( $post_id, '_custom_favicon', true ) ) {
    throw new RuntimeException( 'A subscriber changed another user’s favicon.' );
}

wp_set_current_user( 1 );
$_POST = array( 'custom_favicon_url' => 'https://example.invalid/no-nonce.png' );
$plugin->save_favicon_meta( $post_id );
if ( $good_url !== get_post_meta( $post_id, '_custom_favicon', true ) ) {
    throw new RuntimeException( 'A request without a nonce changed the favicon.' );
}

foreach ( array( 'javascript:alert(1)', 'data:image/png;base64,AAAA', array( 'https://example.invalid/icon.png' ) ) as $invalid_url ) {
    $_POST = array( 'multi_favicon_nonce_field' => wp_create_nonce( 'multi_favicon_nonce' ), 'custom_favicon_url' => $invalid_url );
    $plugin->save_favicon_meta( $post_id );
    if ( $good_url !== get_post_meta( $post_id, '_custom_favicon', true ) ) {
        throw new RuntimeException( 'Invalid input changed the existing favicon.' );
    }
}

$_POST = array( 'multi_favicon_nonce_field' => wp_create_nonce( 'multi_favicon_nonce' ), 'custom_favicon_url' => '' );
$plugin->save_favicon_meta( $post_id );
if ( '' !== get_post_meta( $post_id, '_custom_favicon', true ) ) {
    throw new RuntimeException( 'An explicit removal did not clear the favicon.' );
}

echo 'WordPress ' . $wp_version . ' favicon security and compatibility checks passed.' . PHP_EOL;
