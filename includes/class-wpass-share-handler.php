<?php
/**
 * Share Handler for WP Auto Social Share.
 *
 * Hooks into WordPress publish events and triggers sharing.
 *
 * @package WP_Auto_Social_Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPASS_Share_Handler {

    /**
     * Facebook sharing instance.
     *
     * @var WPASS_Facebook
     */
    private $facebook;

    /**
     * Instagram sharing instance.
     *
     * @var WPASS_Instagram
     */
    private $instagram;

    /**
     * Initialize the share handler and register hooks.
     */
    public function init() {
        add_action( 'transition_post_status', array( $this, 'handle_post_status_change' ), 10, 3 );
    }

    /**
     * Handle post status transitions.
     *
     * Only triggers sharing when a post transitions to 'publish' for the first time.
     *
     * @param string  $new_status New post status.
     * @param string  $old_status Old post status.
     * @param WP_Post $post       The post object.
     */
    public function handle_post_status_change( $new_status, $old_status, $post ) {
        // Only share when transitioning to 'publish' (not on updates)
        if ( $new_status !== 'publish' || $old_status === 'publish' ) {
            return;
        }

        // Only share standard posts (skip pages, custom post types unless filtered)
        $allowed_post_types = apply_filters( 'wpass_allowed_post_types', array( 'post' ) );
        if ( ! in_array( $post->post_type, $allowed_post_types, true ) ) {
            return;
        }

        // Check if this post has already been shared (prevent duplicates)
        if ( get_post_meta( $post->ID, '_wpass_shared', true ) ) {
            WPASS_Logger::debug( sprintf( 'Post #%d already shared. Skipping.', $post->ID ) );
            return;
        }

        // Allow skipping via post meta (e.g., checkbox in editor)
        if ( get_post_meta( $post->ID, '_wpass_skip_share', true ) === '1' ) {
            WPASS_Logger::debug( sprintf( 'Post #%d marked to skip sharing.', $post->ID ) );
            return;
        }

        WPASS_Logger::info( sprintf( 'New post published: #%d "%s". Starting auto-share...', $post->ID, $post->post_title ) );

        // Schedule sharing to avoid blocking the publish action
        wp_schedule_single_event( time(), 'wpass_share_post', array( $post->ID ) );

        // Also register the cron action
        if ( ! has_action( 'wpass_share_post', array( $this, 'do_share' ) ) ) {
            add_action( 'wpass_share_post', array( $this, 'do_share' ) );
        }

        // Mark as shared to prevent duplicates
        update_post_meta( $post->ID, '_wpass_shared', current_time( 'mysql' ) );
    }

    /**
     * Perform the actual sharing to social platforms.
     *
     * @param int $post_id The post ID to share.
     */
    public function do_share( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post || $post->post_status !== 'publish' ) {
            WPASS_Logger::error( sprintf( 'Post #%d not found or not published. Aborting share.', $post_id ) );
            return;
        }

        $results = array();

        // Share to Facebook
        $this->facebook = new WPASS_Facebook();
        if ( $this->facebook->is_enabled() ) {
            $results['facebook'] = $this->facebook->share( $post_id );
        } else {
            WPASS_Logger::debug( 'Facebook sharing is disabled or not configured.' );
        }

        // Share to Instagram
        $this->instagram = new WPASS_Instagram();
        if ( $this->instagram->is_enabled() ) {
            $results['instagram'] = $this->instagram->share( $post_id );
        } else {
            WPASS_Logger::debug( 'Instagram sharing is disabled or not configured.' );
        }

        // Fire action for extensibility
        do_action( 'wpass_after_share', $post_id, $results );
    }
}

// Register the cron action globally so it works when triggered by WP-Cron
add_action( 'wpass_share_post', function( $post_id ) {
    $handler = new WPASS_Share_Handler();
    $handler->do_share( $post_id );
} );
