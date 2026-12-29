@extends('layouts.app')

@section('title', 'Changelog — HeartLovePics')
@section('meta_description', 'What\'s new on HeartLovePics — recent updates, fixes, and features.')
@section('canonical', route('pages.changelog'))
@section('robots', 'noindex, follow')

@section('content')
    <article class="static-page changelog-page">
        <header class="changelog-hero">
            <p class="changelog-kicker">Product updates</p>
            <h1>Changelog</h1>
            <p class="changelog-lede">
                What&rsquo;s new on HeartLovePics — fixes, features, and polish. Newest first.
            </p>
            <div class="changelog-current">
                <span class="changelog-current-label">Current version</span>
                <span class="changelog-current-version">v{{ config('app.version') }}</span>
            </div>
        </header>

        <ol class="changelog-timeline">
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.41</span>
                        <time class="changelog-date" datetime="2026-12-29">December 29, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">Feature</span>
                            <span class="changelog-text">A maintenance page for the times the site needs to go offline for upkeep.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.40</span>
                        <time class="changelog-date" datetime="2026-12-29">December 29, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Fixed an error that could prevent you from making a private post public again.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.39</span>
                        <time class="changelog-date" datetime="2026-12-29">December 29, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Fixed a problem that prevented you from seeing images and videos in your own private posts.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.38</span>
                        <time class="changelog-date" datetime="2026-12-29">December 29, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Switch between Public and Private under “Your posts” on your profile. Only you can see the Private tab and its post count.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.37</span>
                        <time class="changelog-date" datetime="2026-12-29">December 29, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Admins can now make posts private or public through the API. The same file protections apply as in the post editor.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.36</span>
                        <time class="changelog-date" datetime="2026-12-29">December 29, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">When you make a post private, its public image and video links stop working. Making it public again restores the same links. Anyone who already downloaded or cached a copy may still have it.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.35</span>
                        <time class="changelog-date" datetime="2026-12-23">December 23, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The stats page loads much faster.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.34</span>
                        <time class="changelog-date" datetime="2026-12-23">December 23, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">Feature</span>
                            <span class="changelog-text">Your stats page now shows your top 10 posts for the time range you pick.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.33</span>
                        <time class="changelog-date" datetime="2026-12-23">December 23, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">A clearer upload page, with sections, a checklist and the Publish button always in view.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.32</span>
                        <time class="changelog-date" datetime="2026-12-23">December 23, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The views chart shows people and bots in each bar, and your top posts show both too.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.31</span>
                        <time class="changelog-date" datetime="2026-12-23">December 23, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">Feature</span>
                            <span class="changelog-text">Your stats now separate views from people and views from bots.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.30</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Uploading without alt text no longer asks you to confirm.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.29</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Your avatar now opens a menu with all your pages, and pressing / jumps to search.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.28</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">A cleaner, lighter header with a clear Upload button.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.27</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">FurAffinity links have a new paw-print icon.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.26</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">Feature</span>
                            <span class="changelog-text">Artists can now link their SubscribeStar page.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.25</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Behind the scenes: journal entries can be dated in the past.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.24</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Behind the scenes: better tools for managing journal entries.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.23</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Wide posts are back to their original look in the gallery.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.22</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Wide posts are no longer blurry in the gallery.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.21</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">More wide posts now stretch across two columns in the gallery.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.20</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Very wide posts now stretch across two columns in the gallery.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.19</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Wide posts now fill their card in the gallery, each with its own height.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.18</span>
                        <time class="changelog-date" datetime="2026-12-22">December 22, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Titles on wide posts no longer get cut off in the gallery.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.17</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">New versions of the site now load right away, without having to empty your browser cache.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.16</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Your profile stats can now show today, hour by hour.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">You can write a short meta description for your posts, shown under the title in search results.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Post titles in search results now say what kind of work it is and who made it.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.15</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Your profile stats can now show the last 7, 30 or 90 days, or the last 12 months.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.14</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Improved the maintenance tools for view counts.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.13</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">New maintenance tool for cleaning up view and like counts.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.12</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The Stats tab on your profile has a new look, with a daily chart and your most viewed posts.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.11</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The site is more reliable when many people use it at the same time.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.10</span>
                        <time class="changelog-date" datetime="2026-12-21">December 21, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Behind-the-scenes improvements to comment moderation.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.9</span>
                        <time class="changelog-date" datetime="2026-12-19">December 19, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The homepage now opens on Featured, a mix of posts from different artists that changes every day.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The newest posts have their own page, under the Latest tab.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.8</span>
                        <time class="changelog-date" datetime="2026-12-19">December 19, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The homepage and other newest-first pages load faster.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.7</span>
                        <time class="changelog-date" datetime="2026-12-19">December 19, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The homepage, tag pages and search do less work behind the scenes, so they stay quick as the gallery grows.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.6</span>
                        <time class="changelog-date" datetime="2026-12-19">December 19, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Journal entries and videos are now easier for search engines to find.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.5</span>
                        <time class="changelog-date" datetime="2026-12-19">December 19, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Searching now also points you to tags, artists and parodies that match what you typed.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned Tags, Artists and Parodies pages, with a quick filter and links to jump to a letter, and a new header on the search page.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">The number of tagged posts on the Tags page is now correct.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.4</span>
                        <time class="changelog-date" datetime="2026-12-17">December 17, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned sign-in and create-account pages, with a show-password button and a live check that your chosen username is free.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.3</span>
                        <time class="changelog-date" datetime="2026-12-17">December 17, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">A redesigned &ldquo;post published&rdquo; page: a large preview of your post, a link you can copy straight away, and a short checklist of what would help people find it.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.2</span>
                        <time class="changelog-date" datetime="2026-12-17">December 17, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Artist links now show each site&rsquo;s logo: DeviantArt, FurAffinity, Pixiv, X and Patreon.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.1</span>
                        <time class="changelog-date" datetime="2026-12-17">December 17, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Artists can now link their X and Pixiv profiles, shown on their artist page and on their posts.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.1.0</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The artist card on each post now shows how many posts that artist has.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.62</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Video posts come alive in the gallery: the first seconds play silently on a loop as you scroll past, a few at a time. Hover over any video to play it.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.61</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-change">Change</span>
                            <span class="changelog-text">Videos can now be up to 100 MB, up from 50 MB.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.60</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">A new, simpler site icon: a heart in a frame.</span>
                        </li>
                    </ul>
                </div>
            </li>
            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.57</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned artist pages: a banner of their most popular work, their links up top, and their posts, views and likes at a glance.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Cleaner popular tags on artist, parody and tag pages, with how many posts use each tag.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.56</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Video posts. Upload one video (up to 50 MB) instead of images. It plays right on the post page, muted to start, and shows a play badge and its length in the gallery.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.53</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Security improvements across the site. To change your password you now also enter your current one.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.51</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Journal entries are easier to read, with links to the author's older and newer entries.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.49</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Redesigned profiles: a new header with each member's stats, and their posts sortable by latest, most viewed or most liked.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Journals are easier to browse, with dates, subtitles, reading times and cleaner previews.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Profile banners stay blurred until you choose to see adult content.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.48</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Admins get a list of posts that still need a description, alt text or tags, to make every post easier to find.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.47</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Your own profile no longer scrolls sideways on phones; its tabs wrap onto a second line.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Better headings on profile, journal, sign-in and error pages for search engines and screen readers.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.46</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">More posts now load well before you reach the bottom of the gallery, so scrolling never stops to wait.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.45</span>
                        <time class="changelog-date" datetime="2026-12-16">December 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">A redesigned homepage: see what the site is about, its top artists, and turn on adult content in one click.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Gallery cards put the artwork first, with the title, artist and views, likes and comments shown right on the image.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">On phones, every post now shows up in order as you scroll, two columns side by side.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">No more stray outline around the image after closing the full-screen viewer.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.44</span>
                        <time class="changelog-date" datetime="2026-12-15">December 15, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Zoom in on artwork: open an image full screen, then click or tap it to see every detail. Drag or swipe to look around.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.43</span>
                        <time class="changelog-date" datetime="2026-12-15">December 15, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Posts now always open side by side, with the artwork next to its details.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">The Like, Save and collection buttons line up neatly, and the collections menu no longer runs off the screen on phones.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.42</span>
                        <time class="changelog-date" datetime="2026-12-15">December 15, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Post pages have a fresh look: a bigger title, an artist card, a cleaner side-by-side mode, and nicer comments.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">&ldquo;More by&rdquo; and related posts now show artist avatars, and swipe sideways on phones.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Adult thumbnails under a post now stay blurred until you&rsquo;ve confirmed your age, just like in the gallery.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">The same post no longer shows up twice in the sections under a post.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.41</span>
                        <time class="changelog-date" datetime="2026-12-15">December 15, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Tag links inside post descriptions now count for search engines, helping tag pages get found.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.40</span>
                        <time class="changelog-date" datetime="2026-12-10">December 10, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Tag, artist and parody pages now show related tags, so it's easier to find similar work.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-change">Change</span>
                            <span class="changelog-text">Tag links are tidier, like /tags/big-tits. Old links still work.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Better page titles, descriptions and image text, so posts and artists are easier to find in search engines.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Fixed a bug that made posts look recently updated every time someone viewed them.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.39</span>
                        <time class="changelog-date" datetime="2026-09-23">September 23, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Retired an old background task that was no longer needed.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.38</span>
                        <time class="changelog-date" datetime="2026-08-16">August 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Cleaned up a few rough edges found during this round of testing.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.37</span>
                        <time class="changelog-date" datetime="2026-08-16">August 16, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Tuned a few behind-the-scenes details for reliability.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.36</span>
                        <time class="changelog-date" datetime="2026-08-14">August 14, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Ironed out a handful of inconsistencies spotted internally.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.35</span>
                        <time class="changelog-date" datetime="2026-08-14">August 14, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Minor internal touch-ups and polish.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.34</span>
                        <time class="changelog-date" datetime="2026-08-14">August 14, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Straightened out a few edge cases behind the scenes.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.33</span>
                        <time class="changelog-date" datetime="2026-08-14">August 14, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Style updates now show up immediately after a release instead of waiting on your browser's cache to expire.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.32</span>
                        <time class="changelog-date" datetime="2026-08-13">August 13, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-change">Change</span>
                            <span class="changelog-text">Removed the Contact page and its links from the header, menu, and footer.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Small internal adjustments and cleanup.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.31</span>
                        <time class="changelog-date" datetime="2026-08-13">August 13, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Sort the homepage by date, views, or likes with buttons next to the gallery heading.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned the Contact page with a clearer two-column layout and a quick-tips panel.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Enlarged the mobile menu button and removed a duplicate contact icon on mobile.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">A handful of quiet fixes under the hood.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.30</span>
                        <time class="changelog-date" datetime="2026-08-13">August 13, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Added Artists and Parodies browse pages, sortable A&ndash;Z or by most posts, matching the existing Tags page.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-change">Change</span>
                            <span class="changelog-text">Parody cover images now crop to a 2:3 portrait instead of 9:16.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.29</span>
                        <time class="changelog-date" datetime="2026-08-13">August 13, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Posts can now credit a parody (the comic, movie, or game they're based on) — shown on the post page and clickable through to every other post parodying the same thing.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Tidied up a few loose ends from recent work.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.28</span>
                        <time class="changelog-date" datetime="2026-08-12">August 12, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Rewrote the homepage's About section and footer to better describe what HeartLovePics actually is, and refreshed the Terms of Use and Privacy Policy to match how the site works today.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Cleared up a small batch of inconsistencies found while reviewing recent pages.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.27</span>
                        <time class="changelog-date" datetime="2026-08-12">August 12, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Gallery post cards: the view, comment, like, and bookmark buttons now stretch evenly across the full card width, with cleaner spacing above and below.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Sorted out a few small inconsistencies spotted across recent pages.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Nudged some queries to run leaner, keeping things responsive as the gallery grows.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.26</span>
                        <time class="changelog-date" datetime="2026-08-12">August 12, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Corrected a few pages that were displaying stale or incorrect data in some cases.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Cut down database work on a couple of busy pages for quicker load times.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.25</span>
                        <time class="changelog-date" datetime="2026-08-12">August 12, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Mobile menu is cleaner: search, navigation, and contact live in the hamburger panel, with full-width controls.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Homepage activity bar sits flush under the nav like a second subheader.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Desktop header no longer shows a double search bar or a broken layout.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.24</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Squashed a handful of small bugs reported across the site over the past few days.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Trimmed some slow spots so pages feel snappier when loading and scrolling.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.23</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Fixed a batch of small bugs turned up by user reports this week.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Made a handful of pages load and respond noticeably faster.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.22</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">Feature</span>
                            <span class="changelog-text">New contact page so you can get in touch with HeartLovePics.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Squashed several rough edges found while testing recent changes.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Trimmed unnecessary work behind the scenes to speed things up.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.21</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Footer now says the site is made from scratch with love.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Patched a handful of edge-case bugs across a few pages.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Sped up a few slower queries that were dragging on some pages.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.20</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Resolved a handful of glitches spotted in day-to-day use.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Reduced load times across a few of the busier pages.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.19</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Cleared out a few lingering bugs from the last couple of releases.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Tuned a few pages to feel snappier when scrolling and loading.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.18</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Fixed assorted small issues affecting a handful of pages.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Cut down on unnecessary requests to speed up browsing.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.17</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Ironed out a few quirks reported by early users.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Optimized a few slow-loading pages for a smoother feel.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.16</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Changelog entries are split into clearer, separate bullets.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Changelog tags stay on the left with text always starting beside them and wrapping under the text.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.15</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Knocked out a short list of minor bugs.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Shaved some load time off a handful of pages.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.14</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Fixed a few things that were behaving oddly under certain conditions.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Improved responsiveness on a few pages that felt sluggish.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.13</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Addressed a handful of small but annoying bugs.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Streamlined a few background processes for better speed.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.12</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Cleaned up a few rough spots left over from earlier work.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Made the gallery feel a bit snappier while browsing.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.11</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Fixed a small round of bugs found during routine testing.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Reduced some unnecessary overhead to keep things quick.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.10</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Tidied up a few inconsistencies and broken bits.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Polished a few slow spots so pages open more smoothly.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.9</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-fix">Fix</span>
                            <span class="changelog-text">Chased down and fixed a few small bugs across the site.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Lightened a few heavy pages so they open quicker.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.8</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">The tags page content now lines up with the site header width.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.7</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned the profile edit page into clearer sections.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Profile edit sections cover identity, appearance, bio, and password.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Artist pages use a two-column layout.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Artist page left column shows avatar, post count, and links.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Artist page right column shows the description.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Description editors support a Visual / HTML mode toggle.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">You can paste or edit markup as well as use the rich text tools.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.6</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Artist credits on gallery cards show how many posts that artist has.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.5</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Artists can now have an avatar.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Artist avatars appear next to their name in the &ldquo;Original artist&rdquo; credit on posts.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Artist avatars appear on gallery cards when an artist is credited.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.4</span>
                        <time class="changelog-date" datetime="2026-08-11">August 11, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">You can change your username from your profile edit page.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Username availability is checked live as you type.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-change">Change</span>
                            <span class="changelog-text">Uploading new posts is now limited to admins.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.3</span>
                        <time class="changelog-date" datetime="2026-08-10">August 10, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned the Terms of Use page with section cards.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned the Privacy Policy page with section cards.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Legal pages include a table of contents and clearer hierarchy.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned the tags index with stats and a cleaner toolbar.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Tags index supports A–Z grouping.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Tags index supports ranked &ldquo;most used&rdquo; cards.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.2</span>
                        <time class="changelog-date" datetime="2026-08-10">August 10, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Redesigned the changelog page with a timeline layout.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-polish">Polish</span>
                            <span class="changelog-text">Changelog shows release cards and a current-version badge.</span>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="changelog-entry">
                <div class="changelog-entry-marker" aria-hidden="true"></div>
                <div class="changelog-entry-card">
                    <header class="changelog-entry-heading">
                        <span class="changelog-version">v1.0.1</span>
                        <time class="changelog-date" datetime="2026-08-10">August 10, 2026</time>
                    </header>
                    <ul class="changelog-list">
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Added this changelog page.</span>
                        </li>
                        <li>
                            <span class="changelog-tag changelog-tag-feature">New</span>
                            <span class="changelog-text">Added a version number in the site footer.</span>
                        </li>
                    </ul>
                </div>
            </li>
        </ol>

        <p class="static-page-back">
            <a href="{{ route('home') }}" class="changelog-back-link">&larr; Back to gallery</a>
        </p>
    </article>
@endsection
