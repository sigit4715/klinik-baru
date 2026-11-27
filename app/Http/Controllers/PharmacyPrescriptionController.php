<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicSetting;
use App\Models\MedicalRecord;
use App\Models\PrescriptionChange;
use App\Services\PrescriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The pharmacy corrects a clinic prescription (wrong medicine, out of stock, other strength...).
 * A note is required; the examining doctor is notified and the change history is kept.
 */
class PharmacyPrescriptionController extends Controller
{
    public function __construct(private PrescriptionService $prescriptionService)
    {
    }

    public function edit($language, $id)
    {
        $record = MedicalRecord::with(['patient', 'doctor', 'appointment.poli', 'prescriptionChanges.user'])->findOrFail($id);
        $locked = $this->locked($record->appointment);
        $medicines = PrescriptionService::prescribableMedicines($record->prescriptions ?? []);
        $defaultFee = (float) (ClinicSetting::get('compounding_fee', 0) ?: 0);

        $title = 'Edit Resep Klinik';
        $description = 'Koreksi resep oleh farmasi';

        return view('pages.clinic.pharmacy.prescription-edit', compact('title', 'description', 'record', 'locked', 'medicines', 'defaultFee'));
    }

    public function update(Request $request, $language, $id)
    {
        $validator = Validator::make($request->all(), array_merge(PrescriptionService::rules(), [
            'reason' => 'required|string|max:500',
        ]), [
            'reason.required' => 'Catatan perubahan wajib diisi, akan dikirim ke dokter.',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $record = DB::transaction(function () use ($request, $id) {
                $record = MedicalRecord::lockForUpdate()->findOrFail($id);
                $appointment = Appointment::withTrashed()->lockForUpdate()->find($record->appointment_id);
                if ($this->locked($appointment)) {
                    throw ValidationException::withMessages([
                        'prescriptions' => 'Kunjungan ini sudah memiliki pembayaran. Minta kasir melakukan refund sebelum resep diubah.',
                    ]);
                }

                $before = $record->prescriptions ?? [];
                [$after, $newQty] = $this->prescriptionService->normalize($request->only('prescriptions', 'racikan'));
                if (json_encode($before) === json_encode($after)) {
                    throw ValidationException::withMessages(['prescriptions' => 'Tidak ada perubahan pada resep.']);
                }

                $this->prescriptionService->applyStockChanges(
                    MedicalRecord::medicineTotals($before),
                    $newQty,
                    $record,
                    "Koreksi resep farmasi {$appointment?->queue_number} - {$record->patient?->name}"
                );

                $record->prescriptions = $after;
                $record->edited_by = $request->user()->id;
                $record->edited_at = now();
                $record->save();

                $change = new PrescriptionChange([
                    'medical_record_id' => $record->id,
                    'doctor_id' => $record->doctor_id,
                    'reason' => $request->input('reason'),
                    'before' => $before,
                    'after' => $after,
                ]);
                $change->user_id = $request->user()->id;
                $change->save();

                return $record;
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('clinic.pharmacy.dashboard', [app()->getLocale(), 'tab' => 'clinic', 'date' => $record->created_at->toDateString()])
            ->with('success', 'Resep diperbarui. Dokter pemeriksa mendapat notifikasi perubahan.');
    }

    /** Medicines are locked once the visit has an active (pending or paid) payment, as for the doctor */
    private function locked(?Appointment $appointment): bool
    {
        return $appointment && $appointment->payments()->whereIn('status', ['pending', 'paid'])->exists();
    }
}
