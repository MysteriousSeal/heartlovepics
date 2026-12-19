@extends('layouts.app')

@section('title', 'Tags — HeartLovePics')
@section('meta_description', 'Browse all image tags on HeartLovePics and explore photos by topic.')
@section('canonical', route('gallery.tags'))

@section('content')
    @include('partials.browse-index', [
        'key' => 'tags',
        'singular' => 'tag',
        'lead' => 'Explore the gallery by topic. Pick a tag to see every post that carries it.',
        'postLabel' => 'tagged',
        'postTotal' => $taggedPostTotal,
        'entries' => $tags->toBase()->map(fn ($tag) => (object) [
            'name' => $tag->name,
            'url' => route('gallery.tag', $tag),
            'count' => $tag->images_count,
        ]),
    ])
@endsection
