<?php

namespace App\Http\Controllers;

use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    public function __construct(
        private StripeService $stripeService
    ) {}

    /**
     * Handle Stripe webhook events.
     */
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('Stripe-Signature');

        try {
            $event = $this->stripeService->constructWebhookEvent($payload, $signature);
        } catch (\Exception $e) {
            Log::error('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
            ]);

            return response('Invalid signature', 400);
        }

        switch ($event->type) {
            case 'customer.subscription.created':
                $this->stripeService->handleSubscriptionCreated($event->data->object->toArray());
                break;

            case 'customer.subscription.updated':
                $this->stripeService->handleSubscriptionUpdated($event->data->object->toArray());
                break;

            case 'customer.subscription.deleted':
                $this->stripeService->handleSubscriptionEnded($event->data->object->toArray());
                break;

            default:
                Log::info('Unhandled Stripe webhook event', ['type' => $event->type]);
        }

        return response('OK', 200);
    }
}
