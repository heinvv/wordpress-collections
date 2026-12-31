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

### Coverage

```sh
composer test:coverage    # PHP: unit and integration tests together, in the Docker site
npm run test:coverage     # the app: unit tests and stories together
```

Both fail below a minimum: `bin/php-coverage-minimum.txt` for PHP (line coverage), `thresholds` in `vitest.config.ts` for the app. CI runs both. Raise the minimum when coverage goes up; don't lower it to make a pull request pass, add tests instead. Rank Math, AIOSEO, Meta Box and Pods count as uncovered here, because their tests need their own plugin (see below and `docker/checks`).

### Architecture tests

`tests/Unit/ArchitectureTest.php` and `src/architecture.test.ts` check the layers of [docs/ARCHITECTURE.md](../docs/ARCHITECTURE.md): which classes and folders may use which, that only `StagedChanges` knows where waiting changes are stored, that services are created in `Plugin::start()`, that classes are final unless made to be extended, and that every route class is registered. A known exception is listed by name in the test, and the test fails once it is gone, so the list only gets shorter.

### SEO plugins

Yoast SEO, Rank Math and All in One SEO are optional: `npm run env:start` installs them without turning them on, and the tests load them themselves. A run loads the ones named in `WPC_SEO_PLUGINS`, Yoast SEO by default, and the tests of the others are skipped. With `all`, every SEO plugin fills the tab together, each in its own sections, and `SeoPluginsTest` checks that. Run each once when changing the SEO tab:

```sh
composer test:integration                              # Yoast SEO
WPC_SEO_PLUGINS=rankmath composer test:integration     # Rank Math
WPC_SEO_PLUGINS=aioseo composer test:integration       # All in One SEO
WPC_SEO_PLUGINS=all composer test:integration          # all three, side by side on the tab
```

The integration tests install WordPress into their own database, `wordpress_test` (created by `composer test:integration`), and empty it on every run. The site at localhost:8891 is not touched. Settings are in `tests/Integration/wp-tests-config.php`.

## Writing tests

- Name the test after the behaviour, in plain words: `test_saving_does_not_change_the_website`.
- **Unit:** extend `Tests\Unit\TestCase`. Mock a WordPress function with `Functions\when( 'get_option' )->justReturn( … )`, or `Functions\expect( … )->once()` when the call itself is the point. Use `#[DataProvider]` for many cases of one rule.
- **Integration:** extend `Tests\Integration\RestTestCase`. Make people and posts with `self::factory()`, act as someone with `$this->person( 'data_manager' )`, and call routes with `$this->call( 'PUT', '/items/entry/5', [ … ] )`. Each test runs in a database transaction that is rolled back.
- The older `docker/checks/*.php` scripts check the ACF field types end to end; they can move into the integration suite over time.

PHPUnit 12 needs PHP 8.3, so the tests run on 8.3 (the Docker site's version); the plugin itself still supports PHP 8.0.
