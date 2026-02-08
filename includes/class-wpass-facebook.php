<?php
/**
 * Facebook sharing class for WP Auto Social Share.
 *
 * Handles publishing posts to a Facebook Page.
 *
 * @package WP_Auto_Social_Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPASS_Facebook extends WPASS_Meta_API {

    /**
     * Facebook Page ID.
     *
     * @var string
     */
    private $page_id;

    /**
     * Page access token (may differ from user token).
     *
     * @var string
     */
    private $page_access_token;

    /**
     * Constructor.
     */
    public function __construct() {
        parent::__construct();
        $this->page_id           = get_option( 'wpass_page_id', '' );
        $this->page_access_token = get_option( 'wpass_page_access_token', '' );
    }

    /**
     * Check if Facebook sharing is enabled and configured.
     *
     * @return bool
     */
    public function is_enabled() {
        return get_option( 'wpass_facebook_enabled', '0' ) === '1'
            && ! empty( $this->page_id )
            && ( ! empty( $this->page_access_token ) || $this->is_configured() );
    }

    /**
     * Share a post to the Facebook Page.
     *
     * @param int $post_id The WordPress post ID.
     * @return array|WP_Error API response or error.
     */
    public function share( $post_id ) {
        if ( ! $this->is_enabled() ) {
            return new WP_Error( 'wpass_fb_disabled', 'Facebook sharing is not enabled or not properly configured.' );
        }

        $caption = $this->build_caption( $post_id );
        $link    = get_permalink( $post_id );

        WPASS_Logger::info( sprintf( 'Sharing post #%d to Facebook Page %s', $post_id, $this->page_id ) );

        // Use page access token if available, otherwise fall back to user token
        $token = ! empty( $this->page_access_token ) ? $this->page_access_token : $this->access_token;

        $endpoint = '/' . $this->page_id . '/feed';

        $body = array(
            'message'      => $caption,
            'link'         => $link,
            'access_token' => $token,
        );

        // Add featured image if available
        $thumbnail_url = get_the_post_thumbnail_url( $post_id, 'large' );
        if ( $thumbnail_url ) {
            $body['picture'] = $thumbnail_url;
        }

        $url = $this->api_base . $endpoint;

        $response = wp_remote_post( $url, array(
            'timeout' => 30,
            'body'    => $body,
            'headers' => array(
                'Accept' => 'application/json',
            ),
        ) );

        $result = $this->parse_response( $response );

        if ( is_wp_error( $result ) ) {
            WPASS_Logger::error( sprintf( 'Failed to share post #%d to Facebook: %s', $post_id, $result->get_error_message() ) );
            update_post_meta( $post_id, '_wpass_fb_error', $result->get_error_message() );
        } else {
            WPASS_Logger::info( sprintf( 'Successfully shared post #%d to Facebook. Post ID: %s', $post_id, $result['id'] ?? 'unknown' ) );
            update_post_meta( $post_id, '_wpass_fb_shared', current_time( 'mysql' ) );
            update_post_meta( $post_id, '_wpass_fb_post_id', $result['id'] ?? '' );
            delete_post_meta( $post_id, '_wpass_fb_error' );
        }

        return $result;
    }

    /**
     * Retrieve the list of pages the user manages.
     *
     * @return array|WP_Error Pages data or error.
     */
    public function get_pages() {
        return $this->get( '/me/accounts', array(
            'fields' => 'id,name,access_token,picture',
        ) );
    }
}
