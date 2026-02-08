<?php
/**
 * GitHub Updater for WP Auto Social Share.
 *
 * Checks a GitHub repository for new releases and enables
 * one-click plugin updates from the WordPress admin.
 *
 * @package WP_Auto_Social_Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPASS_GitHub_Updater {

    /**
     * Plugin slug.
     *
     * @var string
     */
    private $slug;

    /**
     * Plugin data from the main plugin file header.
     *
     * @var array
     */
    private $plugin_data;

    /**
     * GitHub username.
     *
     * @var string
     */
    private $github_user;

    /**
     * GitHub repository name.
     *
     * @var string
     */
    private $github_repo;

    /**
     * Plugin basename (e.g., wp-auto-social-share/wp-auto-social-share.php).
     *
     * @var string
     */
    private $basename;

    /**
     * Cached GitHub API response.
     *
     * @var object|null
     */
    private $github_response = null;

    /**
     * Constructor.
     *
     * @param string $plugin_file Full path to the main plugin file.
     */
    public function __construct( $plugin_file ) {
        $this->basename    = plugin_basename( $plugin_file );
        $this->slug        = dirname( $this->basename );
        $this->github_user = get_option( 'wpass_github_user', 'CypherNinjaa' );
        $this->github_repo = get_option( 'wpass_github_repo', 'wp-auto-social-share' );

        add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_update' ) );
        add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
        add_filter( 'upgrader_post_install', array( $this, 'after_install' ), 10, 3 );
    }

    /**
     * Get plugin header data.
     *
     * @return array
     */
    private function get_plugin_data() {
        if ( empty( $this->plugin_data ) ) {
            $this->plugin_data = get_plugin_data( WP_PLUGIN_DIR . '/' . $this->basename );
        }
        return $this->plugin_data;
    }

    /**
     * Fetch latest release info from GitHub API.
     *
     * @return object|null Release data or null on failure.
     */
    private function get_github_release() {
        if ( $this->github_response !== null ) {
            return $this->github_response;
        }

        // Check transient cache first (cache for 6 hours)
        $cache_key = 'wpass_github_release_' . md5( $this->github_user . $this->github_repo );
        $cached    = get_transient( $cache_key );

        if ( $cached !== false ) {
            $this->github_response = $cached;
            return $this->github_response;
        }

        $url = sprintf(
            'https://api.github.com/repos/%s/%s/releases/latest',
            $this->github_user,
            $this->github_repo
        );

        $response = wp_remote_get( $url, array(
            'timeout' => 15,
            'headers' => array(
                'Accept'     => 'application/vnd.github.v3+json',
                'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            WPASS_Logger::error( 'GitHub Updater: Failed to fetch release info — ' . $response->get_error_message() );
            return null;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code !== 200 ) {
            WPASS_Logger::debug( 'GitHub Updater: Non-200 response (' . $code . ') from GitHub API.' );
            return null;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ) );
        if ( empty( $body ) || ! isset( $body->tag_name ) ) {
            return null;
        }

        $this->github_response = $body;
        set_transient( $cache_key, $body, 6 * HOUR_IN_SECONDS );

        return $this->github_response;
    }

    /**
     * Check for plugin updates.
     *
     * @param object $transient The update_plugins transient.
     * @return object Modified transient.
     */
    public function check_update( $transient ) {
        if ( empty( $transient->checked ) ) {
            return $transient;
        }

        $release = $this->get_github_release();
        if ( ! $release ) {
            return $transient;
        }

        $plugin_data    = $this->get_plugin_data();
        $current_version = $plugin_data['Version'] ?? WPASS_VERSION;
        $latest_version  = ltrim( $release->tag_name, 'vV' );

        if ( version_compare( $latest_version, $current_version, '>' ) ) {
            $download_url = $release->zipball_url ?? '';

            // Prefer a .zip asset if attached to the release
            if ( ! empty( $release->assets ) ) {
                foreach ( $release->assets as $asset ) {
                    if ( substr( $asset->name, -4 ) === '.zip' ) {
                        $download_url = $asset->browser_download_url;
                        break;
                    }
                }
            }

            $transient->response[ $this->basename ] = (object) array(
                'slug'        => $this->slug,
                'plugin'      => $this->basename,
                'new_version' => $latest_version,
                'url'         => $release->html_url,
                'package'     => $download_url,
                'icons'       => array(),
                'banners'     => array(),
                'tested'      => '6.7',
                'requires'    => '6.0',
            );

            WPASS_Logger::info( sprintf(
                'GitHub Updater: Update available — v%s → v%s',
                $current_version,
                $latest_version
            ) );
        }

        return $transient;
    }

    /**
     * Provide plugin info for the WordPress update details modal.
     *
     * @param false|object|array $result The result object/array.
     * @param string             $action The API action.
     * @param object             $args   Plugin API arguments.
     * @return false|object
     */
    public function plugin_info( $result, $action, $args ) {
        if ( $action !== 'plugin_information' || $args->slug !== $this->slug ) {
            return $result;
        }

        $release     = $this->get_github_release();
        $plugin_data = $this->get_plugin_data();

        if ( ! $release ) {
            return $result;
        }

        $latest_version = ltrim( $release->tag_name, 'vV' );

        return (object) array(
            'name'            => $plugin_data['Name'] ?? 'WP Auto Social Share',
            'slug'            => $this->slug,
            'version'         => $latest_version,
            'author'          => $plugin_data['Author'] ?? '<a href="https://github.com/CypherNinjaa">Vikash</a>',
            'author_profile'  => 'https://github.com/CypherNinjaa',
            'homepage'        => 'https://github.com/CypherNinjaa/wp-auto-social-share',
            'requires'        => '6.0',
            'tested'          => '6.7',
            'requires_php'    => '7.4',
            'downloaded'      => 0,
            'last_updated'    => $release->published_at ?? '',
            'sections'        => array(
                'description'  => $plugin_data['Description'] ?? '',
                'changelog'    => nl2br( esc_html( $release->body ?? 'No changelog provided.' ) ),
            ),
            'download_link'   => $release->zipball_url ?? '',
        );
    }

    /**
     * Rename the extracted folder after install to match the plugin slug.
     *
     * @param bool  $response   Install response.
     * @param array $hook_extra Extra info about the update.
     * @param array $result     Installation result data.
     * @return array Modified result.
     */
    public function after_install( $response, $hook_extra, $result ) {
        global $wp_filesystem;

        if ( ! isset( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->basename ) {
            return $result;
        }

        $install_dir = plugin_dir_path( WP_PLUGIN_DIR . '/' . $this->basename );
        $wp_filesystem->move( $result['destination'], $install_dir );
        $result['destination'] = $install_dir;

        // Clear the transient to force a fresh check next time
        $cache_key = 'wpass_github_release_' . md5( $this->github_user . $this->github_repo );
        delete_transient( $cache_key );

        WPASS_Logger::info( 'GitHub Updater: Plugin updated successfully.' );

        // Re-activate the plugin
        activate_plugin( $this->basename );

        return $result;
    }

    /**
     * Force-clear the update cache (useful from admin).
     */
    public static function clear_update_cache() {
        $user = get_option( 'wpass_github_user', 'CypherNinjaa' );
        $repo = get_option( 'wpass_github_repo', 'wp-auto-social-share' );
        $cache_key = 'wpass_github_release_' . md5( $user . $repo );
        delete_transient( $cache_key );
        delete_site_transient( 'update_plugins' );
    }
}
