@extends('layouts.app')

@section('title', 'Data Removal & Opt-Out Request — '.__('pulse.app_name'))
@section('meta_description', 'Request contributor anonymization or repository removal from OpenSource Pulse.')

@section('content')
<section class="mx-auto max-w-xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold">{{ __('Data Removal & Opt-Out Request') }}</h1>
    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
        {{ __('Contributors may request anonymization of their handle, and repository owners may opt their repository out of public tracking.') }}
    </p>
    <form method="POST" action="{{ route('data-removal.store') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        @csrf
        <div>
            <label for="request_type" class="block text-xs font-semibold">Request Type</label>
            <select id="request_type" name="request_type" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                <option value="contributor_anonymize">Anonymize my contributor handle</option>
                <option value="repository_remove">Remove &amp; block repository tracking (owner)</option>
            </select>
        </div>
        <div>
            <label for="target_identifier" class="block text-xs font-semibold">GitHub Username or owner/repo</label>
            <input id="target_identifier" type="text" name="target_identifier" required value="{{ old('target_identifier') }}" placeholder="octocat or owner/repo" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-950">
        </div>
        <div>
            <label for="requester_name" class="block text-xs font-semibold">Your Name</label>
            <input id="requester_name" type="text" name="requester_name" required value="{{ old('requester_name') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
        </div>
        <div>
            <label for="requester_email" class="block text-xs font-semibold">Your Email</label>
            <input id="requester_email" type="email" name="requester_email" required value="{{ old('requester_email') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
        </div>
        <div>
            <label for="reason" class="block text-xs font-semibold">Additional Context (optional)</label>
            <textarea id="reason" name="reason" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">{{ old('reason') }}</textarea>
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Submit Opt-Out Request</button>
    </form>
</section>
@endsection
