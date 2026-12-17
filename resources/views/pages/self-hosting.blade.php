@extends('layouts.app')

@section('title', 'Self-Hosting Guide — '.__('pulse.app_name'))
@section('meta_description', 'Deploy OpenSource Pulse on Docker Compose or an Nginx + PHP 8.4 + MySQL 8 + Redis VPS.')

@section('content')
<article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-extrabold tracking-tight">{{ __('Self-Hosting OpenSource Pulse') }}</h1>
    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ __('Run locally with Docker Compose or deploy to an Ubuntu + Nginx + PHP 8.4-FPM + MySQL 8 + Redis + Horizon VPS.') }}</p>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-900 p-5 font-mono text-xs text-slate-200">
        <pre>git clone https://github.com/imranbru99/opensource-pulse.git
cd opensource-pulse
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed</pre>
    </div>
</article>
@endsection
