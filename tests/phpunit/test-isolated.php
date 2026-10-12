<?php
/**
 * Tests that change the whole process, run in a pass of their own (phpunit --group isolated): the trusted proxy
 * constant and the constant that locks the mode stay defined once set (that test runs last), and uninstall.php
 * really drops the table, which commits the open transaction.
 * WP_UnitTestCase turns DROP TABLE into DROP TEMPORARY TABLE: without removing that filter, an uninstall test
 * would pass while the table stays in place.
 *
 * @group isolated
 */
class Test_Coquille_Revue_Isolated extends Coquille_Revue_Test_Case {

    public function test_1_forwarded_header_is_ignored_without_the_constant() {
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.5';
        $this->assertSame('192.0.2.10', coquille_revue_get_client_ip());
        $_SERVER['REMOTE_ADDR'] = 'not an address';
        $this->assertSame('0.0.0.0', coquille_revue_get_client_ip());
        unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    }

    public function test_2_trusted_proxy_header_gives_its_last_address() {
        define('COQUILLE_REVUE_TRUSTED_PROXY_HEADER', 'HTTP_X_FORWARDED_FOR');
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.5, 198.51.100.9';
        $this->assertSame('198.51.100.9', coquille_revue_get_client_ip(), 'the address added by the proxy, not the one sent by the visitor');
        $_SERVER['HTTP_X_FORWARDED_FOR'] = 'garbage';
        $this->assertSame('192.0.2.10', coquille_revue_get_client_ip(), 'invalid header: address of the connection');
        unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    }

    public function test_3_uninstall_removes_the_table_settings_and_tasks_of_every_site() {
        global $wpdb;
        $this->insert_annotation();
        update_option('coquille_revue_show_credit', 1);
        update_option('coquille_revue_thank_contributors', 0);
        update_option('coquille_revue_digest_last_id', 5);
        update_option('coquille_revue_site_mode', 'public');
        update_site_option('coquille_revue_require_login', 0);
        update_site_option('coquille_revue_site_admins_choose_mode', 1);
        coquille_revue_schedule_events();
        wp_schedule_single_event(time() + 100, 'coquille_revue_send_digest');
        $other = null;
        if (is_multisite()) {
            $other = self::factory()->blog->create();
            switch_to_blog($other);
            update_option('coquille_revue_show_credit', 1);
            update_option('coquille_revue_site_mode', 'private');
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'coquille_revue_purge_personal_data');
            restore_current_blog();
        }
        $current = get_current_blog_id();

        remove_filter('query', [$this, '_drop_temporary_tables']);
        remove_filter('query', [$this, '_create_temporary_tables']);
        if (!defined('WP_UNINSTALL_PLUGIN')) {
            define('WP_UNINSTALL_PLUGIN', 'coquille-revue/coquille-revue.php');
        }
        include dirname(__DIR__, 2) . '/uninstall.php';
        $table_left = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like(coquille_revue_table())));
        // Put the table back for the next runs.
        coquille_revue_create_table();
        update_site_option('coquille_revue_db_version', COQUILLE_REVUE_DB_VERSION);

        $this->assertNull($table_left, 'table dropped');
        $this->assertSame($current, get_current_blog_id(), 'back on the starting site');
        foreach (['coquille_revue_show_credit', 'coquille_revue_thank_contributors', 'coquille_revue_digest_last_id', 'coquille_revue_site_mode'] as $option) {
            $this->assertFalse(get_option($option), $option);
        }
        $this->assertFalse(get_site_option('coquille_revue_require_login'));
        $this->assertFalse(get_site_option('coquille_revue_site_admins_choose_mode'));
        $this->assertFalse(wp_next_scheduled('coquille_revue_purge_personal_data'));
        $this->assertFalse(wp_next_scheduled('coquille_revue_send_digest'));
        if ($other) {
            switch_to_blog($other);
            $this->assertFalse(get_option('coquille_revue_show_credit'), 'option of another site');
            $this->assertFalse(get_option('coquille_revue_site_mode'), 'mode of another site');
            $this->assertFalse(wp_next_scheduled('coquille_revue_purge_personal_data'), 'task of another site');
            restore_current_blog();
        }
    }

    // Runs last: COQUILLE_REVUE_REQUIRE_LOGIN wins over the network default and the mode of the site, and no form can
    // change them, even for the super admin.
    public function test_4_the_constant_locks_the_mode_over_every_setting() {
        update_site_option('coquille_revue_require_login', 1);
        update_option('coquille_revue_site_mode', 'private');
        define('COQUILLE_REVUE_REQUIRE_LOGIN', false);
        $this->assertFalse(coquille_revue_is_login_required(), 'public, whatever the network default and the mode of the site');
        $this->assertSame('constant', coquille_revue_login_mode_source());

        $admin = self::factory()->user->create(['role' => 'administrator']);
        $forms = ['toggle_public' => []];
        if (is_multisite()) {
            grant_super_admin($admin);
            $forms += [
                'save_site_mode'    => ['coquille_revue_site_mode' => 'public'],
                'save_network_mode' => ['coquille_revue_network_mode' => 'public', 'coquille_revue_site_admins_choose_mode' => '1'],
            ];
        }
        wp_set_current_user($admin);
        foreach ($forms as $action => $fields) {
            $_POST = $fields;
            $this->nonce('coquille_revue_' . $action);
            [$kind, $to] = $this->run_handler('coquille_revue_handle_' . $action);
            $this->assertSame('redirect', $kind, $action);
            $this->assertStringContainsString('coquille_revue_msg=mode_locked', $to, $action);
        }
        $this->assertTrue(coquille_revue_network_requires_login(), 'network default unchanged');
        $this->assertFalse(coquille_revue_site_admins_choose_mode(), 'permission unchanged');
        if (is_multisite()) {
            $this->assertSame('private', coquille_revue_site_mode(), 'mode of the site unchanged');
        }

        $_GET = ['page' => 'coquille-revue'];
        ob_start();
        coquille_revue_admin_page();
        $html = ob_get_clean();
        $this->assertStringContainsString('Locked by <code>wp-config.php</code>', $html);
        foreach (['coquille_revue_toggle_public', 'coquille_revue_save_site_mode', 'coquille_revue_save_network_mode'] as $form) {
            $this->assertStringNotContainsString($form, $html, $form);
        }

        WP_CLI::$output = [];
        (new Coquille_Revue_CLI())->status([]);
        $status = json_decode(implode("\n", WP_CLI::$output), true);
        $this->assertSame(['public', 'constant'], [$status['mode'], $status['mode_source']]);
        $_GET     = [];
        $_POST    = [];
        $_REQUEST = [];
    }
}
