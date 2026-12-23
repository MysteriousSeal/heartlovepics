@extends('layouts.app')

@section('title', 'Stats — ' . $user->username . ' — HeartLovePics')
@section('meta_description', 'Creator stats for ' . $user->username . ' on HeartLovePics.')
@section('canonical', route('users.stats', $user))

@php
    $labels = $trend['labels'];
    $monthly = $range === 'year';
    $hourly = $range === 'today';
    $unit = $hourly ? 'hour' : ($monthly ? 'month' : 'day');
    $period = $hourly ? 'today' : ($monthly ? 'last 12 months' : "last {$range} days");
    $inPeriod = $hourly ? 'today' : "in the {$period}";
    $ranges = ['today' => 'Today', '7' => '7 days', '30' => '30 days', '90' => '90 days', 'year' => 'Year'];
    $steps = count($labels);
    $last = $steps - 1;
    // The hours after this one haven't happened yet.
    $current = $hourly ? now()->hour : $last;
    // Columns between dates under the chart, counted back from the last one (hours: from midnight).
    $dateEvery = ['today' => 3, '7' => 1, '30' => 7, '90' => 30, 'year' => 1][$range];
    $hasDate = fn (int $i) => ($hourly ? $i : $last - $i) % $dateEvery === 0;
    $axisLabel = fn (int $i) => match (true) {
        $hourly => $labels[$i],
        $monthly => substr($labels[$i], 0, 3),
        $i === $last => 'Today',
        $range === '7' => $trend['since']->copy()->addDays($i)->format('D'),
        default => $labels[$i],
    };
    $metrics = [];
    // Views stack people and bots in each bar; $split holds the two parts.
    $split = ['people' => $trend['views'], 'bots' => $trend['bot_views']];
    $trend['views'] = array_map(fn (int $people, int $bots) => $people + $bots, $split['people'], $split['bots']);
    foreach (['views' => 'view', 'likes' => 'like', 'comments' => 'comment', 'posts' => 'post'] as $key => $noun) {
        $metrics[$key] = [$noun, new \App\Support\TrendChart($trend[$key], $labels)];
    }
    $metric = array_key_exists($metric, $metrics) ? $metric : 'views';
    $perPost = function (int $count) use ($allTime) {
        $average = $allTime['uploads'] > 0 ? $count / $allTime['uploads'] : null;

        return match (true) {
            $average === null => '–',
            $average > 0 && $average < 0.1 => 'under 0.1',
            default => number_format($average, 1),
        };
    };
    $mostViews = max(1, (int) $topPosts->max('views'));
    $mostPeriodViews = max(1, (int) $periodPosts->max('period_views_count'));
@endphp

@section('content')
    <section class="user-profile">
        @include('partials.flash')

        @include('partials.user-profile-header', compact('user', 'isOwner', 'uploadCount', 'isFollowing', 'followersCount', 'followingCount'))

        @include('partials.user-profile-tabs', compact('user', 'activeTab', 'uploadCount', 'likedCount', 'bookmarkCount', 'draftCount', 'journalCount', 'isOwner'))

        <div class="creator-stats">
            <section class="stats-panel" id="trend" aria-labelledby="stats-trend-title">
                <header class="stats-panel-header stats-panel-header--ranges">
                    <div>
                        <h2 class="stats-panel-title" id="stats-trend-title">{{ ucfirst($period) }}</h2>
                        <p class="stats-panel-note">{{ $hourly ? $trend['since']->format('M j').' · hours are in UTC' : $labels[0].' – '.$labels[$last] }} · only you can see this page</p>
                    </div>
                    <nav class="stats-ranges" aria-label="Time range">
                        @foreach ($ranges as $key => $label)
                            {{-- PHP turns the numeric keys into integers. --}}
                            <a
                                href="{{ route('users.stats', [$user, 'range' => $key, 'metric' => $metric]) }}#trend"
                                class="stats-range {{ (string) $key === $range ? 'is-active' : '' }}"
                                @if ((string) $key === $range) aria-current="page" @endif
                            >{{ $label }}</a>
                        @endforeach
                    </nav>
                </header>

                {{-- Radios switch the chart without JavaScript; the nth-of-type rules in app.css pair them up. --}}
                <div class="stats-trend">
                    @foreach ($metrics as $key => [$noun, $chart])
                        <input type="radio" name="stats-metric" id="stats-metric-{{ $key }}" value="{{ $key }}" class="stats-metric-input sr-only" aria-label="Show {{ \Illuminate\Support\Str::plural($noun) }} per {{ $unit }}, {{ number_format($chart->total) }} in total" @checked($key === $metric)>
                    @endforeach

                    <div class="stats-metrics">
                        @foreach ($metrics as $key => [$noun, $chart])
                            <label class="stats-metric" for="stats-metric-{{ $key }}">
                                <span class="stats-metric-value">{{ number_format($chart->total) }}</span>
                                <span class="stats-metric-label">{{ \Illuminate\Support\Str::plural($noun, $chart->total) }}</span>
                                @if ($key === 'views' && $chart->total > 0)
                                    <span class="stats-metric-split">{{ number_format(array_sum($split['people'])) }} people · {{ number_format(array_sum($split['bots'])) }} bots</span>
                                @endif
                            </label>
                        @endforeach
                    </div>

                    <div class="stats-plots">
                        @foreach ($metrics as $key => [$noun, $chart])
                            <div class="stats-plot">
                                <p class="stats-plot-caption">
                                    <strong>{{ ucfirst(\Illuminate\Support\Str::plural($noun)) }} per {{ $unit }}</strong>
                                    @if ($chart->bestLabel)
                                        <span>Best {{ $unit }}: {{ $chart->bestLabel }}, {{ number_format($chart->best) }} {{ \Illuminate\Support\Str::plural($noun, $chart->best) }}</span>
                                    @endif
                                </p>
                                @if ($key === 'views' && $chart->total > 0)
                                    <ul class="stats-legend" aria-hidden="true">
                                        <li><span class="stats-legend-swatch is-people"></span>People</li>
                                        <li><span class="stats-legend-swatch is-bots"></span>Bots (search engines, SEO tools…)</li>
                                    </ul>
                                @endif
                                @if ($chart->total === 0)
                                    <p class="stats-plot-empty">No new {{ \Illuminate\Support\Str::plural($noun) }} {{ $inPeriod }}.</p>
                                @else
                                    <div class="stats-chart" role="img" aria-label="{{ number_format($chart->total) }} {{ \Illuminate\Support\Str::plural($noun, $chart->total) }} {{ $inPeriod }}, at most {{ number_format($chart->best) }} {{ $hourly ? 'at' : 'in' }} {{ $chart->bestLabel }}. All numbers are in the table below.">
                                        <div class="stats-chart-axis">
                                            <span>{{ number_format($chart->axisMax) }}</span>
                                            <span>{{ number_format($chart->axisMax / 2) }}</span>
                                            <span>0</span>
                                        </div>
                                        <div class="stats-chart-days stats-chart-days--{{ $range }}">
                                            @foreach ($chart->values as $i => $value)
                                                <div class="stats-chart-day {{ $i < $steps * 0.2 ? 'is-start' : ($i >= $steps * 0.8 ? 'is-end' : '') }}">
                                                    @if ($value > 0 && $key === 'views')
                                                        <span class="stats-chart-bar stats-chart-bar--stacked" style="height: {{ round($value / $chart->axisMax * 100, 2) }}%">
                                                            @if ($split['bots'][$i] > 0)
                                                                <span class="stats-chart-part is-bots" style="flex-grow: {{ $split['bots'][$i] }}"></span>
                                                            @endif
                                                            @if ($split['people'][$i] > 0)
                                                                <span class="stats-chart-part is-people" style="flex-grow: {{ $split['people'][$i] }}"></span>
                                                            @endif
                                                        </span>
                                                    @elseif ($value > 0)
                                                        <span class="stats-chart-bar" style="height: {{ round($value / $chart->axisMax * 100, 2) }}%"></span>
                                                    @endif
                                                    @if ($i <= $current)
                                                        <span class="stats-chart-tip"><strong>{{ number_format($value) }} {{ \Illuminate\Support\Str::plural($noun, $value) }}</strong> {{ $labels[$i] }}@if ($key === 'views' && $value > 0)<br>{{ number_format($split['people'][$i]) }} people · {{ number_format($split['bots'][$i]) }} bots @endif</span>
                                                    @endif
                                                    @if ($hasDate($i))
                                                        <span class="stats-chart-date">{{ $axisLabel($i) }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                @if ($key === 'views' && $trend['unknown_views'] > 0)
                                    <p class="stats-plot-note">{{ number_format($trend['unknown_views']) }} other {{ \Illuminate\Support\Str::plural('view', $trend['unknown_views']) }} {{ $inPeriod }} {{ $trend['unknown_views'] === 1 ? 'was' : 'were' }} recorded without browser details and {{ $trend['unknown_views'] === 1 ? 'isn’t' : 'aren’t' }} counted here.</p>
                                @endif
                                @if ($key === 'views' && $viewsSince)
                                    <p class="stats-plot-note">Views per {{ $unit }} are only known from {{ $viewsSince->format('M j, Y') }}.</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <details class="stats-table-toggle">
                    <summary>{{ $hourly ? 'Hourly' : ($monthly ? 'Monthly' : 'Daily') }} numbers</summary>
                    <div class="stats-table-wrap">
                        <table class="stats-table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ ucfirst($unit) }}</th>
                                    @foreach ($metrics as $key => [$noun, $chart])
                                        <th scope="col">{{ ucfirst(\Illuminate\Support\Str::plural($noun)) }}</th>
                                        @if ($key === 'views')
                                            <th scope="col">People</th>
                                            <th scope="col">Bots</th>
                                        @endif
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (array_reverse(array_slice($labels, 0, $current + 1), true) as $i => $label)
                                    <tr>
                                        <th scope="row">{{ $label }}</th>
                                        @foreach ($metrics as $key => [$noun, $chart])
                                            <td>{{ number_format($chart->values[$i]) }}</td>
                                            @if ($key === 'views')
                                                <td>{{ number_format($split['people'][$i]) }}</td>
                                                <td>{{ number_format($split['bots'][$i]) }}</td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>

            <section class="stats-panel" id="top-period" aria-labelledby="stats-period-top-title">
                <header class="stats-panel-header">
                    <h2 class="stats-panel-title" id="stats-period-top-title">Top 10 posts {{ $inPeriod }}</h2>
                    <p class="stats-panel-note">Views, likes and comments from the range above</p>
                </header>
                @if ($periodPosts->isEmpty())
                    <p class="stats-panel-empty">None of your posts were viewed {{ $inPeriod }}.</p>
                @else
                    <ol class="stats-top stats-top--ranked">
                        @foreach ($periodPosts as $post)
                            <li>
                                <a href="{{ route('images.show', $post->slug) }}" class="stats-top-post">
                                    <span class="stats-top-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <span class="stats-top-thumb {{ $post->is_nsfw && ! $showNsfw ? 'is-blurred' : '' }}">
                                        <img src="{{ $post->thumbnail_url }}" alt="" width="56" height="56" loading="lazy">
                                    </span>
                                    <span class="stats-top-text">
                                        <span class="stats-top-title">{{ $post->title }}</span>
                                        <span class="stats-top-track" aria-hidden="true"><span style="width: {{ round($post->period_views_count / $mostPeriodViews * 100, 1) }}%"></span></span>
                                        <span class="stats-top-meta">{{ number_format($post->period_people_views_count) }} from people · {{ number_format($post->period_bot_views_count) }} from bots · {{ number_format($post->period_likes_count) }} {{ \Illuminate\Support\Str::plural('like', $post->period_likes_count) }} · {{ number_format($post->period_comments_count) }} {{ \Illuminate\Support\Str::plural('comment', $post->period_comments_count) }}</span>
                                    </span>
                                    <span class="stats-top-views">
                                        <strong>{{ number_format($post->period_views_count) }}</strong>
                                        {{ \Illuminate\Support\Str::plural('view', $post->period_views_count) }}
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <div class="stats-columns">
                <section class="stats-panel" aria-labelledby="stats-top-title">
                    <header class="stats-panel-header">
                        <h2 class="stats-panel-title" id="stats-top-title">Your most viewed posts</h2>
                        <p class="stats-panel-note">All time</p>
                    </header>
                    @if ($topPosts->isEmpty())
                        <p class="stats-panel-empty">Your published posts will show up here once people view them.</p>
                    @else
                        <ol class="stats-top">
                            @foreach ($topPosts as $post)
                                <li>
                                    <a href="{{ route('images.show', $post->slug) }}" class="stats-top-post">
                                        <span class="stats-top-thumb {{ $post->is_nsfw && ! $showNsfw ? 'is-blurred' : '' }}">
                                            <img src="{{ $post->thumbnail_url }}" alt="" width="56" height="56" loading="lazy">
                                        </span>
                                        <span class="stats-top-text">
                                            <span class="stats-top-title">{{ $post->title }}</span>
                                            <span class="stats-top-track" aria-hidden="true"><span style="width: {{ round($post->views / $mostViews * 100, 1) }}%"></span></span>
                                            <span class="stats-top-meta">{{ number_format($post->likes_count) }} {{ \Illuminate\Support\Str::plural('like', $post->likes_count) }} · {{ number_format($post->comments_count) }} {{ \Illuminate\Support\Str::plural('comment', $post->comments_count) }}@if ($post->people_views_count + $post->bot_views_count > 0) · {{ number_format($post->people_views_count) }} from people · {{ number_format($post->bot_views_count) }} from bots @endif</span>
                                        </span>
                                        <span class="stats-top-views">
                                            <strong>{{ number_format($post->views) }}</strong>
                                            {{ \Illuminate\Support\Str::plural('view', $post->views) }}
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>

                <section class="stats-panel" aria-labelledby="stats-total-title">
                    <header class="stats-panel-header">
                        <h2 class="stats-panel-title" id="stats-total-title">All time</h2>
                        <p class="stats-panel-note">{{ number_format($allTime['uploads']) }} published {{ \Illuminate\Support\Str::plural('post', $allTime['uploads']) }}</p>
                    </header>
                    <dl class="stats-totals">
                        @foreach (['views', 'likes', 'comments'] as $key)
                            <div>
                                <dt>{{ ucfirst($key) }}</dt>
                                <dd>
                                    <strong>{{ number_format($allTime[$key]) }}</strong>
                                    <span>{{ $perPost($allTime[$key]) }} per post</span>
                                    @if ($key === 'views' && $allTime['people_views'] + $allTime['bot_views'] > 0)
                                        <span>{{ number_format($allTime['people_views']) }} from people · {{ number_format($allTime['bot_views']) }} from bots</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/stats-range.js') }}?v={{ filemtime(public_path('js/stats-range.js')) }}" defer></script>
@endpush
