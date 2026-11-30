<?php

use function RestPostsEmbedder\Admin\sanitize_custom_css;
use function RestPostsEmbedder\Admin\styling_init;

/** The Custom CSS setting can be written only by users WordPress lets edit CSS. */
class CustomCssTest extends WP_UnitTestCase {
    private const STORED = '.embed-posts { color: red; }';
    private const SUBMITTED = '.embed-posts { color: blue; }';

    public function set_up() {
        parent::set_up();
        update_option('rest_posts_embedder_custom_css', self::STORED);
        styling_init();
    }

    private function log_in($role, $super_admin = false) {
        $user = self::factory()->user->create(array('role' => $role));
        if ($super_admin && is_multisite()) {
            grant_super_admin($user);
        }
        wp_set_current_user($user);
    }

    public function test_user_who_can_edit_css_saves_it_without_tags() {
        $this->log_in('administrator', true);
        $this->assertTrue(current_user_can('edit_css'));
        update_option('rest_posts_embedder_custom_css', '<p>' . self::SUBMITTED . '</p><script>alert(1)</script>');
        $this->assertSame(self::SUBMITTED, get_option('rest_posts_embedder_custom_css'));
        update_option('rest_posts_embedder_custom_css', '');
        $this->assertSame('', get_option('rest_posts_embedder_custom_css'));
    }

    /** @dataProvider submitted_values */
    public function test_user_who_cannot_edit_css_leaves_the_stored_css_as_it_is($submitted) {
        $this->log_in('author');
        $this->assertFalse(current_user_can('edit_css'));
        update_option('rest_posts_embedder_custom_css', $submitted);
        $this->assertSame(self::STORED, get_option('rest_posts_embedder_custom_css'));
    }

    public static function submitted_values() {
        // options.php saves null for a field that was not submitted, as a
        // disabled textarea is.
        return array('other css' => array(self::SUBMITTED), 'emptied' => array(''), 'field not submitted' => array(null));
    }

    public function test_site_administrator_of_a_network_cannot_change_the_css() {
        if (!is_multisite()) {
            $this->markTestSkipped('Runs with composer test:multisite.');
        }
        $this->log_in('administrator');
        $this->assertTrue(current_user_can('manage_options'));
        $this->assertFalse(current_user_can('edit_css'));
        update_option('rest_posts_embedder_custom_css', self::SUBMITTED);
        $this->assertSame(self::STORED, get_option('rest_posts_embedder_custom_css'));
        // The other styling settings are still theirs to change.
        update_option('rest_posts_embedder_columns_desktop', 3);
        $this->assertEquals(3, get_option('rest_posts_embedder_columns_desktop'));
    }

    public function test_nothing_is_stored_when_there_was_no_css_and_the_user_cannot_edit_it() {
        delete_option('rest_posts_embedder_custom_css');
        $this->log_in('author');
        $this->assertSame('', sanitize_custom_css(self::SUBMITTED));
    }

    public function test_field_is_disabled_for_a_user_who_cannot_edit_css() {
        $this->log_in('administrator', true);
        ob_start();
        \RestPostsEmbedder\Admin\render_styling_settings();
        $html = ob_get_clean();
        $this->assertStringNotContainsString('not allowed to edit CSS', $html);
        $this->assertDoesNotMatchRegularExpression('/<textarea id="rest_posts_embedder_custom_css"[^>]*disabled/', $html);

        add_filter('map_meta_cap', array($this, 'deny_edit_css'), 10, 2);
        ob_start();
        \RestPostsEmbedder\Admin\render_styling_settings();
        $html = ob_get_clean();
        remove_filter('map_meta_cap', array($this, 'deny_edit_css'), 10);
        $this->assertStringContainsString('not allowed to edit CSS', $html);
        $this->assertMatchesRegularExpression('/<textarea id="rest_posts_embedder_custom_css"[^>]*disabled/', $html);
        $this->assertStringContainsString(esc_textarea(self::STORED), $html);
    }

    public function deny_edit_css($caps, $cap) {
        return 'edit_css' === $cap ? array('do_not_allow') : $caps;
    }
}
