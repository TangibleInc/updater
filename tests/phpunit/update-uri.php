<?php
namespace tests\updater;
use tangible\updater;

/**
 * The Update URI declaration (#31, stage 1): a plugin that takes its updates from Tangible says so
 * in its header. Without it the plugin still registers, with a _doing_it_wrong() naming the line to
 * add.
 */
class Update_URI_TestCase extends \WP_UnitTestCase {

  private $files = [];

  function tearDown(): void {
    foreach ( $this->files as $file ) {
      @unlink( $file );
    }
    $this->files = [];
    parent::tearDown();
  }

  /** A plugin main file with the given header lines. */
  private function plugin_file( string $headers ) : string {
    $base = tempnam( sys_get_temp_dir(), 'updater-uri-' );
    $file = $base . '.php';
    file_put_contents( $file, "<?php\n/**\n{$headers}\n */\n" );
    array_push( $this->files, $base, $file );
    return $file;
  }

  function test_tangible_hosts_count() {
    $this->assertTrue( updater\is_tangible_update_uri( 'https://updater.tangible.one/example' ) );
    $this->assertTrue( updater\is_tangible_update_uri( 'https://api.tangible.one/api/edd' ) );
    $this->assertTrue( updater\is_tangible_update_uri( 'https://tangible.one/example' ) );
    $this->assertTrue( updater\is_tangible_update_uri( 'https://UPDATER.Tangible.One/example' ) );
  }

  function test_other_hosts_and_non_urls_do_not() {
    $this->assertFalse( updater\is_tangible_update_uri( '' ) );
    $this->assertFalse( updater\is_tangible_update_uri( 'false' ) );
    $this->assertFalse( updater\is_tangible_update_uri( 'https://wordpress.org/plugins/example/' ) );
    $this->assertFalse( updater\is_tangible_update_uri( 'w.org/plugin/example' ) );
    // A lookalike, not a subdomain.
    $this->assertFalse( updater\is_tangible_update_uri( 'https://nottangible.one/example' ) );
    $this->assertFalse( updater\is_tangible_update_uri( 'https://tangible.one.example.com/' ) );
  }

  function test_the_header_is_read_from_a_plugin_file() {
    $this->assertSame(
      'https://updater.tangible.one/test-plugin',
      updater\declared_update_uri( __DIR__ . '/../plugin.php' )
    );
    $this->assertSame( '', updater\declared_update_uri( $this->plugin_file( ' * Plugin Name: No URI' ) ) );
  }

  function test_no_plugin_header_means_nothing_to_ask() {
    // A theme's functions.php, or a path that does not exist.
    $this->assertNull( updater\declared_update_uri( $this->plugin_file( ' * Theme Name: A theme' ) ) );
    $this->assertNull( updater\declared_update_uri( __DIR__ . '/no-such-plugin.php' ) );
  }

  function test_a_declared_plugin_registers_quietly() {
    updater\register_plugin( [
      'name' => 'declared-plugin',
      'file' => $this->plugin_file( " * Plugin Name: Declared\n * Update URI: https://updater.tangible.one/declared-plugin" ),
    ] );

    $this->assertTrue( isset( updater::$instance->update_checkers['declared-plugin'] ) );
  }

  function test_an_undeclared_plugin_still_registers_and_is_told_what_to_add() {
    $this->setExpectedIncorrectUsage( 'tangible\updater\register_plugin' );

    updater\register_plugin( [
      'name' => 'undeclared-plugin',
      'file' => $this->plugin_file( ' * Plugin Name: Undeclared' ),
    ] );

    // Stage 1 changes no behaviour: the plugin still gets its update checker.
    $this->assertTrue( isset( updater::$instance->update_checkers['undeclared-plugin'] ) );
  }

  function test_a_wordpress_org_update_uri_is_told_too() {
    $this->setExpectedIncorrectUsage( 'tangible\updater\register_plugin' );

    updater\register_plugin( [
      'name' => 'directory-plugin',
      'file' => $this->plugin_file( " * Plugin Name: Directory\n * Update URI: https://wordpress.org/plugins/directory-plugin/" ),
    ] );
  }
}
