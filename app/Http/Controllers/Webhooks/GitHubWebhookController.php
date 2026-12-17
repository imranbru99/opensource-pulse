<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Domain\GitHub\Services\WebhookSignatureVerifier;
use App\Http\Controllers\Controller;
use App\Jobs\Webhooks\ProcessGitHubWebhookJob;
use App\Models\WebhookDelivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GitHubWebhookController extends Controller
{
    public function __construct(
        private readonly WebhookSignatureVerifier $verifier,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $signature = $request->header('X-Hub-Signature-256');

        if (! $this->verifier->verify($rawBody, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $deliveryId = (string) $request->header('X-GitHub-Delivery', '');
        $event = (string) $request->header('X-GitHub-Event', '');

        if ($deliveryId === '' || $event === '') {
            return response()->json(['message' => 'Missing GitHub delivery headers.'], 400);
        }

        // Idempotent duplicate delivery guard
        if (WebhookDelivery::query()->where('delivery_id', $deliveryId)->exists()) {
            return response()->json(['status' => 'duplicate_ignored'], 200);
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();

        $delivery = WebhookDelivery::query()->create([
            'delivery_id' => $deliveryId,
            'event' => $event,
            'action' => isset($payload['action']) ? (string) $payload['action'] : null,
            'installation_id' => isset($payload['installation']['id']) ? (int) $payload['installation']['id'] : null,
            'repository_github_id' => isset($payload['repository']['id']) ? (int) $payload['repository']['id'] : null,
            'status' => 'received',
            'received_at' => now(),
        ]);

        ProcessGitHubWebhookJob::dispatch($delivery->id, $payload)->onQueue('webhooks');

        return response()->json(['status' => 'accepted', 'delivery_id' => $deliveryId], 202);
    }
}
