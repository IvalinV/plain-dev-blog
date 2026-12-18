<?php

use App\Filament\Forms\Components\Actions\SponsoredLinkAction;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Author;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Filament\Forms\Components\RichEditor;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    actingAs(User::factory()->create());
});

it('loads the posts list page', function () {
    Post::factory()->count(3)->create();

    Livewire::test(ListPosts::class)->assertOk();
});

it('builds sponsored link attributes', function () {
    expect(SponsoredLinkAction::linkAttributes([
        'url' => 'https://laravel.com/cloud/cloud-writer-program',
        'rel' => 'sponsored',
        'shouldOpenInNewTab' => true,
    ]))->toBe([
        'href' => 'https://laravel.com/cloud/cloud-writer-program',
        'target' => '_blank',
        'rel' => 'sponsored',
    ]);
});

it('builds normal link attributes without a relationship', function () {
    expect(SponsoredLinkAction::linkAttributes([
        'url' => 'https://example.com',
        'rel' => null,
        'shouldOpenInNewTab' => false,
    ]))->toBe([
        'href' => 'https://example.com',
        'target' => null,
        'rel' => null,
    ]);
});

it('rejects unsafe URLs when building link attributes', function () {
    expect(fn () => SponsoredLinkAction::linkAttributes([
        'url' => 'javascript:alert(1)',
        'rel' => 'sponsored',
    ]))->toThrow(InvalidArgumentException::class);
});

it('rejects unsupported link protocols in the link dialog', function () {
    $post = Post::factory()->create();

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->callFormComponentAction(
            'body',
            'link',
            ['url' => 'javascript:alert(1)'],
            ['editorSelection' => ['head' => 1, 'anchor' => 1]],
        )
        ->assertHasFormErrors(['url']);
});

it('registers the custom link dialog on the post editor', function () {
    $post = Post::factory()->create();

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->assertFormComponentActionExists('body', 'link');
});

it('applies sponsored attributes through the link action', function () {
    $editor = Mockery::mock(RichEditor::class);
    $editor
        ->shouldReceive('runCommands')
        ->once()
        ->withArgs(function (array $commands, array $editorSelection): bool {
            return $editorSelection === ['head' => 2, 'anchor' => 1]
                && $commands[0]->toArray() === [
                    'name' => 'setLink',
                    'arguments' => [[
                        'href' => 'https://laravel.com/cloud/cloud-writer-program',
                        'target' => '_blank',
                        'rel' => 'sponsored',
                    ]],
                ];
        });

    SponsoredLinkAction::make()
        ->getActionFunction()(
            ['editorSelection' => ['head' => 2, 'anchor' => 1]],
            [
                'url' => 'https://laravel.com/cloud/cloud-writer-program',
                'rel' => 'sponsored',
                'shouldOpenInNewTab' => true,
            ],
            $editor,
        );
});

it('creates a post with an author and tags', function () {
    $author = Author::factory()->create();
    $tag = Tag::factory()->create();

    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => 'My First Post',
            'author_id' => $author->id,
            'body' => '<p>Hello.</p>',
            'tags' => [$tag->id],
            'published_at' => now(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(Post::class, [
        'title' => 'My First Post',
        'slug' => 'my-first-post',
        'author_id' => $author->id,
    ]);

    expect(Post::firstWhere('title', 'My First Post')->tags)->toHaveCount(1);
});

it('requires a title and a body', function () {
    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => null,
            'body' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['title', 'body']);
});

it('shows the read-only url on the edit page', function () {
    $post = Post::factory()->create(['slug' => 'my-post']);

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->assertFormFieldExists('url')
        ->assertFormSet(['url' => $post->url]);
});

it('copies the url to the clipboard from the edit page', function () {
    $post = Post::factory()->create(['slug' => 'my-post']);

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->callFormComponentAction('url', 'copyUrl')
        ->assertNotified('URL copied to clipboard');
});

it('loads the edit page and updates a post', function () {
    $post = Post::factory()->create();

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->assertOk()
        ->fillForm(['title' => 'Updated Title'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas(Post::class, [
        'id' => $post->id,
        'title' => 'Updated Title',
    ]);
});
