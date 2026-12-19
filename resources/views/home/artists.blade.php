@extends('layouts.app')

@section('title', 'Artists — HeartLovePics')
@section('meta_description', 'Browse artists credited on HeartLovePics.')
@section('canonical', route('gallery.artists'))

@section('content')
    @include('partials.browse-index', [
        'key' => 'artists',
        'singular' => 'artist',
        'lead' => 'Everyone credited in the gallery. Pick an artist to see all their posts here.',
        'postLabel' => 'credited',
        'postTotal' => $artists->sum('images_count'),
        'entries' => $artists->map(fn ($artist) => (object) [
            'name' => $artist->name,
            'url' => route('gallery.artist', $artist->name),
            'count' => $artist->images_count,
            'image' => $artist->profile?->hasAvatar() ? $artist->profile->avatar_url : null,
            'initials' => mb_strtoupper(mb_substr($artist->name, 0, 1)),
        ]),
    ])
@endsection
