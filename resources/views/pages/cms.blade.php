@extends('layouts.app')

@section('title', "{$title} — ".__('pulse.app_name'))
@section('meta_description', $metaDescription)

@section('content')
<article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-extrabold tracking-tight">{{ $title }}</h1>
    <div class="prose prose-slate mt-6 max-w-none dark:prose-invert">{!! $html !!}</div>
</article>
@endsection
