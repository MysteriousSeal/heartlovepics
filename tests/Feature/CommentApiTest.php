<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Comment;
use App\Models\Image;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommentApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-admin-token';

    private User $owner;

    private User $writer;

    private Image $image;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.admin_api.token' => self::TOKEN]);
        $this->owner = User::factory()->create(['username' => 'owner']);
        $this->writer = User::factory()->create(['username' => 'writer']);
        $this->image = $this->makeImage('First Post');
    }

    private function makeImage(string $title, array $attributes = []): Image
    {
        $image = new Image;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/'.Str::slug($title).'.webp',
            'is_published' => true,
            'user_id' => $this->owner->id,
            ...$attributes,
        ])->save();

        return $image;
    }

    private function comment(string $body, array $attributes = []): Comment
    {
        return Comment::create(['image_id' => $this->image->id, 'author_name' => 'Guest', 'body' => $body, ...$attributes]);
    }

    private function api(string $method, string $path, array $data = [])
    {
        return $this->withToken(self::TOKEN)->json($method, "/api/admin/{$path}", $data);
    }

    public function test_every_route_requires_the_token(): void
    {
        $comment = $this->comment('Hello');
        $routes = [
            ['GET', 'comments'],
            ['GET', "comments/{$comment->id}"],
            ['POST', 'images/first-post/comments'],
            ['PATCH', "comments/{$comment->id}"],
            ['DELETE', "comments/{$comment->id}"],
        ];

        foreach ($routes as [$method, $path]) {
            $data = ['username' => 'writer', 'body' => 'Changed'];
            $this->flushHeaders()->json($method, "/api/admin/{$path}", $data)->assertUnauthorized();
            $this->withToken('wrong')->json($method, "/api/admin/{$path}", $data)->assertUnauthorized();
        }

        $this->assertSame(['Hello'], Comment::pluck('body')->all());
    }

    public function test_lists_newest_first_and_filters(): void
    {
        $other = $this->makeImage('Second Post');
        $a = $this->comment('Lovely lines');
        $b = $this->comment('Thanks!', ['parent_id' => $a->id, 'user_id' => $this->writer->id, 'author_name' => 'writer']);
        $c = $this->comment('Great colours', ['image_id' => $other->id]);

        $this->api('GET', 'comments')->assertOk()
            ->assertJsonPath('data.*.id', [$c->id, $b->id, $a->id])
            ->assertJsonPath('data.2.replies_count', 1)
            ->assertJsonPath('data.1.username', 'writer')
            ->assertJsonPath('data.0.username', null)
            ->assertJsonPath('data.0.image.slug', 'second-post')
            ->assertJsonPath('meta.total', 3);

        $filters = [
            'search=lovely' => [$a->id],
            'image=first-post' => [$b->id, $a->id],
            "image={$other->id}" => [$c->id],
            'username=writer' => [$b->id],
            'type=top' => [$c->id, $a->id],
            'type=replies&image=first-post' => [$b->id],
        ];
        foreach ($filters as $query => $ids) {
            $this->api('GET', "comments?{$query}")->assertOk()->assertJsonPath('data.*.id', $ids);
        }

        $this->api('GET', 'comments?type=nope')->assertUnprocessable();
        $this->api('GET', 'comments?username=nobody')->assertUnprocessable();
        $this->api('GET', 'comments?image=missing')->assertNotFound();
    }

    public function test_shows_a_comment_with_its_replies(): void
    {
        $parent = $this->comment('Parent');
        $reply = $this->comment('Reply', ['parent_id' => $parent->id]);

        $this->api('GET', "comments/{$parent->id}")->assertOk()
            ->assertJsonPath('body', 'Parent')
            ->assertJsonPath('url', route('images.show', 'first-post')."#comment-{$parent->id}")
            ->assertJsonPath('replies.*.id', [$reply->id]);

        $this->api('GET', 'comments/999')->assertNotFound();
    }

    public function test_comments_on_a_trashed_post_can_still_be_read_and_deleted(): void
    {
        $comment = $this->comment('Left behind');
        $this->image->delete();

        $this->api('GET', "comments/{$comment->id}")->assertOk()->assertJsonPath('image', null)->assertJsonPath('url', null);
        $this->api('DELETE', "comments/{$comment->id}")->assertOk();
    }

    public function test_posts_a_comment_and_a_reply_with_notifications_and_log(): void
    {
        $id = $this->api('POST', 'images/first-post/comments', ['username' => 'writer', 'body' => 'Nice work'])
            ->assertCreated()
            ->assertJson(['username' => 'writer', 'author_name' => 'writer', 'body' => 'Nice work', 'parent_id' => null])
            ->json('id');

        $this->assertSame(1, UserNotification::where('user_id', $this->owner->id)->where('type', UserNotification::TYPE_IMAGE_COMMENT)->count());

        $this->api('POST', "images/{$this->image->id}/comments", ['username' => 'owner', 'body' => 'Thank you', 'parent_id' => $id])
            ->assertCreated()->assertJsonPath('parent_id', $id);

        $this->assertSame(1, UserNotification::where('user_id', $this->writer->id)->where('type', UserNotification::TYPE_COMMENT_REPLY)->count());
        $this->assertSame(2, AdminActivityLog::where('action', AdminActivityLog::ACTION_COMMENT_CREATED)->count());
        $this->get('/images/first-post')->assertSee('Nice work')->assertSee('Thank you');
    }

    public function test_rejects_invalid_comments(): void
    {
        User::factory()->create(['username' => 'banned'])->forceFill(['is_banned' => true])->save();
        $this->makeImage('Secret', ['is_private' => true]);
        $elsewhere = $this->comment('Elsewhere', ['image_id' => $this->makeImage('Second Post')->id]);
        $deepest = $this->comment('Level 0');
        foreach (range(1, Comment::MAX_REPLY_DEPTH) as $level) {
            $deepest = $this->comment("Level {$level}", ['parent_id' => $deepest->id]);
        }
        $before = Comment::count();

        $cases = [
            ['first-post', ['body' => 'Hi'], 'username'],
            ['first-post', ['username' => 'nobody', 'body' => 'Hi'], 'username'],
            ['first-post', ['username' => 'banned', 'body' => 'Hi'], 'username'],
            ['secret', ['username' => 'writer', 'body' => 'Hi'], 'username'],
            ['first-post', ['username' => 'writer', 'body' => '   '], 'body'],
            ['first-post', ['username' => 'writer', 'body' => str_repeat('a', 1001)], 'body'],
            ['first-post', ['username' => 'writer', 'body' => 'Hi', 'parent_id' => $elsewhere->id], 'parent_id'],
            ['first-post', ['username' => 'writer', 'body' => 'Hi', 'parent_id' => $deepest->id], 'body'],
        ];
        foreach ($cases as [$slug, $data, $field]) {
            $this->api('POST', "images/{$slug}/comments", $data)->assertUnprocessable()->assertJsonValidationErrors($field);
        }

        $this->api('POST', 'images/missing/comments', ['username' => 'writer', 'body' => 'Hi'])->assertNotFound();
        $this->assertSame($before, Comment::count());
    }

    public function test_edits_only_the_text(): void
    {
        $comment = $this->comment('Tpyo');

        $this->api('PATCH', "comments/{$comment->id}", ['body' => 'Typo', 'author_name' => 'Someone else'])
            ->assertOk()->assertJson(['body' => 'Typo', 'author_name' => 'Guest']);
        $this->api('PATCH', "comments/{$comment->id}", ['body' => 'Typo'])->assertOk();
        $this->assertSame(1, AdminActivityLog::where('action', AdminActivityLog::ACTION_COMMENT_UPDATED)->count());

        $this->api('PATCH', "comments/{$comment->id}", [])->assertUnprocessable();
        $this->api('PATCH', "comments/{$comment->id}", ['body' => str_repeat('a', 1001)])->assertUnprocessable();
        $this->api('PATCH', 'comments/999', ['body' => 'Hi'])->assertNotFound();
    }

    public function test_deletes_a_comment_with_all_its_replies(): void
    {
        $parent = $this->comment('Parent');
        $reply = $this->comment('Reply', ['parent_id' => $parent->id]);
        $this->comment('Reply to reply', ['parent_id' => $reply->id]);
        $kept = $this->comment('Unrelated');

        $this->api('DELETE', "comments/{$parent->id}")->assertOk()
            ->assertExactJson(['deleted' => $parent->id, 'deleted_replies' => 2]);

        $this->assertSame([$kept->id], Comment::pluck('id')->all());
        $this->api('DELETE', "comments/{$parent->id}")->assertNotFound();

        $admin = User::factory()->create(['username' => 'boss']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin/activity')->assertOk()
            ->assertSee('Admin API')->assertSee('Comment deleted')->assertDontSee('Deleted admin');
    }

    public function test_the_public_form_still_posts_replies(): void
    {
        $parent = $this->comment('Parent', ['user_id' => $this->owner->id, 'author_name' => 'owner']);

        $this->actingAs($this->writer)->post('/images/first-post/comments', ['body' => 'From the form', 'parent_id' => $parent->id])
            ->assertRedirect(route('images.show', 'first-post')."#comment-{$parent->id}");

        $this->assertDatabaseHas('comments', ['body' => 'From the form', 'parent_id' => $parent->id, 'user_id' => $this->writer->id]);
        $this->assertSame(1, UserNotification::where('user_id', $this->owner->id)->count());
    }
}
