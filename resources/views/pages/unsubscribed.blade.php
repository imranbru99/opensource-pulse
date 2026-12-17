@extends('layouts.app')

@section('title', 'Alert Unsubscribed — '.__('pulse.app_name'))
@section('meta_robots', 'noindex, nofollow')

@section('content')
<section class="mx-auto max-w-lg px-4 py-16 text-center">
    <h1 class="text-2xl font-bold">{{ __('Alert Unsubscribed') }}</h1>
    <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
        {{ __('Your alert rule (:type) has been paused. You can re-enable it anytime in your App Panel.', ['type' => $rule->rule_type->label()]) }}
    </p>
</section>
@endsection
