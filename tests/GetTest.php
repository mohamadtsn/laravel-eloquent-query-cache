<?php

namespace Mohamadtsn\QueryCache\Test;

use Illuminate\Support\Facades\Cache;
use Mohamadtsn\QueryCache\Test\Models\Post;
use PHPUnit\Framework\Attributes\DataProvider;

class GetTest extends TestCase
{
    #[DataProvider('strictModeContextProvider')]
    public function test_get(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPosts = Post::cacheFor(now()->addHours(1))->get();
        $cache = Cache::get('leqc:sqlitegetselect * from "posts"a:0:{}');

        $this->assertNotNull($cache);

        $this->assertEquals(
            $cache->first()->id,
            $storedPosts->first()->id
        );

        $this->assertEquals(
            $cache->first()->id,
            $post->id
        );
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_get_with_columns(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPosts = Post::cacheFor(now()->addHours(1))->get(['name']);
        $cache = Cache::get('leqc:sqlitegetselect "name" from "posts"a:0:{}');

        $this->assertNotNull($cache);

        $this->assertEquals(
            $cache->first()->name,
            $storedPosts->first()->name
        );

        $this->assertEquals(
            $cache->first()->name,
            $post->name
        );
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_get_with_string_columns(bool $strict)
    {
        $post = factory(Post::class)->create();
        $storedPosts = Post::cacheFor(now()->addHours(1))->get('name');
        $cache = Cache::get('leqc:sqlitegetselect "name" from "posts"a:0:{}');

        $this->assertNotNull($cache);

        $this->assertEquals(
            $cache->first()->name,
            $storedPosts->first()->name
        );

        $this->assertEquals(
            $cache->first()->name,
            $post->name
        );
    }
}
