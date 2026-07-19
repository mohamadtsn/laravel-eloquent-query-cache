<?php

namespace Mohamadtsn\QueryCache\Test;

use Illuminate\Support\Facades\Cache;
use Mohamadtsn\QueryCache\Test\Models\Post;
use PHPUnit\Framework\Attributes\DataProvider;

class SimplePaginateTest extends TestCase
{
    #[DataProvider('strictModeContextProvider')]
    public function test_simple_paginate(bool $strict)
    {
        $posts = factory(Post::class, 30)->create();
        $storedPosts = Post::cacheFor(now()->addHours(1))->simplePaginate(15);
        $cache = Cache::get('leqc:sqlitegetselect * from "posts" limit 16 offset 0a:0:{}');

        $this->assertNotNull($cache);

        $this->assertEquals(
            $cache->first()->id,
            $storedPosts->first()->id
        );

        $this->assertEquals(
            $cache->first()->id,
            $posts->first()->id
        );
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_simple_paginate_with_columns(bool $strict)
    {
        $posts = factory(Post::class, 30)->create();
        $storedPosts = Post::cacheFor(now()->addHours(1))->simplePaginate(15, ['name']);
        $cache = Cache::get('leqc:sqlitegetselect "name" from "posts" limit 16 offset 0a:0:{}');

        $this->assertNotNull($cache);

        $this->assertEquals(
            $cache->first()->name,
            $storedPosts->first()->name
        );

        $this->assertEquals(
            $cache->first()->name,
            $posts->first()->name
        );
    }
}
