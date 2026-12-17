<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Http\Controllers\Controller;
use App\Models\AlertRule;
use App\Models\AuditLog;
use App\Models\Page;
use App\Models\Post;
use App\Models\RemovalRequest;
use App\Models\ScoringFormula;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class ContentAndGovernanceController extends Controller
{
    public function __construct(
        private readonly MarkdownSanitizer $sanitizer,
    ) {}

    public function scoring(): View
    {
        $formula = ScoringFormula::active();

        return view('pages.scoring', ['formula' => $formula]);
    }

    public function page(string $slug): View
    {
        $page = Page::query()->where('slug', $slug)->where('is_published', true)->first();

        return view('pages.cms', [
            'slug' => $slug,
            'title' => $page !== null ? $page->title : ucfirst(str_replace('-', ' ', $slug)),
            'metaDescription' => ($page !== null && $page->meta_description !== null) ? $page->meta_description : 'OpenSource Pulse documentation and product information.',
            'html' => ($page !== null && $page->body_html_sanitized !== null)
                ? $page->body_html_sanitized
                : $this->sanitizer->toSafeHtml($page !== null ? $page->body_markdown : "## {$slug}\n\nManaged in the Admin Panel."),
        ]);
    }

    public function docs(): View
    {
        return view('pages.docs');
    }

    public function apiDocs(): View
    {
        return view('pages.api-docs');
    }

    public function selfHosting(): View
    {
        return view('pages.self-hosting');
    }

    public function blog(): View
    {
        $posts = Post::query()->where('type', 'blog')->where('is_published', true)->orderByDesc('published_at')->paginate(12);

        return view('posts.index', ['type' => 'blog', 'title' => 'Blog', 'posts' => $posts]);
    }

    public function blogShow(string $slug): View
    {
        $post = Post::query()->where('slug', $slug)->where('is_published', true)->with('author')->firstOrFail();

        return view('posts.show', ['post' => $post]);
    }

    public function changelog(): View
    {
        $posts = Post::query()->where('type', 'changelog')->where('is_published', true)->orderByDesc('published_at')->paginate(15);

        return view('posts.index', ['type' => 'changelog', 'title' => 'Changelog', 'posts' => $posts]);
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('status', __('Thank you for your message.'));
        }

        $key = 'contact:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors(['message' => __('Too many submissions. Please try again later.')]);
        }
        RateLimiter::hit($key, 3600);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        AuditLog::record('contact.submitted', new: ['name' => $validated['name'], 'email' => $validated['email']]);

        return back()->with('status', __('Thank you — your message has been received.'));
    }

    public function dataRemoval(): View
    {
        return view('pages.data-removal');
    }

    public function submitDataRemoval(Request $request): RedirectResponse
    {
        $key = 'removal:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['target_identifier' => __('Too many requests. Please try again later.')]);
        }
        RateLimiter::hit($key, 3600);

        $validated = $request->validate([
            'request_type' => ['required', 'in:contributor_anonymize,repository_remove'],
            'target_identifier' => ['required', 'string', 'max:255'],
            'requester_name' => ['required', 'string', 'max:150'],
            'requester_email' => ['required', 'email', 'max:255'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        RemovalRequest::query()->create([
            'request_type' => $validated['request_type'],
            'target_identifier' => trim((string) $validated['target_identifier']),
            'requester_name' => $validated['requester_name'],
            'requester_email' => $validated['requester_email'],
            'requester_user_id' => $request->user()?->id,
            'verification_method' => $request->user() !== null ? 'github_oauth' : 'manual_review',
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('status', __('Your data removal request has been submitted for review.'));
    }

    public function unsubscribeAlert(string $token): View
    {
        $rule = AlertRule::query()->where('unsubscribe_token', $token)->firstOrFail();
        $rule->forceFill(['is_active' => false])->save();

        return view('pages.unsubscribed', ['rule' => $rule]);
    }
}
