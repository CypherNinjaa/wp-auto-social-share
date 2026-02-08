<?php
/**
 * Instagram sharing class for WP Auto Social Share.
 *
 * Handles publishing posts to an Instagram Business/Creator account
 * via the Meta Graph API (Content Publishing API).
 *
 * @package WP_Auto_Social_Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPASS_Instagram extends WPASS_Meta_API {

    /**
     * Instagram Business Account ID.
     *
     * @var string
     */
    private $instagram_id;

    /**
     * Constructor.
     */
    public function __construct() {
        parent::__construct();
        $this->instagram_id = get_option( 'wpass_instagram_id', '' );
    }

    /**
     * Check if Instagram sharing is enabled and configured.
     *
     * @return bool
     */
    public function is_enabled() {
        return get_option( 'wpass_instagram_enabled', '0' ) === '1'
            && ! empty( $this->instagram_id )
            && $this->is_configured();
    }

    /**
     * Share a post to Instagram.
     *
     * Instagram Content Publishing API requires an image.
     * This uses the post's featured image.
     *
     * @param int $post_id The WordPress post ID.
     * @return array|WP_Error API response or error.
     */
    public function share( $post_id ) {
        if ( ! $this->is_enabled() ) {
            return new WP_Error( 'wpass_ig_disabled', 'Instagram sharing is not enabled or not properly configured.' );
        }

        $image_url = get_the_post_thumbnail_url( $post_id, 'large' );
        if ( ! $image_url ) {
            WPASS_Logger::error( sprintf( 'Post #%d has no featured image. Instagram requires an image to publish.', $post_id ) );
            update_post_meta( $post_id, '_wpass_ig_error', 'No featured image found. Instagram requires an image.' );
            return new WP_Error( 'wpass_ig_no_image', 'Instagram requires a featured image on the post.' );
        }

        $caption = $this->build_caption( $post_id );

        WPASS_Logger::info( sprintf( 'Sharing post #%d to Instagram account %s', $post_id, $this->instagram_id ) );

        // Step 1: Create a media container
        $container = $this->create_media_container( $image_url, $caption );
        if ( is_wp_error( $container ) ) {
            WPASS_Logger::error( sprintf( 'Failed to create Instagram media container for post #%d: %s', $post_id, $container->get_error_message() ) );
            update_post_meta( $post_id, '_wpass_ig_error', $container->get_error_message() );
            return $container;
        }

        $container_id = $container['id'] ?? '';
        if ( empty( $container_id ) ) {
            WPASS_Logger::error( 'Instagram media container created but no ID returned.' );
            return new WP_Error( 'wpass_ig_no_container_id', 'Media container created but no ID returned.' );
        }

        WPASS_Logger::debug( 'Media container created: ' . $container_id );

        // Step 2: Wait for the container to be ready (poll status)
        $ready = $this->wait_for_container( $container_id );
        if ( is_wp_error( $ready ) ) {
            update_post_meta( $post_id, '_wpass_ig_error', $ready->get_error_message() );
            return $ready;
        }

        // Step 3: Publish the media container
        $result = $this->publish_container( $container_id );

        if ( is_wp_error( $result ) ) {
            WPASS_Logger::error( sprintf( 'Failed to publish Instagram post for post #%d: %s', $post_id, $result->get_error_message() ) );
            update_post_meta( $post_id, '_wpass_ig_error', $result->get_error_message() );
        } else {
            WPASS_Logger::info( sprintf( 'Successfully shared post #%d to Instagram. Media ID: %s', $post_id, $result['id'] ?? 'unknown' ) );
            update_post_meta( $post_id, '_wpass_ig_shared', current_time( 'mysql' ) );
            update_post_meta( $post_id, '_wpass_ig_media_id', $result['id'] ?? '' );
            delete_post_meta( $post_id, '_wpass_ig_error' );
        }

        return $result;
    }

    /**
     * Create an Instagram media container.
     *
     * @param string $image_url The publicly accessible image URL.
     * @param string $caption   The caption for the post.
     * @return array|WP_Error
     */
    private function create_media_container( $image_url, $caption ) {
        return $this->post( '/' . $this->instagram_id . '/media', array(
            'image_url' => $image_url,
            'caption'   => $caption,
        ) );
    }

    /**
     * Wait for a media container to be ready for publishing.
     *
     * @param string $container_id The media container ID.
     * @param int    $max_attempts Maximum polling attempts.
     * @param int    $interval     Seconds between polls.
     * @return true|WP_Error
     */
    private function wait_for_container( $container_id, $max_attempts = 10, $interval = 5 ) {
        for ( $i = 0; $i < $max_attempts; $i++ ) {
            $status = $this->get( '/' . $container_id, array(
                'fields' => 'status_code',
            ) );

            if ( is_wp_error( $status ) ) {
                return $status;
            }

            $status_code = $status['status_code'] ?? '';

            if ( $status_code === 'FINISHED' ) {
                return true;
            }

            if ( $status_code === 'ERROR' ) {
                return new WP_Error( 'wpass_ig_container_error', 'Instagram media container processing failed.' );
            }

            WPASS_Logger::debug( sprintf( 'Container %s status: %s (attempt %d/%d)', $container_id, $status_code, $i + 1, $max_attempts ) );

            sleep( $interval );
        }

        return new WP_Error( 'wpass_ig_timeout', 'Timed out waiting for Instagram media container to process.' );
    }

    /**
     * Publish a media container to Instagram.
     *
     * @param string $container_id The media container ID.
     * @return array|WP_Error
     */
    private function publish_container( $container_id ) {
        return $this->post( '/' . $this->instagram_id . '/media_publish', array(
            'creation_id' => $container_id,
        ) );
    }

    /**
     * Get the linked Instagram Business Account ID from a Facebook Page.
     *
     * @param string $page_id The Facebook Page ID.
     * @return string|WP_Error The Instagram account ID or error.
     */
    public function get_instagram_account_from_page( $page_id ) {
        $result = $this->get( '/' . $page_id, array(
            'fields' => 'instagram_business_account',
        ) );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        if ( isset( $result['instagram_business_account']['id'] ) ) {
            return $result['instagram_business_account']['id'];
        }

        return new WP_Error( 'wpass_ig_not_linked', 'No Instagram Business Account linked to this Facebook Page.' );
    }
}
