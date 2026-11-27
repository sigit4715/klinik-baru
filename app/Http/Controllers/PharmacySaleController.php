<?php

namespace App\Http\Controllers;

use App\Models\ClinicSetting;
use App\Models\Medicine;
use App\Models\Payment;
use App\Models\PharmacySale;
use App\Services\PrescriptionService;
use App\Support\Qty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Resep luar and penjualan obat generik, paid at the pharmacy.
 * Lines: |Nama obat|Nilai|Satuan|Aturan pakai|Harga|. Harga is per unit, filled from the sell price
 * and editable. The sale is stored as a Payment (no visit) so receipts, refunds and revenue reports apply.
 */
class PharmacySaleController extends Controller
{
    public const PAYMENT_METHODS = ['cash' => 'Tunai', 'debit' => 'Debit', 'credit' => 'Kredit', 'transfer' => 'Transfer'];

    public function create($language, string $type)
    {
        $medicines = Medicine::where('status', 'active')
            ->where('stock', '>', 0)
            ->where(fn ($q) => $q->whereNull('expired_date')->orWhereDate('expired_date', '>=', today()))
            ->orderBy('name')
            ->get();

        $title = PharmacySale::TYPES[$type];
        $description = $type === 'external' ? 'Pasien membawa resep dari dokter/faskes luar' : 'Penjualan obat langsung tanpa resep';
        $methods = self::PAYMENT_METHODS;

        return view('pages.clinic.pharmacy.sale-form', compact('title', 'description', 'type', 'medicines', 'methods'));
    }

    public function store(Request $request, $language, string $type)
    {
        $external = $type === 'external';
        $validator = Validator::make($request->all(), [
            'buyer_name' => [$external ? 'required' : 'nullable', 'string', 'max:255'],
            'buyer_phone' => 'nullable|string|max:30',
            'prescriber_name' => [$external ? 'required' : 'nullable', 'string', 'max:255'],
            'prescriber_facility' => 'nullable|string|max:255',
            'prescription_number' => 'nullable|string|max:100',
            'prescription_date' => 'nullable|date|before_or_equal:today',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:50',
            'items.*.medicine_id' => ['nullable', 'integer', Rule::exists('medicines', 'id')],
            'items.*.qty' => 'nullable|string|max:20',
            'items.*.unit' => 'nullable|string|max:30',
            'items.*.dosage' => 'nullable|string|max:255',
            'items.*.price' => 'nullable|numeric|min:0|max:100000000',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => ['required', Rule::in(array_keys(self::PAYMENT_METHODS))],
            'cash_received' => 'nullable|numeric|min:0',
        ], [
            'buyer_name.required' => 'Nama pasien wajib diisi.',
            'prescriber_name.required' => 'Nama dokter peresep wajib diisi.',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $sale = DB::transaction(function () use ($request, $type) {
                $lines = $this->lines($request->input('items', []));

                $subtotal = round(array_sum(array_column($lines, 'subtotal')), 2);
                $discount = round((float) $request->input('discount', 0), 2);
                if ($discount > $subtotal) {
                    throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
                }
                $total = round($subtotal - $discount, 2);

                if ($request->payment_method === 'cash') {
                    $cashReceived = round((float) $request->input('cash_received', 0), 2);
                    if ($cashReceived < $total) {
                        throw ValidationException::withMessages(['cash_received' => 'Uang yang diterima kurang dari total pembayaran.']);
                    }
                } else {
                    $cashReceived = $total;
                }

                $sale = new PharmacySale($request->only(
                    'buyer_name', 'buyer_phone', 'prescriber_name', 'prescriber_facility', 'prescription_number', 'prescription_date', 'notes'
                ));
                $sale->type = $type;
                if ($type === 'generic') {
                    $sale->prescriber_name = $sale->prescriber_facility = $sale->prescription_number = null;
                    $sale->prescription_date = null;
                }
                $sale->created_by = $request->user()->id;
                $sale->save();

                $payment = new Payment([
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'tax' => 0,
                    'total' => $total,
                    'cash_received' => $cashReceived,
                    'change_amount' => round($cashReceived - $total, 2),
                    'payment_method' => $request->payment_method,
                    'status' => 'paid',
                    'items' => $lines,
                ]);
                $payment->pharmacy_sale_id = $sale->id;
                $payment->cashier_id = $request->user()->id;
                $payment->saveWithUniqueInvoiceNumber();

                $note = $sale->typeLabel() . " {$payment->invoice_number}" . ($sale->buyer_name ? " - {$sale->buyer_name}" : '');
                foreach ($lines as $line) {
                    Medicine::moveStock($line['id'], -$line['qty'], 'sale', $sale, $note);
                }

                return $sale;
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('clinic.pharmacy.sales.show', [app()->getLocale(), $sale->id])
            ->with('success', $sale->typeLabel() . ' tersimpan dan lunas.');
    }

    public function show($language, $id)
    {
        $sale = PharmacySale::with(['payment.cashier', 'payment.refunds.user', 'creator'])->findOrFail($id);
        $title = $sale->typeLabel() . ' ' . $sale->payment?->invoice_number;
        $description = 'Detail transaksi farmasi';

        return view('pages.clinic.pharmacy.sale-show', compact('title', 'description', 'sale'));
    }

    /** Receipt/invoice using the cashier's print template */
    public function print(Request $request, $language, $id)
    {
        $sale = PharmacySale::with('payment')->findOrFail($id);
        $payment = Payment::with(['cashier', 'refunds', 'pharmacySale'])->findOrFail($sale->payment?->id);
        $clinicSettings = ClinicSetting::getAllSettings();

        $paper = $request->query('paper');
        if (! in_array($paper, ['58', '80', 'a4'], true)) {
            $paper = $clinicSettings['receipt_paper'] ?? '80';
        }
        $showItems = true;
        $showDoctor = true;

        return view('pages.clinic.payments.print', compact('payment', 'clinicSettings', 'paper', 'showItems', 'showDoctor'));
    }

    /**
     * Validate item lines against the database: medicine sellable, enough stock for the total
     * per medicine, decimal qty > 0. Prices default to the current sell price.
     */
    private function lines(array $items): array
    {
        $rows = array_values(array_filter($items, fn ($r) => ! empty($r['medicine_id'])));
        if (! $rows) {
            throw ValidationException::withMessages(['items' => 'Tambahkan minimal satu obat.']);
        }

        $medicines = Medicine::withTrashed()->whereIn('id', array_column($rows, 'medicine_id'))->lockForUpdate()->get()->keyBy('id');
        $lines = [];
        $perMedicine = [];
        foreach ($rows as $row) {
            $medicine = $medicines->get((int) $row['medicine_id']);
            $qty = Qty::parse($row['qty'] ?? null);
            if ($qty === null || $qty <= 0) {
                throw ValidationException::withMessages(['items' => "Nilai (jumlah) {$medicine->name} harus berupa angka lebih dari 0."]);
            }
            $price = isset($row['price']) && $row['price'] !== '' ? round((float) $row['price'], 2) : (float) $medicine->sell_price;
            $perMedicine[$medicine->id] = round(($perMedicine[$medicine->id] ?? 0) + $qty, 2);

            $lines[] = [
                'type' => 'medicine',
                'id' => $medicine->id,
                'name' => $medicine->name,
                'qty' => $qty,
                'unit' => trim((string) ($row['unit'] ?? '')) ?: $medicine->unit,
                'dosage' => trim((string) ($row['dosage'] ?? '')),
                'price' => $price,
                'subtotal' => round($qty * $price, 2),
            ];
        }

        foreach ($perMedicine as $medicineId => $qty) {
            PrescriptionService::assertSellable($medicines[$medicineId], $qty, 'items');
        }

        return $lines;
    }
}
