<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendWhatsAppTicket implements ShouldQueue
{
    use Queueable;

    protected $targetPhone;
    protected $waMessage;
    protected $schedule;

    /**
     * Create a new job instance.
     */
    public function __construct($targetPhone, $waMessage, $schedule = 0)
    {
        $this->targetPhone = $targetPhone;
        $this->waMessage = $waMessage;
        $this->schedule = $schedule;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Build POST payload
            // Fonnte: 'schedule' harus berupa Unix timestamp (integer).
            // Jika 0 / null / falsy = kirim instan (jangan sertakan field 'schedule')
            $postFields = [
                'target'      => $this->targetPhone,
                'message'     => $this->waMessage,
                'countryCode' => '62',
            ];

            // Hanya tambahkan schedule jika ada nilainya (bukan 0 / null)
            if (!empty($this->schedule) && $this->schedule !== 0) {
                // Konversi ke Unix timestamp jika berupa string datetime
                if (is_string($this->schedule)) {
                    $postFields['schedule'] = strtotime($this->schedule);
                } else {
                    $postFields['schedule'] = (int) $this->schedule;
                }
            }

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => 'https://api.fonnte.com/send',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING       => '',
                CURLOPT_MAXREDIRS      => 10,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST  => 'POST',
                CURLOPT_POSTFIELDS     => $postFields,
                CURLOPT_HTTPHEADER     => [
                    // [FIX CRITICAL-3] Gunakan config() bukan env() agar berfungsi saat config:cache
                    'Authorization: ' . config('services.fonnte.token'),
                ],
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);

            if ($err) {
                Log::error("Fonnte cURL Error: " . $err);
            } else {
                Log::info("Fonnte Response: " . $response);
            }
        } catch (\Exception $e) {
            Log::error("Job SendWhatsAppTicket failed: " . $e->getMessage());
        }
    }
}
