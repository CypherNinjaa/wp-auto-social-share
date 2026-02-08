<?php
/**
 * Enhanced Logger for WP Auto Social Share.
 *
 * Provides structured, human-friendly logging with contextual info,
 * log rotation, and categorized error messages.
 *
 * @package WP_Auto_Social_Share
 * @author  Vikash (CypherNinjaa) <vikashkelly@gmail.com>
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPASS_Logger {

    /**
     * Log file path.
     *
     * @var string
     */
    private static $log_file = null;

    /**
     * Maximum log file size in bytes (2 MB).
     *
     * @var int
     */
    private static $max_size = 2097152;

    /**
     * Friendly error messages mapped to common issues.
     *
     * @var array
     */
    private static $friendly_messages = array(
        'token_expired'       => 'Your Meta access token has expired. Please generate a new one from the Meta Developer portal and update it in Settings > Auto Social Share > Meta API Configuration.',
        'token_invalid'       => 'The access token you provided is invalid. Double-check you copied the full token from developers.facebook.com.',
        'permission_denied'   => 'The access token does not have the required permissions. Make sure you granted: pages_manage_posts, pages_read_engagement, instagram_basic, instagram_content_publish.',
        'page_not_found'      => 'The Facebook Page ID could not be found. Verify the Page ID in your settings matches an actual Facebook Page you manage.',
        'ig_no_image'         => 'Instagram requires a featured image on the post. Please set a featured image before publishing.',
        'ig_not_linked'       => 'No Instagram Business Account is linked to this Facebook Page. Link your Instagram account to your Facebook Page in Meta Business Suite first.',
        'ig_container_failed' => 'Instagram could not process the image. Make sure the featured image is a publicly accessible JPEG/PNG URL.',
        'ig_timeout'          => 'Instagram took too long to process the image. This can happen with very large images. Try reducing the image size.',
        'rate_limit'          => 'You have hit the Meta API rate limit. Wait a few minutes before trying again.',
        'network_error'       => 'Could not connect to the Meta API. Check your server\'s internet connection and firewall settings.',
        'unknown'             => 'An unexpected error occurred. Enable Debug Mode in settings and check the Logs tab for details.',
    );

    /**
     * Get the log file path.
     *
     * @return string
     */
    private static function get_log_file() {
        if ( self::$log_file === null ) {
            self::$log_file = WPASS_PLUGIN_DIR . 'logs/wpass-debug.log';
        }
        return self::$log_file;
    }

    /**
     * Log a success message.
     *
     * @param string $message The message to log.
     * @param array  $context Optional context data.
     */
    public static function success( $message, $context = array() ) {
        self::log( 'SUCCESS', $message, $context );
    }

    /**
     * Log an informational message.
     *
     * @param string $message The message to log.
     * @param array  $context Optional context data.
     */
    public static function info( $message, $context = array() ) {
        self::log( 'INFO', $message, $context );
    }

    /**
     * Log a warning message.
     *
     * @param string $message The message to log.
     * @param array  $context Optional context data.
     */
    public static function warning( $message, $context = array() ) {
        self::log( 'WARNING', $message, $context );
    }

    /**
     * Log an error message.
     *
     * @param string $message The message to log.
     * @param array  $context Optional context data.
     */
    public static function error( $message, $context = array() ) {
        self::log( 'ERROR', $message, $context );
    }

    /**
     * Log a debug message (only when debug mode is on).
     *
     * @param string $message The message to log.
     * @param array  $context Optional context data.
     */
    public static function debug( $message, $context = array() ) {
        if ( get_option( 'wpass_debug_mode', '0' ) === '1' ) {
            self::log( 'DEBUG', $message, $context );
        }
    }

    /**
     * Get a friendly error message for a given error key.
     *
     * @param string $key     The error key.
     * @param string $default Fallback message.
     * @return string
     */
    public static function friendly_message( $key, $default = '' ) {
        if ( isset( self::$friendly_messages[ $key ] ) ) {
            return self::$friendly_messages[ $key ];
        }
        return $default ?: self::$friendly_messages['unknown'];
    }

    /**
     * Detect and return a friendly error key from a Meta API error response.
     *
     * @param array|WP_Error $response The API response.
     * @return string The error key.
     */
    public static function detect_error_type( $response ) {
        if ( is_wp_error( $response ) ) {
            $msg = strtolower( $response->get_error_message() );
            if ( strpos( $msg, 'curl' ) !== false || strpos( $msg, 'resolve' ) !== false ) {
                return 'network_error';
            }
            return 'unknown';
        }

        if ( is_array( $response ) && isset( $response['error'] ) ) {
            $code    = $response['error']['code'] ?? 0;
            $subcode = $response['error']['error_subcode'] ?? 0;

            if ( in_array( $code, array( 190 ), true ) ) {
                return $subcode === 463 ? 'token_expired' : 'token_invalid';
            }
            if ( $code === 102 ) {
                return 'token_expired';
            }
            if ( $code === 200 || $code === 10 ) {
                return 'permission_denied';
            }
            if ( $code === 100 ) {
                return 'page_not_found';
            }
            if ( $code === 4 || $code === 32 ) {
                return 'rate_limit';
            }
        }

        return 'unknown';
    }

    /**
     * Write a log entry with optional context.
     *
     * @param string $level   Log level (SUCCESS, INFO, WARNING, ERROR, DEBUG).
     * @param string $message The message to log.
     * @param array  $context Optional context data (post ID, platform, etc.).
     */
    private static function log( $level, $message, $context = array() ) {
        $log_dir = WPASS_PLUGIN_DIR . 'logs';
        if ( ! file_exists( $log_dir ) ) {
            wp_mkdir_p( $log_dir );
        }

        // Rotate log if too large
        self::maybe_rotate();

        $timestamp = current_time( 'Y-m-d H:i:s' );

        // Build context string
        $context_str = '';
        if ( ! empty( $context ) ) {
            $parts = array();
            foreach ( $context as $k => $v ) {
                $parts[] = $k . '=' . ( is_scalar( $v ) ? $v : wp_json_encode( $v ) );
            }
            $context_str = ' | ' . implode( ', ', $parts );
        }

        $level_icon = self::get_level_icon( $level );
        $entry      = sprintf( "[%s] %s %s: %s%s\n", $timestamp, $level_icon, $level, $message, $context_str );

        error_log( $entry, 3, self::get_log_file() );
    }

    /**
     * Get a visual icon/marker for a log level.
     *
     * @param string $level Log level.
     * @return string
     */
    private static function get_level_icon( $level ) {
        $icons = array(
            'SUCCESS' => '[OK]',
            'INFO'    => '[--]',
            'WARNING' => '[!!]',
            'ERROR'   => '[XX]',
            'DEBUG'   => '[..]',
        );
        return $icons[ $level ] ?? '[-]';
    }

    /**
     * Rotate the log file if it exceeds the max size.
     */
    private static function maybe_rotate() {
        $file = self::get_log_file();
        if ( file_exists( $file ) && filesize( $file ) > self::$max_size ) {
            $backup = $file . '.' . date( 'Y-m-d-His' ) . '.bak';
            rename( $file, $backup );

            // Keep only last 3 backup files
            $log_dir  = dirname( $file );
            $backups  = glob( $log_dir . '/*.bak' );
            if ( $backups && count( $backups ) > 3 ) {
                usort( $backups, function( $a, $b ) {
                    return filemtime( $a ) - filemtime( $b );
                } );
                while ( count( $backups ) > 3 ) {
                    unlink( array_shift( $backups ) );
                }
            }
        }
    }

    /**
     * Get log contents for admin display.
     *
     * @param int $lines Number of lines to return from the end.
     * @return string
     */
    public static function get_log_contents( $lines = 200 ) {
        $file = self::get_log_file();
        if ( ! file_exists( $file ) ) {
            return "No log entries yet.\n\nLogs will appear here once you publish a post with sharing enabled.";
        }

        $content = file_get_contents( $file );
        if ( empty( $content ) ) {
            return "Log file is empty.\n\nPublish a new post to see sharing activity here.";
        }

        $all_lines = explode( "\n", trim( $content ) );
        $total     = count( $all_lines );

        if ( $total > $lines ) {
            $all_lines = array_slice( $all_lines, $total - $lines );
            array_unshift( $all_lines, "--- Showing last {$lines} of {$total} log entries ---\n" );
        }

        return implode( "\n", $all_lines );
    }

    /**
     * Get a summary of recent errors for the admin dashboard.
     *
     * @param int $count Number of recent errors to return.
     * @return array Array of error strings.
     */
    public static function get_recent_errors( $count = 5 ) {
        $file = self::get_log_file();
        if ( ! file_exists( $file ) ) {
            return array();
        }

        $content = file_get_contents( $file );
        if ( empty( $content ) ) {
            return array();
        }

        $lines  = explode( "\n", trim( $content ) );
        $errors = array();

        for ( $i = count( $lines ) - 1; $i >= 0 && count( $errors ) < $count; $i-- ) {
            if ( strpos( $lines[ $i ], 'ERROR:' ) !== false ) {
                $errors[] = $lines[ $i ];
            }
        }

        return $errors;
    }

    /**
     * Get log file stats.
     *
     * @return array File size, line count, last modified, error count.
     */
    public static function get_log_stats() {
        $file = self::get_log_file();
        if ( ! file_exists( $file ) ) {
            return array(
                'size'          => '0 KB',
                'lines'         => 0,
                'last_modified' => 'Never',
                'errors'        => 0,
            );
        }

        $content     = file_get_contents( $file );
        $lines       = empty( $content ) ? array() : explode( "\n", trim( $content ) );
        $error_count = 0;
        foreach ( $lines as $line ) {
            if ( strpos( $line, 'ERROR' ) !== false ) {
                $error_count++;
            }
        }

        return array(
            'size'          => size_format( filesize( $file ) ),
            'lines'         => count( $lines ),
            'last_modified' => human_time_diff( filemtime( $file ) ) . ' ago',
            'errors'        => $error_count,
        );
    }

    /**
     * Clear the log file.
     */
    public static function clear_log() {
        $file = self::get_log_file();
        if ( file_exists( $file ) ) {
            file_put_contents( $file, '' );
        }
    }
}
