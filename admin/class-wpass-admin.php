<?php
/**
 * Admin class for WP Auto Social Share.
 *
 * Handles the plugin settings page, OAuth callback, and admin UI.
 *
 * @package WP_Auto_Social_Share
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPASS_Admin {

    /**
     * Constructor – register admin hooks.
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_post_wpass_clear_log', array( $this, 'handle_clear_log' ) );
        add_action( 'admin_post_wpass_test_share', array( $this, 'handle_test_share' ) );
        add_action( 'admin_post_wpass_check_updates', array( $this, 'handle_check_updates' ) );
        add_action( 'admin_notices', array( $this, 'admin_notices' ) );
        add_filter( 'plugin_action_links_' . WPASS_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );
    }

    /**
     * Add the settings page to the admin menu.
     */
    public function add_admin_menu() {
        add_options_page(
            __( 'Auto Social Share', 'wp-auto-social-share' ),
            __( 'Auto Social Share', 'wp-auto-social-share' ),
            'manage_options',
            'wpass-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Add a Settings link on the Plugins page.
     *
     * @param array $links Existing plugin action links.
     * @return array Modified links.
     */
    public function add_settings_link( $links ) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url( 'options-general.php?page=wpass-settings' ),
            __( 'Settings', 'wp-auto-social-share' )
        );
        array_unshift( $links, $settings_link );
        return $links;
    }

    /**
     * Register plugin settings.
     */
    public function register_settings() {
        // General section
        add_settings_section(
            'wpass_general_section',
            __( 'General Settings', 'wp-auto-social-share' ),
            array( $this, 'render_general_section' ),
            'wpass-settings'
        );

        // Meta API credentials
        add_settings_section(
            'wpass_api_section',
            __( 'Meta API Configuration', 'wp-auto-social-share' ),
            array( $this, 'render_api_section' ),
            'wpass-settings'
        );

        // List of settings to register
        $settings = array(
            'wpass_facebook_enabled'    => array(
                'type'    => 'boolean',
                'default' => false,
                'label'   => __( 'Enable Facebook Sharing', 'wp-auto-social-share' ),
                'section' => 'wpass_general_section',
            ),
            'wpass_instagram_enabled'   => array(
                'type'    => 'boolean',
                'default' => false,
                'label'   => __( 'Enable Instagram Sharing', 'wp-auto-social-share' ),
                'section' => 'wpass_general_section',
            ),
            'wpass_caption_template'    => array(
                'type'              => 'string',
                'default'           => '{title} - {link}',
                'label'             => __( 'Caption Template', 'wp-auto-social-share' ),
                'section'           => 'wpass_general_section',
                'sanitize_callback' => 'sanitize_textarea_field',
            ),
            'wpass_debug_mode'          => array(
                'type'    => 'boolean',
                'default' => false,
                'label'   => __( 'Enable Debug Mode', 'wp-auto-social-share' ),
                'section' => 'wpass_general_section',
            ),
            'wpass_app_id'              => array(
                'type'              => 'string',
                'default'           => '',
                'label'             => __( 'Meta App ID', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'wpass_app_secret'          => array(
                'type'              => 'string',
                'default'           => '',
                'label'             => __( 'Meta App Secret', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'wpass_access_token'        => array(
                'type'              => 'string',
                'default'           => '',
                'label'             => __( 'Access Token', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'wpass_page_id'             => array(
                'type'              => 'string',
                'default'           => '',
                'label'             => __( 'Facebook Page ID', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'wpass_page_access_token'   => array(
                'type'              => 'string',
                'default'           => '',
                'label'             => __( 'Page Access Token', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'wpass_instagram_id'        => array(
                'type'              => 'string',
                'default'           => '',
                'label'             => __( 'Instagram Business Account ID', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'wpass_github_user'         => array(
                'type'              => 'string',
                'default'           => 'CypherNinjaa',
                'label'             => __( 'GitHub Username', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'wpass_github_repo'         => array(
                'type'              => 'string',
                'default'           => 'wp-auto-social-share',
                'label'             => __( 'GitHub Repository', 'wp-auto-social-share' ),
                'section'           => 'wpass_api_section',
                'sanitize_callback' => 'sanitize_text_field',
            ),
        );

        foreach ( $settings as $key => $args ) {
            register_setting( 'wpass_settings_group', $key, array(
                'type'              => $args['type'],
                'default'           => $args['default'],
                'sanitize_callback' => $args['sanitize_callback'] ?? null,
            ) );

            add_settings_field(
                $key,
                $args['label'],
                array( $this, 'render_field' ),
                'wpass-settings',
                $args['section'],
                array(
                    'key'  => $key,
                    'type' => $args['type'],
                )
            );
        }
    }

    /**
     * Render a settings field.
     *
     * @param array $args Field arguments.
     */
    public function render_field( $args ) {
        $key   = $args['key'];
        $type  = $args['type'];
        $value = get_option( $key, '' );

        if ( $type === 'boolean' ) {
            printf(
                '<input type="checkbox" name="%s" value="1" %s />',
                esc_attr( $key ),
                checked( $value, '1', false )
            );
        } elseif ( $key === 'wpass_caption_template' ) {
            printf(
                '<textarea name="%s" rows="3" cols="60" class="large-text">%s</textarea>
                <p class="description">%s</p>',
                esc_attr( $key ),
                esc_textarea( $value ),
                esc_html__( 'Available variables: {title}, {link}, {excerpt}', 'wp-auto-social-share' )
            );
        } elseif ( strpos( $key, 'secret' ) !== false || strpos( $key, 'token' ) !== false ) {
            printf(
                '<input type="password" name="%s" value="%s" class="regular-text" autocomplete="off" />',
                esc_attr( $key ),
                esc_attr( $value )
            );
        } else {
            printf(
                '<input type="text" name="%s" value="%s" class="regular-text" />',
                esc_attr( $key ),
                esc_attr( $value )
            );
        }
    }

    /**
     * Render the General section description.
     */
    public function render_general_section() {
        echo '<p>' . esc_html__( 'Configure which platforms to share to and customize the caption template.', 'wp-auto-social-share' ) . '</p>';
    }

    /**
     * Render the API section description.
     */
    public function render_api_section() {
        echo '<p>' . esc_html__( 'Enter your Meta Developer App credentials and page/account IDs.', 'wp-auto-social-share' ) . '</p>';
        echo '<p class="description">' . sprintf(
            /* translators: %s: Meta Developer portal URL */
            esc_html__( 'Create an app at %s to get your App ID and Secret.', 'wp-auto-social-share' ),
            '<a href="https://developers.facebook.com/" target="_blank">developers.facebook.com</a>'
        ) . '</p>';
    }

    /**
     * Enqueue admin CSS and JS.
     *
     * @param string $hook_suffix The current admin page hook.
     */
    public function enqueue_assets( $hook_suffix ) {
        if ( $hook_suffix !== 'settings_page_wpass-settings' ) {
            return;
        }

        wp_enqueue_style(
            'wpass-admin',
            WPASS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            WPASS_VERSION
        );

        wp_enqueue_script(
            'wpass-admin',
            WPASS_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            WPASS_VERSION,
            true
        );

        wp_localize_script( 'wpass-admin', 'wpassAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'wpass_admin_nonce' ),
        ) );
    }

    /**
     * Render the settings page.
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'settings';
        ?>
        <div class="wrap wpass-admin-wrap">
            <h1><?php esc_html_e( 'WP Auto Social Share', 'wp-auto-social-share' ); ?></h1>

            <nav class="nav-tab-wrapper">
                <a href="?page=wpass-settings&tab=settings"
                   class="nav-tab <?php echo $active_tab === 'settings' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Settings', 'wp-auto-social-share' ); ?>
                </a>
                <a href="?page=wpass-settings&tab=status"
                   class="nav-tab <?php echo $active_tab === 'status' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Connection Status', 'wp-auto-social-share' ); ?>
                </a>
                <a href="?page=wpass-settings&tab=logs"
                   class="nav-tab <?php echo $active_tab === 'logs' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Logs', 'wp-auto-social-share' ); ?>
                </a>
                <a href="?page=wpass-settings&tab=updates"
                   class="nav-tab <?php echo $active_tab === 'updates' ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Updates', 'wp-auto-social-share' ); ?>
                </a>
            </nav>

            <div class="wpass-tab-content">
                <?php
                switch ( $active_tab ) {
                    case 'status':
                        $this->render_status_tab();
                        break;
                    case 'logs':
                        $this->render_logs_tab();
                        break;
                    case 'updates':
                        $this->render_updates_tab();
                        break;
                    default:
                        $this->render_settings_tab();
                        break;
                }
                ?>
            </div>

            <div class="wpass-credits">
                <p>
                    <?php printf(
                        __( 'WP Auto Social Share v%s | Developed by %s | %s', 'wp-auto-social-share' ),
                        WPASS_VERSION,
                        '<a href="https://github.com/CypherNinjaa" target="_blank">Vikash (CypherNinjaa)</a>',
                        '<a href="mailto:vikashkelly@gmail.com">vikashkelly@gmail.com</a>'
                    ); ?>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Settings tab.
     */
    private function render_settings_tab() {
        ?>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'wpass_settings_group' );
            do_settings_sections( 'wpass-settings' );
            submit_button();
            ?>
        </form>
        <?php
    }

    /**
     * Render the Connection Status tab.
     */
    private function render_status_tab() {
        $access_token = get_option( 'wpass_access_token', '' );
        $page_id      = get_option( 'wpass_page_id', '' );
        $ig_id        = get_option( 'wpass_instagram_id', '' );
        ?>
        <div class="wpass-status-cards">
            <div class="wpass-card">
                <h3><?php esc_html_e( 'Meta Access Token', 'wp-auto-social-share' ); ?></h3>
                <p class="wpass-status-indicator <?php echo ! empty( $access_token ) ? 'connected' : 'disconnected'; ?>">
                    <?php echo ! empty( $access_token )
                        ? esc_html__( 'Configured', 'wp-auto-social-share' )
                        : esc_html__( 'Not configured', 'wp-auto-social-share' ); ?>
                </p>
            </div>

            <div class="wpass-card">
                <h3><?php esc_html_e( 'Facebook Page', 'wp-auto-social-share' ); ?></h3>
                <p class="wpass-status-indicator <?php echo ! empty( $page_id ) ? 'connected' : 'disconnected'; ?>">
                    <?php echo ! empty( $page_id )
                        ? sprintf( esc_html__( 'Connected (ID: %s)', 'wp-auto-social-share' ), esc_html( $page_id ) )
                        : esc_html__( 'Not connected', 'wp-auto-social-share' ); ?>
                </p>
                <p>
                    <?php echo get_option( 'wpass_facebook_enabled', '0' ) === '1'
                        ? '<span class="wpass-badge enabled">' . esc_html__( 'Enabled', 'wp-auto-social-share' ) . '</span>'
                        : '<span class="wpass-badge disabled">' . esc_html__( 'Disabled', 'wp-auto-social-share' ) . '</span>'; ?>
                </p>
            </div>

            <div class="wpass-card">
                <h3><?php esc_html_e( 'Instagram', 'wp-auto-social-share' ); ?></h3>
                <p class="wpass-status-indicator <?php echo ! empty( $ig_id ) ? 'connected' : 'disconnected'; ?>">
                    <?php echo ! empty( $ig_id )
                        ? sprintf( esc_html__( 'Connected (ID: %s)', 'wp-auto-social-share' ), esc_html( $ig_id ) )
                        : esc_html__( 'Not connected', 'wp-auto-social-share' ); ?>
                </p>
                <p>
                    <?php echo get_option( 'wpass_instagram_enabled', '0' ) === '1'
                        ? '<span class="wpass-badge enabled">' . esc_html__( 'Enabled', 'wp-auto-social-share' ) . '</span>'
                        : '<span class="wpass-badge disabled">' . esc_html__( 'Disabled', 'wp-auto-social-share' ) . '</span>'; ?>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Logs tab.
     */
    private function render_logs_tab() {
        $logs  = WPASS_Logger::get_log_contents( 200 );
        $stats = WPASS_Logger::get_log_stats();
        ?>
        <div class="wpass-logs-section">
            <div class="wpass-log-stats">
                <span class="wpass-stat"><strong><?php esc_html_e( 'Size:', 'wp-auto-social-share' ); ?></strong> <?php echo esc_html( $stats['size'] ); ?></span>
                <span class="wpass-stat"><strong><?php esc_html_e( 'Entries:', 'wp-auto-social-share' ); ?></strong> <?php echo esc_html( $stats['lines'] ); ?></span>
                <span class="wpass-stat"><strong><?php esc_html_e( 'Errors:', 'wp-auto-social-share' ); ?></strong> <span class="<?php echo $stats['errors'] > 0 ? 'wpass-error-count' : ''; ?>"><?php echo esc_html( $stats['errors'] ); ?></span></span>
                <span class="wpass-stat"><strong><?php esc_html_e( 'Last activity:', 'wp-auto-social-share' ); ?></strong> <?php echo esc_html( $stats['last_modified'] ); ?></span>
            </div>
            <div class="wpass-logs-actions">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                    <?php wp_nonce_field( 'wpass_clear_log_nonce', '_wpnonce' ); ?>
                    <input type="hidden" name="action" value="wpass_clear_log" />
                    <button type="submit" class="button button-secondary" onclick="return confirm('<?php esc_attr_e( 'Clear all log entries?', 'wp-auto-social-share' ); ?>');">
                        <?php esc_html_e( 'Clear Log', 'wp-auto-social-share' ); ?>
                    </button>
                </form>
            </div>
            <textarea readonly class="wpass-log-viewer large-text" rows="20"><?php echo esc_textarea( $logs ); ?></textarea>
        </div>
        <?php
    }

    /**
     * Render the Updates tab (GitHub-based updates).
     */
    private function render_updates_tab() {
        $github_user = get_option( 'wpass_github_user', 'CypherNinjaa' );
        $github_repo = get_option( 'wpass_github_repo', 'wp-auto-social-share' );
        $repo_url    = 'https://github.com/' . $github_user . '/' . $github_repo;
        ?>
        <div class="wpass-updates-section">
            <div class="wpass-status-cards">
                <div class="wpass-card">
                    <h3><?php esc_html_e( 'Current Version', 'wp-auto-social-share' ); ?></h3>
                    <p class="wpass-version-number">v<?php echo esc_html( WPASS_VERSION ); ?></p>
                </div>

                <div class="wpass-card">
                    <h3><?php esc_html_e( 'GitHub Repository', 'wp-auto-social-share' ); ?></h3>
                    <p><a href="<?php echo esc_url( $repo_url ); ?>" target="_blank"><?php echo esc_html( $github_user . '/' . $github_repo ); ?></a></p>
                    <p class="description"><?php esc_html_e( 'Plugin updates are delivered via GitHub Releases.', 'wp-auto-social-share' ); ?></p>
                </div>

                <div class="wpass-card">
                    <h3><?php esc_html_e( 'Check for Updates', 'wp-auto-social-share' ); ?></h3>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php wp_nonce_field( 'wpass_check_updates_nonce', '_wpnonce' ); ?>
                        <input type="hidden" name="action" value="wpass_check_updates" />
                        <button type="submit" class="button button-primary">
                            <?php esc_html_e( 'Check Now', 'wp-auto-social-share' ); ?>
                        </button>
                    </form>
                    <p class="description" style="margin-top:8px;">
                        <?php esc_html_e( 'Clears the update cache and checks GitHub for the latest release.', 'wp-auto-social-share' ); ?>
                    </p>
                </div>
            </div>

            <div class="wpass-card" style="margin-top:20px;">
                <h3><?php esc_html_e( 'How Updates Work', 'wp-auto-social-share' ); ?></h3>
                <ol>
                    <li><?php esc_html_e( 'The plugin checks GitHub for new releases every 6 hours.', 'wp-auto-social-share' ); ?></li>
                    <li><?php esc_html_e( 'When a new version is found, an update notification appears in Dashboard > Updates.', 'wp-auto-social-share' ); ?></li>
                    <li><?php esc_html_e( 'Click "Update Now" to install — just like any other WordPress plugin update.', 'wp-auto-social-share' ); ?></li>
                </ol>
                <p class="description">
                    <?php printf(
                        __( 'Releases page: %s', 'wp-auto-social-share' ),
                        '<a href="' . esc_url( $repo_url . '/releases' ) . '" target="_blank">' . esc_html( $repo_url . '/releases' ) . '</a>'
                    ); ?>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Handle check for updates action.
     */
    public function handle_check_updates() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }

        check_admin_referer( 'wpass_check_updates_nonce' );

        WPASS_GitHub_Updater::clear_update_cache();

        wp_redirect( admin_url( 'options-general.php?page=wpass-settings&tab=updates&checked=1' ) );
        exit;
    }

    /**
     * Handle clear log action.
     */
    public function handle_clear_log() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }

        check_admin_referer( 'wpass_clear_log_nonce' );

        WPASS_Logger::clear_log();

        wp_redirect( admin_url( 'options-general.php?page=wpass-settings&tab=logs&cleared=1' ) );
        exit;
    }

    /**
     * Handle test share action.
     */
    public function handle_test_share() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }

        check_admin_referer( 'wpass_test_share_nonce' );

        // Get the latest published post
        $posts = get_posts( array(
            'numberposts' => 1,
            'post_status' => 'publish',
        ) );

        if ( empty( $posts ) ) {
            wp_redirect( admin_url( 'options-general.php?page=wpass-settings&tab=status&test=no_posts' ) );
            exit;
        }

        $handler = new WPASS_Share_Handler();
        $handler->do_share( $posts[0]->ID );

        wp_redirect( admin_url( 'options-general.php?page=wpass-settings&tab=status&test=done' ) );
        exit;
    }

    /**
     * Display admin notices.
     */
    public function admin_notices() {
        $screen = get_current_screen();
        if ( ! $screen || $screen->id !== 'settings_page_wpass-settings' ) {
            return;
        }

        if ( isset( $_GET['cleared'] ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>' .
                 esc_html__( 'Log cleared successfully.', 'wp-auto-social-share' ) .
                 '</p></div>';
        }

        if ( isset( $_GET['checked'] ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>' .
                 esc_html__( 'Update cache cleared. If a new version is available, you will see it in Dashboard > Updates.', 'wp-auto-social-share' ) .
                 '</p></div>';
        }

        if ( isset( $_GET['test'] ) ) {
            if ( $_GET['test'] === 'done' ) {
                echo '<div class="notice notice-success is-dismissible"><p>' .
                     esc_html__( 'Test share triggered. Check the Logs tab for results.', 'wp-auto-social-share' ) .
                     '</p></div>';
            } elseif ( $_GET['test'] === 'no_posts' ) {
                echo '<div class="notice notice-warning is-dismissible"><p>' .
                     esc_html__( 'No published posts found to test with.', 'wp-auto-social-share' ) .
                     '</p></div>';
            }
        }

        // Warn if no access token is configured
        if ( empty( get_option( 'wpass_access_token', '' ) ) ) {
            echo '<div class="notice notice-warning"><p>' .
                 esc_html__( 'WP Auto Social Share: Please configure your Meta access token to enable sharing.', 'wp-auto-social-share' ) .
                 '</p></div>';
        }
    }
}

// Initialize admin
new WPASS_Admin();
