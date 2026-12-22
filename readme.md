# Updater

Plugin and theme updater module

Based on:

- [Plugin update checker](https://github.com/YahnisElsts/plugin-update-checker/)

Updates and licenses are served by [tangible.one](https://tangible.one).

#### Source code

https://github.com/tangibleinc/updater

## Install

Add as dependency in `composer.json` and run `composer update`.

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "git@github.com:tangibleinc/updater"
    }
  ],
  "require": {
    "tangible/updater": "dev-main"
  },
  "minimum-stability": "dev"
}
```

Or install as a module in `tangible.config.js`.

```js
export default {
  install: [
    {
      git: 'git@github.com:tangibleinc/updater',
      dest: 'vendor/tangible/updater',
      branch: 'main',
    },
  ]
}
```

## Who it is for

Plugins distributed through tangible.one, free or licensed. **Not** plugins hosted on WordPress.org: the directory serves their updates, and Plugin Check rejects update-checker code in their zip whether or not it runs (`plugin_updater_detected`). Don't install this module in one; leave it out of `tangible.config.js` and `composer.json`.

A plugin that uses it declares that in its header, with WordPress's `Update URI` (5.8+) naming a tangible.one host:

```php
/**
 * Plugin Name: Example Plugin
 * Update URI: https://updater.tangible.one/example-plugin
 */
```

Core then stops asking WordPress.org about the plugin, so a directory plugin with the same slug can't replace it. The updater registers a plugin without the header for now, with a `_doing_it_wrong()` notice under `WP_DEBUG`; a later release will register only plugins that declare it (#31).

## Use

After loading the updater, its newest version instance is ready on `plugins_loaded` action.

```php
use tangible\updater;

require_once __DIR__ . '/vendor/tangible/updater/index.php';

add_action('plugins_loaded', function() {

  updater\register_plugin([
    'name' => 'example-plugin',
    'file' => __FILE__
  ]);
});
```

Register the plugin with its name and file path. Updates come from `https://api.tangible.one/api/edd`, which knows the plugin by `name`: that has to be its asset slug on tangible.one, unless the plugin sets `cloud_id` (below). A plugin that isn't published there gets no updates.

### Framework

When registering with the Framework module, the same plugin instance can be passed to the Updater.

```php
use tangible\framework;
use tangible\updater;

require_once __DIR__ . '/vendor/tangible/framework/index.php';
require_once __DIR__ . '/vendor/tangible/updater/index.php';

add_action('plugins_loaded', function() {

  $plugin = framework\register_plugin([
    'name' => 'example-plugin',
    // ...
  ]);

  updater\register_plugin($plugin);
});
```

### Cloud

Optionally set the property `cloud_id` to pass additional parameters to tangible.one.

```php
updater\register_plugin([
  'name' => $plugin->name,
  'file' => __FILE__,
  'cloud_id' => '',       // Plugin ID (Required)
  'updater_url' => '',    // Update URL (Optional)
  'activation_url' => '', // License activation URL (Optional)
]);
```

With `cloud_id` set, both URLs default to `https://api.tangible.one/api/edd`. To point a site at staging or a local environment, define `TANGIBLE_CLOUD_URL` in `wp-config.php`:

```php
define('TANGIBLE_CLOUD_URL', 'https://api.staging.tangible.one/api/edd');
```

### Licensing

This feature requires a plugin to be registered with the [Framework](https://github.com/tangibleinc/framework) module, which adds a plugin settings page.

The plugin needs to register a settings tab for the user to enter a license key. The saved value is passed in the request to tangible.one.

```php
use tangible\framework;
use tangible\updater;

$plugin = framework\register_plugin([ ... ]);

framework\register_plugin_settings($plugin, [
  'tabs' => [
    'license' => [
      'title' => 'License',
      'callback' => function($plugin) {
        updater\render_license_page($plugin);
      }
    ],
  ],
]);
```

## Develop

Prerequisites: [Git](https://git-scm.com/), [Node](https://nodejs.org), [Docker](https://docs.docker.com/engine/)

Clone project and install dependencies.

```sh
git clone https://github.com/tangibleinc/updater
cd updater
npm install
```

### Dev dependencies

Optionally, install dev dependencies for testing.

```sh
npm run install:dev
```

To keep them updated, run:

```sh
npm run update:dev
```

### Local site

Start local dev server for WordPress test site using [`wp-env`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env).

```sh
npm run start
```

When running the first time, install Composer dev dependencies for testing.

```sh
npm run composer:install
```

Run tests.

```sh
npm run test
```

Stop the server.

```sh
npm run stop
```

Remove Docker images and volumes for the sites.

```sh
npm run destroy
```

### Customize environment

Create a file named [`.wp-env.override.json`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/#wp-env-override-json) to customize the WordPress environment. This file is listed in `.gitignore` so it's local to your setup.

It's useful for changing the site port numbers or mounting local folders into the virtual file system. For example, to link another plugin in the parent directory:

```json
{
  "mappings": {
    "wp-content/plugins/example-plugin": "../example-plugin"
  }
}
```
