@extends('layouts.app')

@section('title', 'Contact — '.__('pulse.app_name'))
@section('meta_description', 'Contact the OpenSource Pulse team.')

@section('content')
<section class="mx-auto max-w-xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold">{{ __('Contact Us') }}</h1>
    <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        @csrf
        <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
        <div>
            <label for="contact-name" class="block text-xs font-semibold">Name</label>
            <input id="contact-name" type="text" name="name" required value="{{ old('name') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
        </div>
        <div>
            <label for="contact-email" class="block text-xs font-semibold">Email</label>
            <input id="contact-email" type="email" name="email" required value="{{ old('email') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
        </div>
        <div>
            <label for="contact-message" class="block text-xs font-semibold">Message</label>
            <textarea id="contact-message" name="message" rows="4" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">{{ old('message') }}</textarea>
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Send Message</button>
    </form>
</section>
@endsection
