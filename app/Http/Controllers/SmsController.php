<?php

namespace App\Http\Controllers;

use App\Models\SmsLog;
use App\Models\Customer;
use App\Services\SmsService;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function index()
    {
        $customers = Customer::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->with('branch')
            ->orderBy('name')
            ->get();
        $smsLogs = SmsLog::query()->latest()->limit(20)->get();
        $smsMode = strtolower((string) config('services.philsms.mode', 'log'));

        return view('owner.sms', compact('customers', 'smsLogs', 'smsMode'));
    }

    public function send(Request $request, SmsService $smsService)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:160'],
            'customer_ids' => ['nullable', 'array', 'required_without:phone_number'],
            'customer_ids.*' => ['integer', 'distinct', 'exists:customers,id'],
            'phone_number' => ['nullable', 'string', 'required_without:customer_ids', 'max:32', 'regex:/^\+?[0-9\s().-]+$/'],
        ]);

        $customerIds = $validated['customer_ids'] ?? [];
        $customers = Customer::query()->whereIn('id', $customerIds)->get();

        if ($customers->contains(fn (Customer $customer) => blank($customer->phone))) {
            return back()
                ->withErrors(['customer_ids' => 'All selected customers must have a phone number.'])
                ->withInput();
        }

        $successCount = 0;
        $failedCount = 0;

        foreach ($customers as $customer) {
            $sent = $smsService->sendSms($customer->phone, $validated['message'], $customer->name);
            $sent ? $successCount++ : $failedCount++;
        }

        if (! empty($validated['phone_number'])) {
            $sent = $smsService->sendSms($validated['phone_number'], $validated['message']);
            $sent ? $successCount++ : $failedCount++;
        }

        $recipientCount = $successCount + $failedCount;
        if ($failedCount > 0) {
            return redirect()
                ->route('admin.sms.index')
                ->with('warning', "{$successCount} of {$recipientCount} SMS messages succeeded; {$failedCount} failed. Check the SMS logs.");
        }

        $message = strtolower((string) config('services.philsms.mode', 'log')) === 'log'
            ? "{$successCount} SMS message(s) simulated. No PhilSMS credits were used."
            : "{$successCount} SMS message(s) sent successfully.";

        return redirect()->route('admin.sms.index')->with('success', $message);
    }
}
