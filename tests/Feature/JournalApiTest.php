<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-admin-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.admin_api.token' => self::TOKEN]);
        User::factory()->create(['username' => 'writer']);
    }

    public function test_creates_a_journal_entry_for_the_named_member(): void
    {
        $response = $this->withToken(self::TOKEN)->postJson('/api/admin/journals', [
            'username' => 'writer',
            'title' => 'Posting schedule',
            'body' => '<h2>Making it official</h2><p>Mondays: <strong>stories</strong>.</p><script>alert(1)</script>',
        ]);

        $journal = Journal::firstOrFail();

        $response->assertCreated()
            ->assertJson([
                'id' => $journal->id,
                'title' => 'Posting schedule',
                'username' => 'writer',
                'url' => route('journals.show', $journal),
            ]);

        $this->assertSame('writer', $journal->user->username);
        $this->assertStringContainsString('<strong>stories</strong>', $journal->body);
        $this->assertStringNotContainsString('<script', $journal->body);

        $this->get('/users/writer/journal')->assertSee('Posting schedule');
    }

    public function test_requires_the_admin_api_token(): void
    {
        $payload = ['username' => 'writer', 'title' => 'Hi', 'body' => '<p>Hello</p>'];

        $this->postJson('/api/admin/journals', $payload)->assertUnauthorized();
        $this->withToken('wrong')->postJson('/api/admin/journals', $payload)->assertUnauthorized();
        $this->assertSame(0, Journal::count());
    }

    public function test_rejects_unknown_banned_or_empty_input(): void
    {
        User::factory()->create(['username' => 'banned'])->forceFill(['is_banned' => true])->save();

        $this->withToken(self::TOKEN)->postJson('/api/admin/journals', ['username' => 'nobody', 'title' => 'Hi', 'body' => '<p>Hello</p>'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');

        $this->withToken(self::TOKEN)->postJson('/api/admin/journals', ['username' => 'banned', 'title' => 'Hi', 'body' => '<p>Hello</p>'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');

        $this->withToken(self::TOKEN)->postJson('/api/admin/journals', ['username' => 'writer', 'title' => '', 'body' => '<p>Hello</p>'])
            ->assertUnprocessable()->assertJsonValidationErrors('title');

        // Nothing left once unsafe HTML is stripped.
        $this->withToken(self::TOKEN)->postJson('/api/admin/journals', ['username' => 'writer', 'title' => 'Hi', 'body' => '<script>x</script>'])
            ->assertUnprocessable()->assertJsonValidationErrors('body');

        $this->withToken(self::TOKEN)->postJson('/api/admin/journals', ['username' => 'writer', 'title' => str_repeat('a', Journal::TITLE_MAX_LENGTH + 1), 'body' => '<p>Hello</p>'])
            ->assertUnprocessable()->assertJsonValidationErrors('title');

        $this->assertSame(0, Journal::count());
    }

    private function makeJournal(): Journal
    {
        return Journal::create([
            'user_id' => User::where('username', 'writer')->value('id'),
            'title' => 'Original title',
            'body' => '<p>Original body</p>',
        ]);
    }

    public function test_patch_updates_only_the_fields_sent(): void
    {
        $journal = $this->makeJournal();

        $this->withToken(self::TOKEN)->patchJson("/api/admin/journals/{$journal->id}", ['title' => 'New title'])
            ->assertOk()
            ->assertJson(['id' => $journal->id, 'title' => 'New title', 'body' => '<p>Original body</p>', 'username' => 'writer']);

        $this->withToken(self::TOKEN)->patchJson("/api/admin/journals/{$journal->id}", [
            'body' => '<p>New <em>body</em></p><script>alert(1)</script>',
        ])->assertOk()->assertJson(['title' => 'New title']);

        $journal->refresh();
        $this->assertSame('New title', $journal->title);
        $this->assertStringContainsString('<em>body</em>', $journal->body);
        $this->assertStringNotContainsString('<script', $journal->body);
    }

    public function test_patch_requires_the_token_and_an_existing_entry(): void
    {
        $journal = $this->makeJournal();

        $this->patchJson("/api/admin/journals/{$journal->id}", ['title' => 'Hacked'])->assertUnauthorized();
        $this->withToken(self::TOKEN)->patchJson('/api/admin/journals/999999', ['title' => 'Nope'])->assertNotFound();

        $this->assertSame('Original title', $journal->refresh()->title);
    }

    public function test_patch_rejects_empty_or_invalid_input(): void
    {
        $journal = $this->makeJournal();

        $this->withToken(self::TOKEN)->patchJson("/api/admin/journals/{$journal->id}", [])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->withToken(self::TOKEN)->patchJson("/api/admin/journals/{$journal->id}", ['title' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->withToken(self::TOKEN)->patchJson("/api/admin/journals/{$journal->id}", ['title' => str_repeat('a', Journal::TITLE_MAX_LENGTH + 1)])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->withToken(self::TOKEN)->patchJson("/api/admin/journals/{$journal->id}", ['body' => '<script>x</script>'])
            ->assertUnprocessable()->assertJsonValidationErrors('body');

        $journal->refresh();
        $this->assertSame('Original title', $journal->title);
        $this->assertSame('<p>Original body</p>', $journal->body);
    }
}
