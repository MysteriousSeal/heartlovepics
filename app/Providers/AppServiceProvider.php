<?php

namespace App\Providers;

use App\Models\Tag;
use App\Services\CronLogService;
use App\Services\NotificationService;
use App\Support\PublicStorageLink;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\NativeTransportFactory;

class AppServiceProvider extends ServiceProvider
{
    private const FOOTER_POPULAR_TAGS_LIMIT = 12;

    private const FOOTER_POPULAR_TAGS_CACHE_TTL_SECONDS = 3600;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Singleton so scheduled-task listeners and commands share open-run state.
        $this->app->singleton(CronLogService::class);
        $this->app->bind(PublicStorageLink::class, fn () => PublicStorageLink::default());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        // PHP native mail transport (same stack as mail() / php.ini sendmail_path).
        Mail::extend('native', function (array $config = []) {
            return (new NativeTransportFactory)->create(
                new Dsn('native', 'default')
            );
        });

        // Cron log listeners (LogScheduledTask) are registered via Laravel event discovery.

        View::composer('partials.site-auth', function ($view) {
            $user = auth()->user();
            $unreadNotificationCount = $user
                ? app(NotificationService::class)->unreadCount($user)
                : 0;

            $view->with('unreadNotificationCount', $unreadNotificationCount);
        });

        View::composer('partials.site-footer', function ($view) {
            $footerPopularTags = Cache::remember(
                'footer.popular_tags.v2',
                self::FOOTER_POPULAR_TAGS_CACHE_TTL_SECONDS,
                function () {
                    return Tag::query()
                        ->withCount(['images' => fn ($query) => $query->publiclyVisible()])
                        ->whereHas('images', fn ($query) => $query->publiclyVisible())
                        ->orderByDesc('images_count')
                        ->orderBy('name')
                        ->limit(self::FOOTER_POPULAR_TAGS_LIMIT)
                        ->get(['id', 'name', 'slug'])
                        ->map(fn (Tag $tag) => [
                            'name' => $tag->name,
                            'slug' => $tag->slug,
                            'count' => (int) $tag->images_count,
                        ])
                        ->values()
                        ->all();
                }
            );

            $view->with('footerPopularTags', $footerPopularTags);
        });
    }

    /**
     * Abuse limits. Sign-in is keyed on username + IP so one attacker can't
     * lock a member out from elsewhere, and spraying many usernames from one
     * IP still hits the per-IP cap.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $username = Str::lower((string) $request->input('username'));

            return [
                Limit::perMinute(5)->by('login:'.$username.'|'.$request->ip()),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        // Comments, shouts and journal posts.
        RateLimiter::for('posting', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        // Uploads, post edits and profile saves. Admins aren't limited;
        // members get a burst allowance plus an hourly ceiling.
        RateLimiter::for('uploads', function (Request $request) {
            if ($request->user()?->is_admin) {
                return Limit::none();
            }

            $key = $request->user()?->id ?: $request->ip();

            return [
                Limit::perMinute(10)->by('uploads-min:'.$key),
                Limit::perHour(200)->by('uploads-hour:'.$key),
            ];
        });

        // Likes, bookmarks, follows, collections, preferences.
        RateLimiter::for('interactions', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // Admin API: a bad token costs an attacker; normal use stays well under.
        RateLimiter::for('admin-api', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }
}
