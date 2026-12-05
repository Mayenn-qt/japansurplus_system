<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private const API_URL = 'https://app.philsms.com/api/v3/sms/send';

    public function sendSms(string $phoneNumber, string $message, ?string $recipientName = null): bool
    {
        $phoneNumber = $this->normalizePhoneNumber($phoneNumber);
        $mode = strtolower((string) env('SMS_MODE', 'log'));

        if ($mode === 'log') {
            $this->writeLog($recipientName, $phoneNumber, $message, 'Simulated');
            return true;
        }

        if ($mode !== 'live') {
            $this->writeLog($recipientName, $phoneNumber, $message, 'Failed', "Unsupported SMS_MODE: {$mode}");
            return false;
        }

        $token = trim((string) env('PHILSMS_API_TOKEN', ''));
        if ($token === '') {
            $this->writeLog($recipientName, $phoneNumber, $message, 'Failed', 'PHILSMS_API_TOKEN is not configured.');
            return false;
        }

        $senderId = trim((string) env('PHILSMS_SENDER_ID', 'PhilSMS'));

        try {
            Log::info('PhilSMS Request Payload', [
                'recipient' => $phoneNumber,
                'sender_id' => $senderId,
                'message' => $message,
            ]);

            // PhilSMS v3 API request format
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->connectTimeout(15)
                ->timeout(30)
                ->post(self::API_URL, [
                    'recipient' => $phoneNumber,
                    'sender_id' => $senderId,
                    'type' => 'plain',
                    'message' => $message,
                ]);

            $responseBody = $response->body();
            $responseData = $response->json();
            
            Log::info('PhilSMS Response', [
                'status_code' => $response->status(),
                'body' => $responseBody,
            ]);

            $apiStatus = strtolower((string) ($responseData['status'] ?? ''));
            $sent = $response->successful() && ($apiStatus === 'success' || $response->status() === 200 || $apiStatus === 'true');

            $this->writeLog(
                $recipientName,
                $phoneNumber,
                $message,
                $sent ? 'Sent' : 'Failed',
                $responseBody
            );

            return $sent;
        } catch (ConnectionException $exception) {
            $this->writeLog($recipientName, $phoneNumber, $message, 'Failed', 'Connection Error: ' . $exception->getMessage());
            return false;
        } catch (\Exception $exception) {
            $this->writeLog($recipientName, $phoneNumber, $message, 'Failed', 'Exception: ' . $exception->getMessage());
            return false;
        }
    }

    private function normalizePhoneNumber(string $phoneNumber): string
    {
        $phoneNumber = preg_replace('/[\s().-]/', '', trim($phoneNumber)) ?? trim($phoneNumber);

        if (str_starts_with($phoneNumber, '09')) {
            return '639' . substr($phoneNumber, 2);
        }

        if (str_starts_with($phoneNumber, '+639')) {
            return substr($phoneNumber, 1);
        }

        return $phoneNumber;
    }

    private function writeLog(
        ?string $recipientName,
        string $phoneNumber,
        string $message,
        string $status,
        ?string $apiResponse = null
    ): void {
        SmsLog::create([
            'recipient_name' => $recipientName,
            'phone_number' => $phoneNumber,
            'message' => $message,
            'status' => $status,
            'api_response' => $apiResponse,
        ]);
    }
}