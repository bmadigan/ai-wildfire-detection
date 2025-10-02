<?php

declare(strict_types=1);

namespace App\Actions\Alerts;

use App\Mail\AlertEmail;
use App\Models\Alert;
use App\Models\Asset;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * SendAlertEmail Action
 *
 * Sends alert notification emails to asset contacts.
 */
class SendAlertEmail
{
    /**
     * Send alert email to asset contact.
     *
     * @throws \Exception
     */
    public function run(Alert $alert): bool
    {
        try {
            $asset = $alert->asset;

            if (! $asset) {
                throw new \Exception("Alert {$alert->id} has no associated asset");
            }

            // Check if asset has contact email
            if (empty($asset->contact_email)) {
                Log::warning('Asset has no contact email', [
                    'alert_id' => $alert->id,
                    'asset_id' => $asset->id,
                ]);

                return false;
            }

            // Send email
            Mail::to($asset->contact_email)->send(new AlertEmail($alert, $asset));

            // Update alert sent timestamp
            $alert->update([
                'sent_at' => now(),
            ]);

            Log::info('Alert email sent successfully', [
                'alert_id' => $alert->id,
                'asset_id' => $asset->id,
                'contact_email' => $asset->contact_email,
            ]);

            return true;
        } catch (\Exception $e) {
            // Log error and update alert
            Log::error('Failed to send alert email', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $alert->update([
                'send_error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
