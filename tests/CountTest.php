<?php

namespace Mohamadtsn\QueryCache\Test;

use Mohamadtsn\QueryCache\Test\Models\Post;
use PHPUnit\Framework\Attributes\DataProvider;

class CountTest extends TestCase
{
    #[DataProvider('strictModeContextProvider')]
    public function test_count(bool $strict)
    {
        $posts = factory(Post::class, 5)->create();
        $postsCount = Post::cacheFor(now()->addHours(1))->count();
        $cache = $this->getCountCache('count(*)');

        $this->assertNotNull($cache);

        $this->assertEquals(
            $cache->first()->aggregate,
            $postsCount
        );
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_count_with_columns(bool $strict)
    {
        $posts = factory(Post::class, 5)->create();
        $postsCount = Post::cacheFor(now()->addHours(1))->count('name');
        $cache = $this->getCountCache('count("name")');

        $this->assertNotNull($cache);

        $this->assertEquals(
            $cache->first()->aggregate,
            $postsCount
        );
    }
}
