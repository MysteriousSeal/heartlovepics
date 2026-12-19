@extends('layouts.app')

@section('title', 'Parodies — HeartLovePics')
@section('meta_description', 'Browse parodies on HeartLovePics.')
@section('canonical', route('gallery.parodies'))

@section('content')
    @include('partials.browse-index', [
        'key' => 'parodies',
        'singular' => 'parody',
        'lead' => 'The games, films and series behind the posts. Pick one to explore.',
        'postLabel' => 'tagged',
        'postTotal' => $parodies->sum('images_count'),
        'entries' => $parodies->map(fn ($parody) => (object) [
            'name' => $parody->name,
            'url' => route('gallery.parody', $parody->name),
            'count' => $parody->images_count,
            'image' => $parody->profile?->hasCover() ? $parody->profile->cover_url : null,
            'initials' => mb_strtoupper(mb_substr($parody->name, 0, 1)),
        ]),
    ])
@endsection
