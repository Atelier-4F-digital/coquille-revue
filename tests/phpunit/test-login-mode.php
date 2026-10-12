<?php
// Public/private mode: network default (the only setting on a single site), mode chosen for a site on multisite, who
// may change what (capability and token of each form), the page and the WP-CLI report. The constant that locks the
// mode is tested in the isolated group: once defined, it stays for the whole process.
class Test_Coquille_Revue_Login_Mode extends Coquille_Revue_Test_Case {

    public function set_up() {
        parent::set_up();
        delete_site_option('coquille_revue_require_login');
        delete_site_option('coquille_revue_site_admins_choose_mode');
        delete_option('coquille_revue_site_mode');
        WP_CLI::$output = [];
    }

    public function tear_down() {
        $_GET     = [];
        $_POST    = [];
        $_REQUEST = [];
        parent::tear_down();
    }

    private function multisite_only() {
        if (!is_multisite()) {
            $this->markTestSkipped('Multisite only: run with WP_MULTISITE=1.');
        }
    }

    private function user($role, $super_admin = false) {
        $user = self::factory()->user->create(['role' => $role]);
        if ($super_admin) {
            grant_super_admin($user);
        }
        wp_set_current_user($user);
        return $user;
    }

    // Form of the page as the browser sends it: fields, token, then the handler.
    private function submit($action, $fields, $token = null) {
        $_POST = $fields;
        $this->nonce($token ?? 'coquille_revue_' . $action);
        return $this->run_handler('coquille_revue_handle_' . $action);
    }

    private function page() {
        $_GET = ['page' => 'coquille-revue'];
        ob_start();
        coquille_revue_admin_page();
        return ob_get_clean();
    }

    private function cli_status() {
        WP_CLI::$output = [];
        (new Coquille_Revue_CLI())->status([]);
        return json_decode(implode("\n", WP_CLI::$output), true);
    }

    public function test_private_by_default_and_nothing_to_migrate() {
        $this->assertTrue(coquille_revue_is_login_required());
        $this->assertSame('inherit', coquille_revue_site_mode(), 'no setting saved for the site: it inherits');
        $this->assertSame(is_multisite() ? 'network' : 'setting', coquille_revue_login_mode_source());
        $this->assertFalse(coquille_revue_site_admins_choose_mode());

        update_site_option('coquille_revue_require_login', 0);
        $this->assertFalse(coquille_revue_is_login_required(), 'the setting of 2.6.0 keeps its meaning');
    }

    public function test_a_single_site_has_one_setting() {
        if (is_multisite()) {
            $this->markTestSkipped('Single site only.');
        }
        update_option('coquille_revue_site_mode', 'public');
        $this->assertTrue(coquille_revue_is_login_required(), 'a site mode is ignored on a single site');
        $this->assertSame('inherit', coquille_revue_site_mode());

        $this->user('administrator');
        $this->assertSame('die', $this->submit('save_site_mode', ['coquille_revue_site_mode' => 'public'])[0]);
        $this->assertSame('die', $this->submit('save_network_mode', ['coquille_revue_network_mode' => 'public'])[0]);
        [$kind, $to] = $this->submit('toggle_public', []);
        $this->assertSame('redirect', $kind);
        $this->assertStringContainsString('coquille_revue_msg=now_public', $to);
        $this->assertFalse(coquille_revue_is_login_required());

        $html = $this->page();
        $this->assertStringContainsString('action=coquille_revue_toggle_public', $html);
        $this->assertStringNotContainsString('coquille_revue_save_site_mode', $html);
        $this->assertStringNotContainsString('coquille_revue_save_network_mode', $html);

        $this->user('editor');
        $html = $this->page();
        $this->assertStringNotContainsString('coquille_revue_toggle_public', $html);
        $this->assertStringNotContainsString('Set by the network administrator', $html);

        $this->assertSame(['plugin_version' => COQUILLE_REVUE_VERSION, 'site_url' => home_url(), 'mode' => 'public', 'mode_source' => 'setting'], $this->cli_status());
    }

    public function test_the_mode_of_a_site_wins_over_the_network_default() {
        $this->multisite_only();
        $other = self::factory()->blog->create();

        update_option('coquille_revue_site_mode', 'public');
        $this->assertFalse(coquille_revue_is_login_required(), 'public site in a private network');
        $this->assertSame('site', coquille_revue_login_mode_source());
        switch_to_blog($other);
        $this->assertTrue(coquille_revue_is_login_required(), 'another site still inherits');
        $this->assertSame('network', coquille_revue_login_mode_source());
        restore_current_blog();

        update_site_option('coquille_revue_require_login', 0);
        update_option('coquille_revue_site_mode', 'private');
        $this->assertTrue(coquille_revue_is_login_required(), 'private site in a public network');
        update_option('coquille_revue_site_mode', 'anything');
        $this->assertSame('inherit', coquille_revue_site_mode(), 'an unknown value inherits');
        $this->assertFalse(coquille_revue_is_login_required());
    }

    // The mode in force is the one that the API and the page apply.
    public function test_the_api_applies_the_mode_of_the_site() {
        $this->multisite_only();
        update_site_option('coquille_revue_require_login', 0);
        update_option('coquille_revue_site_mode', 'private');
        $this->assertSame(401, $this->post_annotation()->get_status());
        $this->assertFalse(coquille_revue_overlay_enabled());

        update_site_option('coquille_revue_require_login', 1);
        update_option('coquille_revue_site_mode', 'public');
        $this->assertSame(201, $this->post_annotation()->get_status());
        $this->assertTrue(coquille_revue_overlay_enabled());
    }

    public function test_who_may_choose_the_mode_of_a_site() {
        $this->multisite_only();
        $public = ['coquille_revue_site_mode' => 'public'];

        $admin = $this->user('administrator');
        $this->assertSame('die', $this->submit('save_site_mode', $public)[0], 'not allowed by the super admin');
        $this->assertSame('inherit', coquille_revue_site_mode());

        update_site_option('coquille_revue_site_admins_choose_mode', 1);
        $this->user('editor');
        $this->assertSame('die', $this->submit('save_site_mode', $public)[0], 'editor');
        $outsider = self::factory()->user->create();
        remove_user_from_blog($outsider, get_current_blog_id());
        wp_set_current_user($outsider);
        $this->assertSame('die', $this->submit('save_site_mode', $public)[0], 'network user who is not a member');

        wp_set_current_user($admin);
        $this->assertSame('die', $this->submit('save_site_mode', $public, 'coquille_revue_save_settings')[0], 'token of another form');
        $this->assertSame('inherit', coquille_revue_site_mode());
        [$kind, $to] = $this->submit('save_site_mode', $public);
        $this->assertSame('redirect', $kind);
        $this->assertStringContainsString('coquille_revue_msg=site_mode_saved', $to);
        $this->assertSame('public', coquille_revue_site_mode());
        $this->assertFalse(coquille_revue_is_login_required());

        foreach (['', 'publique', 'inherit-public', ['public']] as $value) {
            $this->assertStringContainsString('coquille_revue_msg=mode_invalid', $this->submit('save_site_mode', ['coquille_revue_site_mode' => $value])[1], wp_json_encode($value));
        }
        $this->assertStringContainsString('coquille_revue_msg=mode_invalid', $this->submit('save_site_mode', [])[1], 'no field');
        $this->assertSame('public', coquille_revue_site_mode(), 'an invalid value changes nothing');

        $this->submit('save_site_mode', ['coquille_revue_site_mode' => 'inherit']);
        $this->assertFalse(get_option('coquille_revue_site_mode'), 'inherit deletes the choice of the site');

        // The network setting is reserved to the super admin, who may always choose the mode of a site.
        $this->assertSame('die', $this->submit('save_network_mode', ['coquille_revue_network_mode' => 'public'])[0], 'site administrator');
        $this->assertTrue(coquille_revue_network_requires_login());
        update_site_option('coquille_revue_site_admins_choose_mode', 0);
        $this->user('administrator', true);
        $this->assertSame('redirect', $this->submit('save_site_mode', ['coquille_revue_site_mode' => 'private'])[0], 'super admin');
        $this->assertSame('private', coquille_revue_site_mode());
    }

    public function test_network_settings_are_for_the_super_admin() {
        $this->multisite_only();
        $fields = ['coquille_revue_network_mode' => 'public', 'coquille_revue_site_admins_choose_mode' => '1'];

        $this->user('administrator');
        $this->assertSame('die', $this->submit('save_network_mode', $fields)[0], 'site administrator');
        $this->assertSame('die', $this->submit('toggle_public', [])[0], 'site administrator');

        $this->user('administrator', true);
        $this->assertSame('die', $this->submit('save_network_mode', $fields, 'coquille_revue_save_site_mode')[0], 'token of another form');
        $this->assertTrue(coquille_revue_network_requires_login());
        $this->assertFalse(coquille_revue_site_admins_choose_mode());

        [$kind, $to] = $this->submit('save_network_mode', $fields);
        $this->assertSame('redirect', $kind);
        $this->assertStringContainsString('coquille_revue_msg=network_mode_saved', $to);
        $this->assertFalse(coquille_revue_network_requires_login());
        $this->assertTrue(coquille_revue_site_admins_choose_mode());

        $this->assertStringContainsString('coquille_revue_msg=mode_invalid', $this->submit('save_network_mode', ['coquille_revue_network_mode' => 'inherit'])[1]);
        $this->assertTrue(coquille_revue_site_admins_choose_mode(), 'an invalid value changes nothing');

        // Turning the permission off keeps the modes that the sites chose.
        update_option('coquille_revue_site_mode', 'private');
        $this->submit('save_network_mode', ['coquille_revue_network_mode' => 'public']);
        $this->assertFalse(coquille_revue_site_admins_choose_mode());
        $this->assertSame('private', coquille_revue_site_mode());

        // The button switches the network default, never the mode of the site.
        [, $to] = $this->submit('toggle_public', []);
        $this->assertStringContainsString('coquille_revue_msg=network_mode_saved', $to);
        $this->assertTrue(coquille_revue_network_requires_login());
        $this->submit('toggle_public', []);
        $this->assertFalse(coquille_revue_network_requires_login(), 'switched back, although this site stays private');
        $this->assertSame('private', coquille_revue_site_mode());
    }

    public function test_the_page_shows_the_mode_its_source_and_the_allowed_forms() {
        $this->multisite_only();
        $this->user('administrator');
        $html = $this->page();
        $this->assertStringContainsString('Network default, inherited by this site', $html);
        $this->assertStringContainsString('Set by the network administrator', $html);
        $this->assertStringNotContainsString('coquille_revue_save_site_mode', $html);
        $this->assertStringNotContainsString('coquille_revue_save_network_mode', $html);
        $this->assertStringNotContainsString('coquille_revue_toggle_public', $html);

        update_site_option('coquille_revue_site_admins_choose_mode', 1);
        update_option('coquille_revue_site_mode', 'public');
        $html = $this->page();
        $this->assertStringContainsString('Chosen for this site (network default: Private mode)', $html);
        $this->assertStringNotContainsString('Set by the network administrator', $html);
        $this->assertMatchesRegularExpression('~<form method="post" action="[^"]+admin-post\.php" class="coquille-revue-settings coquille-revue-mode-form"><input type="hidden" name="action" value="coquille_revue_save_site_mode"><input type="hidden" id="_wpnonce" name="_wpnonce" value="[0-9a-f]+" />~', $html);
        $this->assertMatchesRegularExpression('~<option value="public" selected=\'selected\'>Public mode</option>~', $html);
        $this->assertStringContainsString('<option value="inherit">Inherit the network default (Private mode)</option>', $html);
        $this->assertStringNotContainsString('coquille_revue_save_network_mode', $html);

        $this->user('editor');
        $html = $this->page();
        $this->assertStringContainsString('Chosen for this site', $html);
        $this->assertStringNotContainsString('coquille_revue_save_site_mode', $html);

        $this->user('administrator', true);
        $html = $this->page();
        $this->assertStringContainsString('value="coquille_revue_save_site_mode"', $html);
        $this->assertMatchesRegularExpression('~value="coquille_revue_save_network_mode"><input type="hidden" id="_wpnonce" name="_wpnonce" value="[0-9a-f]+" />~', $html);
        $this->assertStringContainsString('<option value="private" selected=\'selected\'>Private mode</option>', $html);
        $this->assertMatchesRegularExpression('~name="coquille_revue_site_admins_choose_mode" value="1" checked=\'checked\'~', $html);
        $this->assertStringNotContainsString('coquille_revue_toggle_public', $html, 'the network form replaces the button');
    }

    // The network default does not change the sites that chose their own mode: the super admin sees which ones they are,
    // whoever chose it, with a link to the page of each site.
    public function test_the_network_settings_list_the_sites_with_their_own_mode() {
        $this->multisite_only();
        $public  = self::factory()->blog->create(['path' => '/coquille-public/']);
        $private = self::factory()->blog->create(['path' => '/coquille-private/']);
        self::factory()->blog->create(['path' => '/coquille-inherit/']);
        update_blog_option($public, 'coquille_revue_site_mode', 'public');
        update_blog_option($private, 'coquille_revue_site_mode', 'private');
        $this->assertSame([$public => 'public', $private => 'private'], coquille_revue_sites_with_own_mode());

        $this->user('administrator', true);
        $html = $this->page();
        $this->assertStringContainsString('2 sites have their own mode and do not follow this default:', $html);
        foreach ([$public => 'coquille-public/</a> — Public mode', $private => 'coquille-private/</a> — Private mode'] as $id => $text) {
            $this->assertStringContainsString('<a href="' . esc_url(get_admin_url($id, 'admin.php?page=coquille-revue')) . '">', $html);
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('coquille-inherit/', $html);
        $this->assertStringNotContainsString('Only the first', $html);

        // Still listed once the administrators may no longer choose: their modes stay in force.
        update_site_option('coquille_revue_site_admins_choose_mode', 0);
        $this->assertStringContainsString('2 sites have their own mode', $this->page());

        // Not shown to an administrator of a site, even allowed to choose its mode.
        update_site_option('coquille_revue_site_admins_choose_mode', 1);
        $this->user('administrator');
        $this->assertStringNotContainsString('their own mode', $this->page());

        delete_blog_option($public, 'coquille_revue_site_mode');
        $this->user('administrator', true);
        $this->assertStringContainsString('1 site has its own mode and does not follow this default:', $this->page());
        delete_blog_option($private, 'coquille_revue_site_mode');
        $this->assertStringContainsString('Every site follows this default.', $this->page());
    }

    public function test_cli_status_reports_the_mode_and_its_source() {
        $this->multisite_only();
        $expected = [
            'plugin_version'         => COQUILLE_REVUE_VERSION,
            'site_url'               => home_url(),
            'mode'                   => 'private',
            'mode_source'            => 'network',
            'site_mode'              => 'inherit',
            'network_default'        => 'private',
            'site_admins_can_choose' => false,
        ];
        $this->assertSame($expected, $this->cli_status());

        update_option('coquille_revue_site_mode', 'public');
        update_site_option('coquille_revue_site_admins_choose_mode', 1);
        $this->assertSame(array_merge($expected, ['mode' => 'public', 'mode_source' => 'site', 'site_mode' => 'public', 'site_admins_can_choose' => true]), $this->cli_status());
    }

    public function test_cli_status_needs_both_arguments_to_change_a_status() {
        $id = $this->insert_annotation();
        try {
            (new Coquille_Revue_CLI())->status([(string) $id]);
            $this->fail('status with the number only');
        } catch (Coquille_Revue_Test_CLI_Error $e) {
            $this->assertStringContainsString('Give the annotation number and its new status', $e->getMessage());
        }
        $this->assertSame('pending', $this->get_annotation($id)['status']);
        (new Coquille_Revue_CLI())->status([(string) $id, 'rejected']);
        $this->assertSame('rejected', $this->get_annotation($id)['status']);
    }
}
