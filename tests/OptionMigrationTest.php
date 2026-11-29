<?php

use function RestPostsEmbedder\legacy_option_names;
use function RestPostsEmbedder\migrate_legacy_options;

/** Settings stored under the embed_posts_ names before 3.11.0. */
class OptionMigrationTest extends WP_UnitTestCase {
    private const OLD_VALUES = array(
        'embed_posts_endpoint' => 'https://93.184.216.34/wp-json/wp/v2/posts',
        'embed_posts_count' => '7',
        'embed_posts_layout' => 'grid',
        'embed_posts_excerpt_length' => '0',
        'embed_posts_columns_desktop' => '3',
        'embed_posts_columns_mobile' => '2',
        'embed_posts_show_images_desktop' => '0',
        'embed_posts_show_images_mobile' => '1',
        'embed_posts_custom_css' => '.embed-posts { color: red; }',
        'embed_posts_cache_expiration' => 'custom',
        'embed_posts_cache_custom_hours' => '12',
    );

    public function set_up() {
        parent::set_up();
        foreach (legacy_option_names() as $old => $new) {
            delete_option($old);
            delete_option($new);
        }
        delete_option('rest_posts_embedder_options_version');
    }

    public function test_every_old_setting_has_a_new_name() {
        $this->assertSame(array_keys(self::OLD_VALUES), array_keys(legacy_option_names()));
        foreach (legacy_option_names() as $old => $new) {
            $this->assertSame('rest_posts_embedder_' . substr($old, strlen('embed_posts_')), $new);
        }
    }

    public function test_old_settings_are_copied_and_kept() {
        foreach (self::OLD_VALUES as $old => $value) {
            update_option($old, $value);
        }
        migrate_legacy_options();
        foreach (legacy_option_names() as $old => $new) {
            $this->assertSame(self::OLD_VALUES[$old], get_option($new), $new);
            $this->assertSame(self::OLD_VALUES[$old], get_option($old), "$old stays for a rollback.");
        }
        $this->assertSame('1', get_option('rest_posts_embedder_options_version'));
    }

    public function test_falsy_old_values_are_copied_too() {
        update_option('embed_posts_show_images_desktop', '0');
        update_option('embed_posts_excerpt_length', 0);
        migrate_legacy_options();
        $this->assertSame('0', get_option('rest_posts_embedder_show_images_desktop'));
        $this->assertSame('0', (string) get_option('rest_posts_embedder_excerpt_length', 'missing'));
    }

    public function test_a_setting_already_under_its_new_name_is_not_overwritten() {
        update_option('embed_posts_count', '7');
        update_option('rest_posts_embedder_count', '4');
        migrate_legacy_options();
        $this->assertSame('4', get_option('rest_posts_embedder_count'));
    }

    public function test_it_runs_once() {
        update_option('embed_posts_count', '7');
        migrate_legacy_options();
        update_option('rest_posts_embedder_count', '9');
        delete_option('rest_posts_embedder_layout');
        update_option('embed_posts_layout', 'grid');
        migrate_legacy_options();
        $this->assertSame('9', get_option('rest_posts_embedder_count'));
        $this->assertFalse(get_option('rest_posts_embedder_layout'), 'A second run copies nothing.');
    }

    public function test_new_site_gets_no_settings_from_it() {
        migrate_legacy_options();
        foreach (legacy_option_names() as $new) {
            $this->assertFalse(get_option($new), $new);
        }
        $this->assertSame('1', get_option('rest_posts_embedder_options_version'));
    }

    public function test_migrated_settings_drive_the_output() {
        update_option('embed_posts_columns_desktop', '4');
        update_option('embed_posts_custom_css', '.embed-posts { color: red; }');
        migrate_legacy_options();
        $css = \RestPostsEmbedder\Shortcodes\build_inline_css();
        $this->assertStringContainsString('--rpe-cols: 4;', $css);
        $this->assertStringContainsString('.embed-posts { color: red; }', $css);
    }
}
