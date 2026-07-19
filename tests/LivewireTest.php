<?php

namespace Mohamadtsn\QueryCache\Test;

use Illuminate\Support\Facades\Cache;
use Livewire\Component;
use Livewire\Livewire;
use Mohamadtsn\QueryCache\Test\Models\Post;
use PHPUnit\Framework\Attributes\DataProvider;

class LivewireTest extends TestCase
{
    #[DataProvider('strictModeContextProvider')]
    public function test_livewire_component_poll_doesnt_break_when_callback_is_already_set(bool $strict)
    {
        // See: https://github.com/renoki-co/laravel-eloquent-query-cache/issues/163
        Livewire::component('post', PostComponent::class);

        $posts = factory(Post::class, 30)->create();

        Livewire::test(PostComponent::class, ['post' => $posts->first()])
            ->assertOk()
            ->assertSee($posts[0]->name)
            ->call('$refresh');
    }

    #[DataProvider('strictModeContextProvider')]
    public function test_livewire_component_caches_query_run_during_render(bool $strict)
    {
        Livewire::component('post-list', PostListComponent::class);

        $posts = factory(Post::class, 3)->create();

        Livewire::test(PostListComponent::class)
            ->assertOk()
            ->assertSee($posts[0]->name)
            ->assertSee($posts[2]->name);

        // The cacheFor() query executed inside render() must be cached.
        $cache = Cache::get('leqc:sqlitegetselect * from "posts"a:0:{}');
        $this->assertNotNull($cache);
    }
}

class PostListComponent extends Component
{
    public function render()
    {
        return view('livewire.post-list', [
            'posts' => Post::cacheFor(now()->addHours(1))->get(),
        ]);
    }
}

class PostComponent extends Component
{
    public Post $post;

    public function getName()
    {
        return 'post';
    }
}
