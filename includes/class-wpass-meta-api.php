<?php
/**
 * Meta Graph API base class for WP Auto Social Share.
 *
 * Handles communication with the Meta (Facebook) Graph API.
 *
 * @package WP_Auto_Social_Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPASS_Meta_API {

    /**
     * Graph API base URL.
     *
     * @var string
     */
    protected $api_base = 'https://graph.facebook.com/v18.0';

    /**
     * Access token.
     *
     * @var string
     */
    protected $access_token;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->access_token = get_option( 'wpass_access_token', '' );
    }

    /**
     * Check if the access token is configured.
     *
     * @return bool
     */
    public function is_configured() {
        return ! empty( $this->access_token );
    }

    /**
     * Make a GET request to the Graph API.
     *
     * @param string $endpoint API endpoint (e.g., '/me/accounts').
     * @param array  $params   Query parameters.
     * @return array|WP_Error
     */
    protected function get( $endpoint, $params = array() ) {
        $params['access_token'] = $this->access_token;

        $url = $this->api_base . $endpoint . '?' . http_build_query( $params );

        WPASS_Logger::debug( 'GET request: ' . $url );

        $response = wp_remote_get( $url, array(
            'timeout' => 30,
            'headers' => array(
                'Accept' => 'application/json',
            ),
        ) );

        return $this->parse_response( $response );
    }

    /**
     * Make a POST request to the Graph API.
     *
     * @param string $endpoint API endpoint.
     * @param array  $body     Request body.
     * @return array|WP_Error
     */
    protected function post( $endpoint, $body = array() ) {
        $body['access_token'] = $this->access_token;

        $url = $this->api_base . $endpoint;

        WPASS_Logger::debug( 'POST request: ' . $url );

        $response = wp_remote_post( $url, array(
            'timeout' => 30,
            'body'    => $body,
            'headers' => array(
                'Accept' => 'application/json',
            ),
        ) );

        return $this->parse_response( $response );
    }

    /**
     * Parse the API response.
     *
     * @param array|WP_Error $response The HTTP response.
     * @return array|WP_Error Parsed response data or WP_Error.
     */
    protected function parse_response( $response ) {
        if ( is_wp_error( $response ) ) {
            $error_type = WPASS_Logger::detect_error_type( $response );
            $friendly   = WPASS_Logger::friendly_message( $error_type, $response->get_error_message() );
            WPASS_Logger::error( $friendly, array( 'type' => $error_type ) );
            return new WP_Error( 'wpass_' . $error_type, $friendly );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        WPASS_Logger::debug( 'API Response', array( 'http_code' => $code, 'body_length' => strlen( $body ) ) );

        if ( $code < 200 || $code >= 300 ) {
            $api_message = isset( $data['error']['message'] )
                ? $data['error']['message']
                : 'Unknown API error (HTTP ' . $code . ')';

            $error_type = WPASS_Logger::detect_error_type( $data ?? array() );
            $friendly   = WPASS_Logger::friendly_message( $error_type, $api_message );

            WPASS_Logger::error( $friendly, array(
                'type'      => $error_type,
                'http_code' => $code,
                'api_code'  => $data['error']['code'] ?? 'none',
            ) );

            return new WP_Error( 'wpass_' . $error_type, $friendly, array( 'status' => $code ) );
        }

        return $data;
    }

    /**
     * Validate the current access token.
     *
     * @return array|WP_Error Token debug info or error.
     */
    public function validate_token() {
        return $this->get( '/debug_token', array(
            'input_token' => $this->access_token,
        ) );
    }

    /**
     * Build a caption from a template and post data.
     *
     * @param int    $post_id  The post ID.
     * @param string $template The caption template.
     * @return string The rendered caption.
     */
    public function build_caption( $post_id, $template = '' ) {
        if ( empty( $template ) ) {
            $template = get_option( 'wpass_caption_template', '{title} - {link}' );
        }

        $post = get_post( $post_id );
        if ( ! $post ) {
            return '';
        }

        $replacements = array(
            '{title}'   => get_the_title( $post ),
            '{link}'    => get_permalink( $post ),
            '{excerpt}' => wp_trim_words( $post->post_excerpt ? $post->post_excerpt : $post->post_content, 30 ),
        );

        return str_replace( array_keys( $replacements ), array_values( $replacements ), $template );
    }
}
