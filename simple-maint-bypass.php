<?php
/**
 * Plugin Name: Simple Maint Bypass
 * Description: 軽量なメンテナンスモード切り替えと、合言葉による閲覧許可URLの発行。
 * Version: 1.0.0
 * Tested up to: 6.9.4
 * Requires PHP: 8.3.23
 * Author: masato shibuya(Image-box Co., Ltd.)
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SimpleMaintBypass {

    private $option_name = 'smb_settings';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'template_redirect', [ $this, 'check_maintenance_mode' ] );
        add_action( 'admin_bar_menu', [ $this, 'add_admin_bar_indicator' ], 999 );
    }

    public function add_admin_menu() {
        add_options_page( 'Maint Bypass', 'Maint Bypass', 'manage_options', 'simple-maint-bypass', [ $this, 'render_admin_page' ] );
    }

    public function register_settings() {
        register_setting( 'smb_group', $this->option_name );
    }

    /**
     * メンテナンス判定ロジック
     */
    public function check_maintenance_mode() {
        $options = get_option( $this->option_name );
        $enabled = isset( $options['enabled'] ) ? $options['enabled'] : false;
        $key     = isset( $options['key'] ) ? $options['key'] : '';

        // メンテナンス無効、またはログイン済みの管理者はスルー
        if ( ! $enabled || is_user_logged_in() || is_admin() ) return;

        // URLパラメータによるバイパス判定
        if ( ! empty( $key ) && isset( $_GET['maint_key'] ) && $_GET['maint_key'] === $key ) {
            setcookie( 'smb_bypass_' . COOKIEHASH, $key, time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN );
            return;
        }

        // Cookieによるバイパス判定
        if ( ! empty( $key ) && isset( $_COOKIE[ 'smb_bypass_' . COOKIEHASH ] ) && $_COOKIE[ 'smb_bypass_' . COOKIEHASH ] === $key ) {
            return;
        }

        // メンテナンス画面表示
        $message = ! empty( $options['message'] ) ? $options['message'] : '只今メンテナンス中です。';
        wp_die( $message, 'Maintenance Mode', [ 'response' => 503 ] );
    }

    /**
     * アドミンバーにON/OFF状態を表示（消し忘れ防止）
     */
    public function add_admin_bar_indicator( $wp_admin_bar ) {
        $options = get_option( $this->option_name );
        if ( isset( $options['enabled'] ) && $options['enabled'] ) {
            $wp_admin_bar->add_node( [
                'id'    => 'smb_status',
                'title' => '<span style="color:#ff4444;">● Maintenance ON</span>',
                'href'  => admin_url( 'options-general.php?page=simple-maint-bypass' ),
            ] );
        }
    }

    /**
     * 設定画面のレンダリング
     */
    public function render_admin_page() {
        $options = get_option( $this->option_name );
        $enabled = isset( $options['enabled'] ) ? $options['enabled'] : false;
        $key     = isset( $options['key'] ) ? $options['key'] : wp_generate_password( 12, false );
        $message = isset( $options['message'] ) ? $options['message'] : '只今メンテナンス中です。';
        $bypass_url = add_query_arg( 'maint_key', $key, home_url( '/' ) );
        ?>
        <div class="wrap">
            <h1>Simple Maint Bypass</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'smb_group' ); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">メンテナンスモード</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo $this->option_name; ?>[enabled]" value="1" <?php checked( $enabled, 1 ); ?>>
                                有効にする
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">バイパスキー (合言葉)</th>
                        <td>
                            <input type="text" name="<?php echo $this->option_name; ?>[key]" value="<?php echo esc_attr( $key ); ?>" class="regular-text">
                            <p class="description">URLの末尾に付与される一意の文字列です。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">クライアント用共有URL</th>
                        <td>
                            <code><?php echo esc_url( $bypass_url ); ?></code>
                            <p class="description">このURLをコピーして共有してください。一度アクセスすると24時間有効です。</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">表示メッセージ</th>
                        <td>
                            <textarea name="<?php echo $this->option_name; ?>[message]" rows="3" class="large-text"><?php echo esc_textarea( $message ); ?></textarea>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

new SimpleMaintBypass();


require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

$updateChecker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
    'https://github.com/ms13th-cyber/simple-maint-bypass/',
    __FILE__,
    'simple-maint-bypass'
);

$updateChecker->setBranch('main');