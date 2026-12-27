<?php

/** A second copy of the plugin, such as the wordpress.org edition next to the self-hosted one. */
class SecondCopyTest extends WP_UnitTestCase {
    private $folder;
    private $file;

    public function set_up() {
        parent::set_up();
        $this->folder = get_temp_dir() . 'prowoos-rest-posts-embedder';
        $this->file = $this->folder . '/prowoos-rest-posts-embedder.php';
        if (!is_dir($this->folder)) {
            mkdir($this->folder);
        }
        copy(dirname(__DIR__) . '/restpostsembedder.php', $this->file);
    }

    public function tear_down() {
        unlink($this->file);
        rmdir($this->folder);
        parent::tear_down();
    }

    private function notices() {
        ob_start();
        do_action('admin_notices');
        return ob_get_clean();
    }

    public function test_main_file_declares_nothing_itself() {
        // PHP declares a file's functions before running it, so a function in
        // the main file would be a fatal error in a second copy.
        $tokens = token_get_all(file_get_contents(dirname(__DIR__) . '/restpostsembedder.php'));
        foreach ($tokens as $i => $token) {
            if (is_array($token) && in_array($token[0], array(T_CLASS, T_INTERFACE, T_TRAIT), true)) {
                $this->fail('The main plugin file declares a class.');
            }
            if (is_array($token) && T_FUNCTION === $token[0]) {
                $next = $tokens[$i + 1];
                $after = is_array($next) && T_WHITESPACE === $next[0] ? $tokens[$i + 2] : $next;
                $this->assertSame('(', $after, 'The main plugin file declares a named function.');
            }
        }
    }

    public function test_second_copy_stays_out_of_the_way_and_tells_administrators() {
        $this->assertSame(dirname(__DIR__) . '/restpostsembedder.php', REST_POSTS_EMBEDDER_FILE);
        $shortcode = $GLOBALS['shortcode_tags']['rest_posts_embedder'];
        wp_set_current_user(self::factory()->user->create(array('role' => 'editor')));
        $before = $this->notices();

        require $this->file;

        $this->assertSame(dirname(__DIR__) . '/restpostsembedder.php', REST_POSTS_EMBEDDER_FILE);
        $this->assertSame($shortcode, $GLOBALS['shortcode_tags']['rest_posts_embedder']);
        $this->assertSame($before, $this->notices(), 'Only users who manage plugins see the notice.');

        $admin = self::factory()->user->create(array('role' => 'administrator'));
        if (is_multisite()) {
            grant_super_admin($admin);
        }
        wp_set_current_user($admin);
        $notice = $this->notices();
        $this->assertStringContainsString('ProWoos REST Posts Embedder is installed twice, in the folders ' . basename(dirname(__DIR__)) . ' and prowoos-rest-posts-embedder.', $notice);
        $this->assertStringContainsString('Your feed sources and settings are kept', $notice);
    }

    public function test_second_copy_refuses_to_be_activated() {
        require $this->file;
        try {
            do_action('activate_' . plugin_basename($this->file));
            $this->fail('Activation must be refused.');
        } catch (WPDieException $e) {
            $this->assertStringContainsString('ProWoos REST Posts Embedder is installed twice', $e->getMessage());
        }
    }

    public function test_loading_the_running_copy_again_does_nothing() {
        $before = $this->notices();
        require dirname(__DIR__) . '/restpostsembedder.php';
        wp_set_current_user(self::factory()->user->create(array('role' => 'administrator')));
        $this->assertStringNotContainsString('installed twice', $this->notices());
    }
}
