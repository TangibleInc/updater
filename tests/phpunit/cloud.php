<?php
namespace tests\updater;
use tangible\updater;
use tangible\framework;
use tests\updater\utils;

class Cloud_TestCase extends \WP_UnitTestCase {

  public $plugin_name = 'test-plugin';

  function register_with_framework($config = []) {
    $name = $this->plugin_name;

    return framework\register_plugin(array_merge([
      'name'           => $name,
      'title'          => $name,
      'setting_prefix' => str_replace('-', '_', $name),
      'version'        => '0.0.0',
      'file_path'      => __DIR__ . '../plugin.php',
    ], $config));
  }

  function test_updater_license_get_set() {

    $name = $this->plugin_name;
    $license_key = 'abcdefg';

    $this->register_with_framework();

    updater\update_license_key($name, $license_key);

    $this->assertEquals( $license_key, updater\get_license_key($name) );
  }

  function test_updater_register_plugin_with_cloud() {

    $name = $this->plugin_name;
    $api_url = 'https://example.com';
    $cloud_id = '123';
    $license_key = 'abcdefg';

    $updater_url = $api_url . '/plugin-update';
    $activation_url = $api_url . '/plugin-activate';

    $plugin = $this->register_with_framework([
      'cloud_id' => $cloud_id,
      'updater_url' => $updater_url,
      'activation_url' => $activation_url,
    ]);

    updater\update_license_key($name, $license_key);
    $this->assertEquals( $license_key, updater\get_license_key($name) );

    updater\register_plugin($plugin);

    $this->assertTrue( isset(updater::$instance->update_checkers[ $name ]) );

    $checker = updater::$instance->update_checkers[ $name ];

    $this->assertTrue( isset($checker->metadataUrl) );

    $port = $_ENV['WP_ENV_TESTS_PORT'] ?? '3031';
    $test_site_url = 'http://localhost:' . $port;

    $expected =   $updater_url . '?' . http_build_query([
      'action' => 'get_metadata',
      'slug' => $name,
      'pluginId' => $cloud_id,
      'license' => $license_key,
      'url' => $test_site_url,
      'install_id' => updater\get_install_id($plugin),
    ]);

    $this->assertEquals($expected, $checker->metadataUrl);
  }

  function test_a_plugin_without_a_cloud_id_asks_tangible_one() {
    $name = 'no-cloud-id';
    updater\register_plugin([
      'name' => $name,
      'file' => __DIR__ . '/../plugin.php',
    ]);

    // The retired updater.tangible.one doesn't resolve any more (#36).
    // As with a cloud_id, TANGIBLE_CLOUD_URL points a site elsewhere.
    $this->assertSame(
      ( defined( 'TANGIBLE_CLOUD_URL' ) ? TANGIBLE_CLOUD_URL : 'https://api.tangible.one/api/edd' )
        . '?action=get_metadata&slug=' . $name,
      updater::$instance->update_checkers[ $name ]->metadataUrl
    );
  }

  function test_a_plugins_own_update_url_still_wins() {
    $name = 'own-update-url';
    updater\register_plugin([
      'name' => $name,
      'file' => __DIR__ . '/../plugin.php',
      'updater_url' => 'https://updates.example.com',
    ]);

    $this->assertSame(
      'https://updates.example.com?action=get_metadata&slug=' . $name,
      updater::$instance->update_checkers[ $name ]->metadataUrl
    );
  }

  function test_license_page() {
    $plugin = $this->register_with_framework();
    updater\register_plugin($plugin);

    ob_start();
    updater\render_license_page($plugin);
    $result = ob_get_clean();

    // Renders page without error
    $this->assertTrue(true);
  }

  function test_license_notice_hook() {

    global $wp_filter;

    // The registered name can differ from the real folder/file (e.g. name
    // tangible-searchsync-plugin living in tangible-searchsync/
    // tangible-searchsync.php). The row notice must hook the basename
    // WordPress actually fires for, never a reconstructed {name}/{name}.php.
    $first_plugin = $this->register_with_framework([
      'name'      => 'first-plugin-name',
      'cloud_id'  => 123,
      'base_path' => 'first-folder/first-plugin.php',
    ]);

    // No base_path: the basename is derived from file_path.
    $second_plugin = $this->register_with_framework([
      'name'     => 'second-plugin-name',
      'cloud_id' => 124
    ]);

    $third_plugin = $this->register_with_framework([
      'name' => 'third-plugin-name'
    ]);

    utils\mock_is_admin();

    updater\register_plugin($first_plugin);
    updater\register_plugin($second_plugin);
    updater\register_plugin($third_plugin);

    utils\unmock_is_admin();

    // Hooked by the real basename from base_path
    $action_name = 'after_plugin_row_first-folder/first-plugin.php';
    $this->assertTrue( isset($wp_filter[$action_name]) );
    $this->assertEquals(1, count($wp_filter[$action_name]->callbacks));

    // ...and NOT by the reconstructed {name}/{name}.php
    $action_name = "after_plugin_row_{$first_plugin->name}/{$first_plugin->name}.php";
    $this->assertEquals(false, isset($wp_filter[$action_name]));

    // Fallback when base_path is absent: derived from file_path
    $expected_basename = plugin_basename($second_plugin->file_path);
    $action_name = "after_plugin_row_{$expected_basename}";
    $this->assertTrue( isset($wp_filter[$action_name]) );
    $this->assertEquals(1, count($wp_filter[$action_name]->callbacks));

    // No cloud_id: no notice hook at all
    $action_name = "after_plugin_row_{$third_plugin->name}/{$third_plugin->name}.php";
    $this->assertEquals(false, isset($wp_filter[$action_name]));
  }
}
