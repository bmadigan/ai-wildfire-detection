<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Alerts\SendAlertEmail;
use App\Events\AlertGenerated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * SendAlertNotification Listener (QUEUED)
 *
 * Subscribes to: AlertGenerated
 * Action: Send email notification if configured
 */
class SendAlertNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct(
        protected SendAlertEmail $sendEmail
    ) {}

    /**
     * Handle the event.
     */
    public function handle(AlertGenerated $event): void
    {
        Log::info('SendAlertNotification: Processing alert notification', [
            'alert_id' => $event->alert->id,
            'event_id' => $event->event->id,
            'asset_id' => $event->asset->id,
            'asset_contact' => $event->asset->contact_email,
        ]);

        // Only send if asset has contact email configured
        if (empty($event->asset->contact_email)) {
            Log::warning('SendAlertNotification: No contact email configured', [
                'alert_id' => $event->alert->id,
                'asset_id' => $event->asset->id,
            ]);

            return;
        }

        // Check if notifications are enabled in config
        if (! config('wildfire.notifications.email_enabled', true)) {
            Log::info('SendAlertNotification: Email notifications disabled in config');

            return;
        }

        try {
            $this->sendEmail->run($event->alert);

            Log::info('SendAlertNotification: Email sent successfully', [
                'alert_id' => $event->alert->id,
                'recipient' => $event->asset->contact_email,
            ]);
        } catch (\Exception $e) {
            Log::error('SendAlertNotification: Failed to send email', [
                'alert_id' => $event->alert->id,
                'error' => $e->getMessage(),
            ]);

            throw $e; // Re-throw to trigger queue retry
        }
    }
}
