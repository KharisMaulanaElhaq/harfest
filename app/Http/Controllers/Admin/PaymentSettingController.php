<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePaymentSettingRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function __construct(
        protected EventService $eventService
    ) {}

    /**
     * Show the payment settings form for the active admin working event.
     */
    public function edit(Request $request): View|RedirectResponse
    {
        /** @var Event|null $currentEvent */
        $currentEvent = $request->attributes->get('admin_event');

        if (! $currentEvent) {
            return redirect()
                ->route('admin.events.index')
                ->with('error', 'Buat atau pilih event terlebih dahulu sebelum mengatur metode pembayaran.');
        }

        return view('admin.payment-settings.edit', [
            'event' => $currentEvent,
        ]);
    }

    /**
     * Update bank transfer and QRIS settings for the active admin working event.
     */
    public function update(UpdatePaymentSettingRequest $request): RedirectResponse
    {
        /** @var Event|null $currentEvent */
        $currentEvent = $request->attributes->get('admin_event');

        if (! $currentEvent) {
            return redirect()
                ->route('admin.events.index')
                ->with('error', 'Buat atau pilih event terlebih dahulu sebelum mengatur metode pembayaran.');
        }

        $validated = $request->validated();

        $data = [
            'bank_name' => $validated['bank_name'],
            'bank_account_number' => $validated['bank_account_number'],
            'bank_account_holder' => $validated['bank_account_holder'],
        ];

        if ($request->boolean('remove_qris') && ! $request->hasFile('qris_image')) {
            if ($currentEvent->qris_image && Storage::disk('public')->exists($currentEvent->qris_image)) {
                Storage::disk('public')->delete($currentEvent->qris_image);
            }
            $data['qris_image'] = null;
        }

        if ($request->hasFile('qris_image')) {
            if ($currentEvent->qris_image && Storage::disk('public')->exists($currentEvent->qris_image)) {
                Storage::disk('public')->delete($currentEvent->qris_image);
            }
            $data['qris_image'] = $request->file('qris_image')->store('events/qris', 'public');
        }

        $currentEvent->update($data);
        $this->eventService->clearCache();

        return redirect()
            ->route('admin.payment-settings.edit')
            ->with('success', "Pengaturan rekening & QRIS untuk {$currentEvent->name} berhasil diperbarui!");
    }
}
