<?php

namespace Mohamadtsn\QueryCache\Test;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * testbench 9.0.x assigns `static::$latestResponse` in setUp() without
     * declaring it, throwing "Access to undeclared static property" on the
     * prefer-lowest Laravel 11 legs. Declaring it here satisfies that write;
     * newer testbench never touches it, so this is a harmless no-op there.
     *
     * @var \Illuminate\Testing\TestResponse|null
     */
    public static $latestResponse = null;

    /**
     * {@inheritdoc}
     */
    public function setUp(): void
    {
        parent::setUp();

        // PHPUnit 12 replaced getProvidedData() with providedData().
        $providedData = method_exists($this, 'providedData')
            ? $this->providedData()
            : $this->getProvidedData();

        if ($providedData && method_exists(Model::class, 'preventAccessingMissingAttributes')) {
            [$strict] = $providedData;
            Model::preventAccessingMissingAttributes($strict);
        }

        $this->resetDatabase();
        $this->clearCache();

        $this->loadLaravelMigrations(['--database' => 'sqlite']);
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->withFactories(__DIR__.'/database/factories');

        $this->artisan('migrate', ['--database' => 'sqlite']);
    }

    /**
     * {@inheritdoc}
     */
    protected function getPackageProviders($app)
    {
        return [
            \Livewire\LivewireServiceProvider::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => __DIR__.'/database/database.sqlite',
            'prefix' => '',
        ]);

        $cacheDriver = getenv('CACHE_DRIVER') ?: env('CACHE_DRIVER', 'array');

        // `cache.default` is the store Laravel actually resolves; `cache.driver`
        // is a legacy key still read by this suite's driverSupportsTags().
        $app['config']->set('cache.default', $cacheDriver);
        $app['config']->set('cache.driver', $cacheDriver);

        // Redis is exercised through Predis (pure PHP, no phpredis extension).
        $app['config']->set('database.redis.client', 'predis');
        $app['config']->set('database.redis.default', [
            'host' => getenv('REDIS_HOST') ?: env('REDIS_HOST', '127.0.0.1'),
            'port' => getenv('REDIS_PORT') ?: env('REDIS_PORT', 6379),
            'database' => 0,
        ]);
        $app['config']->set('cache.stores.redis', [
            'driver' => 'redis',
            'connection' => 'default',
        ]);

        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('auth.providers.posts.model', Post::class);
        $app['config']->set('auth.providers.kids.model', Kid::class);
        $app['config']->set('auth.providers.books.model', Book::class);
        $app['config']->set('auth.providers.pages.model', Page::class);
        $app['config']->set('app.key', 'wslxrEFGWY6GfGhvN9L3wH3KSRJQQpBD');

        $app['config']->set('view.paths', [
            __DIR__.'/views',
        ]);

        $app['config']->set('livewire.view_path', __DIR__.'/views/livewire');
    }

    /**
     * Reset the database.
     *
     * @return void
     */
    protected function resetDatabase()
    {
        file_put_contents(__DIR__.'/database/database.sqlite', null);
    }

    /**
     * Clear the cache.
     *
     * @return void
     */
    protected function clearCache()
    {
        $this->artisan('cache:clear');
    }

    /**
     * Get the cached aggregate result for a count query.
     *
     * Laravel 13 quotes the aggregate alias ("aggregate") while earlier
     * versions leave it unquoted, which changes the generated SQL and thus
     * the cache key. Try both forms so tests pass across all versions.
     *
     * @param  string  $countExpr
     * @param  string  $table
     * @return mixed
     */
    protected function getCountCache(string $countExpr = 'count(*)', string $table = 'posts')
    {
        foreach (['aggregate', '"aggregate"'] as $alias) {
            $cache = Cache::get("leqc:sqlitegetselect {$countExpr} as {$alias} from \"{$table}\"a:0:{}");

            if (! is_null($cache)) {
                return $cache;
            }
        }

        return null;
    }

    /**
     * Get the cache with tags, if the driver supports it.
     *
     * @param  string  $key
     * @param  array|null  $tags
     * @return mixed
     */
    protected function getCacheWithTags(string $key, $tags = null)
    {
        return $this->driverSupportsTags()
            ? Cache::tags($tags)->get($key)
            : Cache::get($key);
    }

    public static function strictModeContextProvider(): iterable
    {
        yield [true];
        yield [false];
    }

    /**
     * Check if the current driver supports tags.
     *
     * @return bool
     */
    protected function driverSupportsTags(): bool
    {
        return ! in_array(config('cache.driver'), ['file', 'database']);
    }
}
