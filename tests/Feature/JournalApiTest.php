<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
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

    public function test_lists_entries_newest_first_with_filters(): void
    {
        $writer = User::where('username', 'writer')->value('id');
        $other = User::factory()->create(['username' => 'other']);
        $old = Journal::create(['user_id' => $writer, 'title' => 'Old news', 'body' => '<p>a</p>']);
        $old->forceFill(['created_at' => '2026-08-02 21:12:39'])->save();
        Journal::create(['user_id' => $writer, 'title' => 'Fresh news', 'body' => '<p>b</p>']);
        Journal::create(['user_id' => $other->id, 'title' => 'Someone else', 'body' => '<p>c</p>']);
        $this->withToken(self::TOKEN);

        $this->getJson('/api/admin/journals')->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.2.title', 'Old news');
        $this->getJson('/api/admin/journals?date=2026-08-02')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $old->id)
            ->assertJsonPath('data.0.username', 'writer');
        $this->getJson('/api/admin/journals?username=other')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/journals?search=news')->assertJsonPath('meta.total', 2);
        $this->getJson("/api/admin/journals/{$old->id}")->assertOk()->assertJsonPath('title', 'Old news');

        $this->getJson('/api/admin/journals?date=2026-8-2')->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson('/api/admin/journals?username=nobody')->assertUnprocessable();
        $this->getJson('/api/admin/journals/999999')->assertNotFound();
    }

    public function test_deletes_an_entry_and_logs_it(): void
    {
        $journal = $this->makeJournal();
        $keep = $this->makeJournal();

        $this->flushHeaders()->deleteJson("/api/admin/journals/{$journal->id}")->assertUnauthorized();
        $this->assertSame(2, Journal::count());

        $this->withToken(self::TOKEN)->deleteJson("/api/admin/journals/{$journal->id}")
            ->assertOk()->assertExactJson(['deleted' => $journal->id]);
        $this->withToken(self::TOKEN)->deleteJson("/api/admin/journals/{$journal->id}")->assertNotFound();

        $this->assertSame([$keep->id], Journal::pluck('id')->all());
        $this->get(route('journals.show', $journal->id))->assertNotFound();
        $log = AdminActivityLog::sole();
        $this->assertSame('journal.deleted', $log->action);
        $this->assertSame('Deleted journal entry "Original title" by writer (via the API)', $log->description);
    }

    public function test_an_entry_can_be_backdated(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        User::where('username', 'writer')->update(['created_at' => '2026-07-01 00:00:00']);
        $this->withToken(self::TOKEN);
        $entry = ['username' => 'writer', 'title' => 'Back then', 'body' => '<p>Hello</p>'];

        $this->postJson('/api/admin/journals', [...$entry, 'created_at' => '2026-08-14T19:30:00+02:00'])->assertCreated()
            ->assertJsonPath('created_at', '2026-08-14T17:30:00+00:00')
            ->assertJsonPath('updated_at', '2026-08-14T17:30:00+00:00');
        $this->postJson('/api/admin/journals', $entry)->assertCreated()->assertJsonPath('created_at', '2026-12-22T10:00:00+00:00');

        foreach (['2026-12-23', '2026-06-30', 'last summer'] as $bad) {
            $this->postJson('/api/admin/journals', [...$entry, 'created_at' => $bad])
                ->assertUnprocessable()->assertJsonValidationErrors('created_at');
        }

        $this->assertSame(2, Journal::count());
        // The journal lists it by the date it was written.
        $this->getJson('/api/admin/journals?date=2026-08-14')->assertJsonPath('meta.total', 1);
    }
}
