@extends('layouts.app')

@section('title', 'Stats — ' . $user->username . ' — HeartLovePics')
@section('meta_description', 'Creator stats for ' . $user->username . ' on HeartLovePics.')
@section('canonical', route('users.stats', $user))

@php
    $labels = $trend['labels'];
    $lastDay = count($labels) - 1;
    $metrics = [];
    foreach (['views' => 'view', 'likes' => 'like', 'comments' => 'comment', 'posts' => 'post'] as $key => $noun) {
        $metrics[$key] = [$noun, new \App\Support\DailyChart($trend[$key], $labels)];
    }
    $perPost = function (int $count) use ($allTime) {
        $average = $allTime['uploads'] > 0 ? $count / $allTime['uploads'] : null;

        return match (true) {
            $average === null => '–',
            $average > 0 && $average < 0.1 => 'under 0.1',
            default => number_format($average, 1),
        };
    };
    $mostViews = max(1, (int) $topPosts->max('views'));
@endphp

@section('content')
    <section class="user-profile">
        @include('partials.flash')

        @include('partials.user-profile-header', compact('user', 'isOwner', 'uploadCount', 'isFollowing', 'followersCount', 'followingCount'))

        @include('partials.user-profile-tabs', compact('user', 'activeTab', 'uploadCount', 'likedCount', 'bookmarkCount', 'draftCount', 'journalCount', 'isOwner'))

        <div class="creator-stats">
            <section class="stats-panel" aria-labelledby="stats-trend-title">
                <header class="stats-panel-header">
                    <h2 class="stats-panel-title" id="stats-trend-title">Last 30 days</h2>
                    <p class="stats-panel-note">{{ $labels[0] }} – {{ $labels[$lastDay] }} · only you can see this page</p>
                </header>

                {{-- Radios switch the chart without JavaScript; the nth-of-type rules in app.css pair them up. --}}
                <div class="stats-trend">
                    @foreach ($metrics as $key => [$noun, $chart])
                        <input type="radio" name="stats-metric" id="stats-metric-{{ $key }}" class="stats-metric-input sr-only" aria-label="Show {{ $key }} per day, {{ number_format($chart->total) }} in total" @checked($loop->first)>
                    @endforeach

                    <div class="stats-metrics">
                        @foreach ($metrics as $key => [$noun, $chart])
                            <label class="stats-metric" for="stats-metric-{{ $key }}">
                                <span class="stats-metric-value">{{ number_format($chart->total) }}</span>
                                <span class="stats-metric-label">{{ \Illuminate\Support\Str::plural($noun, $chart->total) }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="stats-plots">
                        @foreach ($metrics as $key => [$noun, $chart])
                            <div class="stats-plot">
                                <p class="stats-plot-caption">
                                    <strong>{{ ucfirst($key) }} per day</strong>
                                    @if ($chart->bestDay)
                                        <span>Best day: {{ $chart->bestDay }}, {{ number_format($chart->best) }} {{ \Illuminate\Support\Str::plural($noun, $chart->best) }}</span>
                                    @endif
                                </p>
                                @if ($chart->total === 0)
                                    <p class="stats-plot-empty">No new {{ $key }} in the last 30 days.</p>
                                @else
                                    <div class="stats-chart" role="img" aria-label="{{ number_format($chart->total) }} {{ \Illuminate\Support\Str::plural($noun, $chart->total) }} in 30 days, at most {{ number_format($chart->best) }} on {{ $chart->bestDay }}. Daily numbers are in the table below.">
                                        <div class="stats-chart-axis">
                                            <span>{{ number_format($chart->axisMax) }}</span>
                                            <span>{{ number_format($chart->axisMax / 2) }}</span>
                                            <span>0</span>
                                        </div>
                                        <div class="stats-chart-days">
                                            @foreach ($chart->values as $i => $value)
                                                <div class="stats-chart-day {{ $i < 4 ? 'is-start' : ($i > $lastDay - 4 ? 'is-end' : '') }}">
                                                    @if ($value > 0)
                                                        <span class="stats-chart-bar" style="height: {{ round($value / $chart->axisMax * 100, 2) }}%"></span>
                                                    @endif
                                                    <span class="stats-chart-tip"><strong>{{ number_format($value) }} {{ \Illuminate\Support\Str::plural($noun, $value) }}</strong> {{ $labels[$i] }}</span>
                                                    @if (($lastDay - $i) % 7 === 0)
                                                        <span class="stats-chart-date">{{ $i === $lastDay ? 'Today' : $labels[$i] }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <details class="stats-table-toggle">
                    <summary>Daily numbers</summary>
                    <div class="stats-table-wrap">
                        <table class="stats-table">
                            <thead>
                                <tr>
                                    <th scope="col">Day</th>
                                    @foreach ($metrics as $key => $metric)
                                        <th scope="col">{{ ucfirst($key) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (array_reverse($labels, true) as $i => $label)
                                    <tr>
                                        <th scope="row">{{ $label }}</th>
                                        @foreach ($metrics as [$noun, $chart])
                                            <td>{{ number_format($chart->values[$i]) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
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
                                            <span class="stats-top-meta">{{ number_format($post->likes_count) }} {{ \Illuminate\Support\Str::plural('like', $post->likes_count) }} · {{ number_format($post->comments_count) }} {{ \Illuminate\Support\Str::plural('comment', $post->comments_count) }}</span>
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
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>
        </div>
    </section>
@endsection
