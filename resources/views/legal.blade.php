@extends('layouts.welcome')

@section('title', $title)

@section('content')
    {{-- Rendered by LegalController from Markdown in resources/markdown/legal, with HTML escaped. --}}
    <article class="legal-page">{!! $html !!}</article>
@endsection
