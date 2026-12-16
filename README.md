stack-mu-plugin
===
Bitpoke Stack must use plugin for WordPress.

It provides integration for the [Bitpoke Stack](https://www.bitpoke.io/stack)
functionalities with WordPress and WooCommerce, such as:

* uploading and serving media files from object storage systems, currently with Google Cloud Storage
* object-cache implementation on top of memcached
* offloading assets to a CDN
* unified handling of logs to stderr, by default
* handling of duplicate, incompatible dependencies through [Jetpack Autoloader](https://github.com/Automattic/jetpack-autoloader)
      
## Install

### Bedrock

When using bedrock, just run:

```console
$ composer require bitpoke/stack-mu-plugin
```

### WordPress plugin

To run as WordPress classic mu-plugin, download the plugin archive from
[https://github.com/bitpoke/stack-mu-plugin/releases](https://github.com/bitpoke/stack-mu-plugin/releases)
and extract it into your `wp-content/mu-plugins` folder.

Then you need to activate the mu-plugin, by copying `stack-mu-plugin.php` from
`wp-content/mu-plugins/stakc-mu-plugin` into your `wp-content/mu-plugins`
folder.

```console
$ cp wp-content/mu-plugins/stack-mu-plugin/stack-mu-plugin.php wp-content/mu-plugins/
```

### WordPress Object Cache

In order to use the custom object cache, you'll need to copy it into the root of
`WP_CONTENT_DIR` (usually `wp-content`).

```console
$ cp wp-content/mu-plugins/stack-mu-plugin/src/object-cache.php wp-content/
```

### Enable and use a CDN for static files

All that is needed is setting the `CDN_HOST` variable in wp-config.php and of course a CNAME record in your DNS manager pointing to your CDN provider.

For example, we might use in our config file:

```php
define('CDN_HOST', 'cdn.bitpoke.io');
```

## Development

Clone this repository, copy `.env.example` to `.env` and edit it accordingly.

To install dependencies just run
```console
$ make dependencies
```

### Development server

To start a local development server you need wp-cli installed. To start the
development server, just run

```console
$ wp server
```

### Testing

Tests need a MySQL database and a memcached server. Configure them with the
`DB_TEST_*` variables in `.env` and with `MEMCACHED_TEST_HOST`. The PHP
`memcache` extension must be installed.

Running integration tests:

```console
$ make test-runtime
```

To also run the Google Cloud Storage tests, sign in with
`gcloud auth application-default login` and set `STACK_TEST_GCS_BUCKET` to a
bucket you can write to:

```console
$ STACK_TEST_GCS_BUCKET=my-test-bucket make test-runtime
```

Running the WordPress core test suite with the plugin loaded:

```console
$ make test-wp
```

By default the tests run against the WordPress version installed by composer,
which is meant for development. To test any other released WordPress version,
set `WORDPRESS_VERSION`:

```console
$ make test WORDPRESS_VERSION=7.1.5
```

The tests download the WordPress release and the matching `wordpress-develop`
test suite into `.build/cache` and `wordpress-develop`.

### Continuous integration

GitHub Actions runs lint and tests on pull requests and on pushes to `main`.
Tests run against the latest WordPress release and the previous one, on PHP 8.4
and 8.5. Pushing a `v*` tag builds the bundle and publishes a GitHub release.

[Renovate](https://docs.renovatebot.com/) keeps dependencies up to date and
reports on them in the "Dependency Dashboard" issue. When a new WordPress minor
version is released, Renovate bumps the `current` version in
`.github/workflows/test.yml`. Move `previous` to the former `current` line in
the same pull request.
