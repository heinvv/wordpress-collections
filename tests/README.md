# PHP tests

Two suites, the common setup for WordPress plugins (as in the [plugin handbook](https://make.wordpress.org/cli/handbook/misc/plugin-unit-tests/) and plugins such as Yoast SEO and WooCommerce):

| Suite | Where | Runs with | For |
| --- | --- | --- | --- |
| Unit, `tests/Unit` | on your machine | PHPUnit 12 and [Brain Monkey](https://giuseppe-mazzapica.gitbook.io/brain-monkey) to mock WordPress functions | Logic in one class: conditions, settings, the role. No database, under a second. |
| Integration, `tests/Integration` | in the Docker site | PHPUnit 12, the WordPress test library ([wp-phpunit](https://github.com/wp-phpunit/wp-phpunit)) and the Yoast polyfills, with ACF loaded | Behaviour through WordPress: REST routes, roles, saving and publishing. |

```sh
composer install                # once
composer test:unit              # unit tests
composer test:integration       # integration tests; the Docker site must be running (npm run env:start)
composer test                   # both
```

The integration tests install WordPress into their own database, `wordpress_test` (created by `composer test:integration`), and empty it on every run. The site at localhost:8891 is not touched. Settings are in `tests/Integration/wp-tests-config.php`.

## Writing tests

- Name the test after the behaviour, in plain words: `test_saving_does_not_change_the_website`.
- **Unit:** extend `Tests\Unit\TestCase`. Mock a WordPress function with `Functions\when( 'get_option' )->justReturn( … )`, or `Functions\expect( … )->once()` when the call itself is the point. Use `#[DataProvider]` for many cases of one rule.
- **Integration:** extend `Tests\Integration\RestTestCase`. Make people and posts with `self::factory()`, act as someone with `$this->person( 'data_manager' )`, and call routes with `$this->call( 'PUT', '/items/entry/5', [ … ] )`. Each test runs in a database transaction that is rolled back.
- The older `docker/checks/*.php` scripts check the ACF field types end to end; they can move into the integration suite over time.

PHPUnit 12 needs PHP 8.3, so the tests run on 8.3 (the Docker site's version); the plugin itself still supports PHP 8.0.
