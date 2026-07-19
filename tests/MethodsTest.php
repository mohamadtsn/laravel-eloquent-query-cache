<?php

namespace Mohamadtsn\QueryCache\Test;

use Illuminate\Support\Facades\Cache;
use Mohamadtsn\QueryCache\Test\Models\Book;
use Mohamadtsn\QueryCache\Test\Models\Kid;
use Mohamadtsn\QueryCache\Test\Models\Post;
use Mohamadtsn\QueryCache\Test\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

class MethodsTest extends TestCase
{
    #[DataProvider('strictModeContextProvider')]
    public function test_do_not_cache(bool $strict)
    {
        $post = factory(Post::class)->create();

        $storedPost = Post::cacheFor(now()->addHours(1))->doNotCache()->first();
        $cache = Cache::get('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');
        $this->assertNull($cache);

        $storedPost = Post::cacheFor(now()->addHours(1))->dontCache()->first();
        $cache = Cache::get('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');
        $this->assertNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_prefix(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPost = Post::cacheFor(now()->addHours(1))->cachePrefix('test')->first();
        $cache = Cache::get('test:sqlitegetselect * from "posts" limit 1a:0:{}');

        $this->assertNotNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_tags(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPost = Post::cacheFor(now()->addHours(1))->cacheTags(['test'])->first();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');

        // The caches that do not support tagging should
        // cache the query either way.
        $this->driverSupportsTags()
            ? $this->assertNull($cache)
            : $this->assertNotNull($cache);

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);
        $this->assertNotNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_flush_with_the_right_tag(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPost = Post::cacheFor(now()->addHours(1))->cacheTags(['test'])->first();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);
        $this->assertNotNull($cache);

        Post::flushQueryCache(['test']);

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);
        $this->assertNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_flush_without_the_right_tag(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPost = Post::cacheFor(now()->addHours(1))->cacheTags(['test'])->first();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);
        $this->assertNotNull($cache);

        Post::flushQueryCache(['test2']);
        Post::flushQueryCacheWithTag('test2');

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);

        // The caches that do not support tagging should
        // flush the cache either way since tags are not supported.
        $this->driverSupportsTags()
            ? $this->assertNotNull($cache)
            : $this->assertNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_flush_with_more_tags(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPost = Post::cacheFor(now()->addHours(1))->cacheTags(['test'])->first();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);
        $this->assertNotNull($cache);

        Post::flushQueryCache([
            'test',
            'test2',
            'test3',
        ]);

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);
        $this->assertNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_flush_with_default_tags_attached(bool $strict)
    {
        $book = factory(Book::class)->create();
        $storedBook = Book::cacheFor(now()->addHours(1))->cacheTags(['test'])->first();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "books" limit 1a:0:{}', ['test', Book::getCacheBaseTags()[0]]);
        $this->assertNotNull($cache);

        Book::flushQueryCache();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "books" limit 1a:0:{}', ['test', Book::getCacheBaseTags()[0]]);

        $this->assertNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_hashed_key(bool $strict)
    {
        $kid = factory(Kid::class)->create();
        $storedKid = Kid::cacheFor(now()->addHours(1))->withPlainKey(false)->first();
        $cache = Cache::get('leqc:156667fa9bcb7fb8abb01018568648406f251ef65736e89e6fd27d08bc48b5bb');

        $this->assertNotNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_append_cache_tags(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPost = Post::cacheFor(now()->addHours(1))->appendCacheTags(['test'])->first();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');

        // The caches that do not support tagging should
        // cache the query either way.
        $this->driverSupportsTags()
            ? $this->assertNull($cache)
            : $this->assertNotNull($cache);

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['test']);
        $this->assertNotNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_multiple_append_cache_tags(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPostQuery = Post::cacheFor(now()->addHours(1))->appendCacheTags(['test'])->appendCacheTags(['test2']);

        $this->assertEquals($storedPostQuery->getQuery()->getCacheTags(), ['test', 'test2']);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_append_cache_tags_with_sub_query(bool $strict)
    {
        $user = factory(User::class)->create();

        factory(Post::class)->createMany([
            ['user_id' => $user->id, 'name' => 'Post 1 on topic 1'],
            ['user_id' => $user->id, 'name' => 'Post 2 on topic 1'],
            ['user_id' => $user->id, 'name' => 'Post 3 on topic 2'],
        ]);

        $userAndPosts = User::cacheFor(now()->addHours(1))
            ->withCount([
                'posts' => function ($query) {
                    $query->appendCacheTags(['posts'])
                        ->where('name', 'like', '%topic 1%');
                },
            ])
            ->appendCacheTags(['user']);

        $this->assertEquals($userAndPosts->getQuery()->getCacheTags(), ['posts', 'user']);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_forever(bool $strict)
    {
        $post = factory(Post::class)->create();

        $query = Post::cacheForever();

        $this->assertEquals(-1, $query->getQuery()->getCacheFor());

        $query->first();
        $cache = Cache::get('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');

        $this->assertNotNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_model_property_enables_caching_by_default(bool $strict)
    {
        // Post defines cacheForValue() = 3600, so queries cache without
        // an explicit cacheFor() on the chain.
        $post = factory(Post::class)->create();

        Post::first();
        $cache = Cache::get('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');

        $this->assertNotNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_for_null_disables_caching(bool $strict)
    {
        $post = factory(Post::class)->create();

        Post::cacheFor(null)->first();
        $cache = Cache::get('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');

        $this->assertNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_use_write_pdo_avoids_cache(bool $strict)
    {
        $post = factory(Post::class)->create();

        Post::cacheFor(now()->addHours(1))->useWritePdo()->first();
        $cache = Cache::get('leqc:sqlitegetselect * from "posts" limit 1a:0:{}');

        $this->assertNull($cache);
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_cache_base_tags(bool $strict)
    {
        $post = factory(Post::class)->create();

        Post::cacheFor(now()->addHours(1))->cacheBaseTags(['base'])->first();

        $cache = $this->getCacheWithTags('leqc:sqlitegetselect * from "posts" limit 1a:0:{}', ['base']);
        $this->assertNotNull($cache);
    }
}
