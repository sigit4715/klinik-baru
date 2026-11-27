<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\PharmacySale;
use App\Models\Purchase;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Dashboard Farmasi with tabs:
 * - Resep Klinik: prescriptions written by the clinic's doctors (editable by the pharmacy with a note)
 * - Resep Luar: prescriptions from outside doctors/facilities, sold at the pharmacy
 * - Penjualan Obat Generik: over-the-counter sales
 * - Stok & Kedaluwarsa
 */
class PharmacyDashboardController extends Controller
{
    public const TABS = ['clinic', 'external', 'generic', 'stock'];

    public function index(Request $request)
    {
        $request->validate(['date' => 'nullable|date', 'tab' => 'nullable|in:' . implode(',', self::TABS)]);

        $tab = $request->get('tab', 'clinic');
        $date = Carbon::parse($request->get('date', today()->toDateString()))->startOfDay();

        // Clinic prescriptions of the day, with the visit's payment status (edits are locked once billed)
        $clinicRecords = MedicalRecord::with(['patient', 'doctor', 'appointment.payments', 'prescriptionChanges.user'])
            ->whereDate('created_at', $date)
            ->latest()
            ->get()
            ->filter(fn ($r) => ! empty($r->prescriptions))
            ->values();

        $sales = PharmacySale::with(['payment.cashier', 'creator'])
            ->whereDate('created_at', $date)
            ->latest('id')
            ->get();
        $externalSales = $sales->where('type', 'external')->values();
        $genericSales = $sales->where('type', 'generic')->values();
        $salesTotal = $sales->sum(fn ($s) => in_array($s->payment?->status, ['paid', 'refunded'], true)
            ? (float) $s->payment->total - (float) $s->payment->refunded_amount
            : 0);

        $days = Medicine::expiryWarningDays();
        $active = fn () => Medicine::where('status', 'active');
        $lowStock = $active()->lowStock()->orderBy('stock')->get();
        $expired = $active()->whereNotNull('expired_date')->whereDate('expired_date', '<', today())->where('stock', '>', 0)->orderBy('expired_date')->get();
        $expiring = $active()->whereNotNull('expired_date')->whereDate('expired_date', '>=', today())
            ->whereDate('expired_date', '<=', today()->addDays($days))->where('stock', '>', 0)->orderBy('expired_date')->get();
        $stockValue = (float) Medicine::where('stock', '>', 0)->selectRaw('SUM(stock * buy_price) as v')->value('v');

        $topOut = StockMovement::with('medicine')->whereIn('type', ['out', 'sale'])->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('medicine_id, -SUM(quantity) as qty')->groupBy('medicine_id')->orderByDesc('qty')->limit(10)->get();
        $recentPurchases = Purchase::with('supplier')->latest('id')->limit(5)->get();

        $title = 'Dashboard Farmasi';
        $description = 'Resep klinik, resep luar, penjualan obat dan stok';

        return view('pages.clinic.pharmacy.dashboard', compact(
            'title', 'description', 'tab', 'date',
            'clinicRecords', 'externalSales', 'genericSales', 'salesTotal',
            'days', 'lowStock', 'expired', 'expiring', 'stockValue', 'topOut', 'recentPurchases'
        ));
    }
}
