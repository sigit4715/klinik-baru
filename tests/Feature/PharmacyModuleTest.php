<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\Payment;
use App\Models\PharmacySale;
use App\Models\PrescriptionChange;
use App\Models\User;
use App\Support\Qty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PharmacyModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $doctorUser;
    private int $doctorId;
    private Medicine $ctm;
    private Medicine $dexa;
    private Medicine $amox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctorId = DB::table('doctors')->insertGetId([
            'sip_number' => 'SIP-1', 'name' => 'dr. Budi', 'specialization' => 'Umum', 'phone' => '0800', 'email' => 'budi@x.test',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->admin = $this->user('admin@x.test', 'admin');
        $this->doctorUser = $this->user('dokter@x.test', 'doctor', $this->doctorId);

        $this->ctm = $this->medicine('CTM 4mg', 'Tablet', 100, 500);
        $this->dexa = $this->medicine('Dexamethasone 0,5mg', 'Tablet', 50, 300);
        $this->amox = $this->medicine('Amoxicillin 500mg', 'Tablet', 40, 1000);
    }

    private function user(string $email, string $role, ?int $doctorId = null): User
    {
        $user = new User(['name' => $email, 'email' => $email, 'password' => bcrypt('secret')]);
        $user->role = $role;
        $user->is_active = true;
        $user->doctor_id = $doctorId;
        $user->save();

        return $user;
    }

    private function medicine(string $name, string $unit, float $stock, float $price): Medicine
    {
        $m = new Medicine(['name' => $name, 'category' => 'Tablet', 'unit' => $unit, 'buy_price' => $price / 2, 'sell_price' => $price, 'min_stock' => 5, 'status' => 'active']);
        $m->code = Medicine::generateCode();
        $m->stock = 0;
        $m->save();
        Medicine::moveStock($m->id, $stock, 'initial', null, 'Stok awal');

        return $m->fresh();
    }

    private function appointment(): Appointment
    {
        $patientId = DB::table('patients')->insertGetId([
            'no_rm' => 'RM-' . uniqid(), 'name' => 'Siti', 'nik' => (string) random_int(1e15, 9e15), 'gender' => 'P', 'birth_date' => '2000-01-01',
            'birth_place' => 'Bdg', 'phone' => '0811', 'address' => 'Jl', 'emergency_contact' => 'A', 'emergency_phone' => '0812',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $id = DB::table('appointments')->insertGetId([
            'queue_number' => 'A001', 'patient_id' => $patientId, 'doctor_id' => $this->doctorId, 'appointment_date' => today(),
            'complaint' => 'Batuk', 'status' => 'ready', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return Appointment::findOrFail($id);
    }

    private function url(string $name, array $params = []): string
    {
        return route($name, array_merge(['en'], $params));
    }

    public function test_qty_parse_and_format(): void
    {
        $this->assertSame(0.25, Qty::parse('0,25'));
        $this->assertSame(0.7, Qty::parse('0.7'));
        $this->assertSame(600.0, Qty::parse('600'));
        $this->assertNull(Qty::parse('abc'));
        $this->assertSame('2,5', Qty::format(2.5));
        $this->assertSame('1.000', Qty::format(1000));
        $this->assertSame('1000', Qty::input(1000.0));
        $this->assertSame('0,25', Qty::format(0.25, 4));
    }

    public function test_doctor_saves_non_racikan_and_racikan_with_decimal_values(): void
    {
        $appointment = $this->appointment();

        $this->actingAs($this->doctorUser)->post($this->url('clinic.medical-records.store'), [
            'appointment_id' => $appointment->id,
            'diagnosis' => 'ISPA',
            'prescriptions' => [
                ['medicine_id' => $this->amox->id, 'qty' => '10', 'unit' => 'Tablet', 'dosage' => '3 x 1 (habiskan)'],
            ],
            'racikan' => [[
                'name' => 'Puyer Batuk Pilek', 'qty' => '10', 'unit' => 'Bungkus', 'dosage' => '3 x 1 bungkus', 'fee' => '2000',
                'components' => [
                    ['medicine_id' => $this->ctm->id, 'dose' => '1', 'dose_unit' => 'mg / gram', 'qty' => '2,5', 'unit' => 'Tablet'],
                    ['medicine_id' => $this->dexa->id, 'dose' => '0,25', 'dose_unit' => 'mg / gram', 'qty' => '5', 'unit' => 'Tablet'],
                ],
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $record = MedicalRecord::firstOrFail();
        $this->assertCount(2, $record->prescriptions);
        $this->assertSame(97.5, Medicine::find($this->ctm->id)->stock);
        $this->assertSame(45.0, Medicine::find($this->dexa->id)->stock);
        $this->assertSame(30.0, Medicine::find($this->amox->id)->stock);

        $racik = $record->getCompoundDetails()[0];
        $this->assertSame(0.25, $racik['components'][1]['dose']);
        $this->assertSame(2000 + 2.5 * 500 + 5 * 300.0, $racik['price']);

        $this->actingAs($this->admin)->get($this->url('clinic.medical-records.show', [$record->id]))
            ->assertOk()->assertSee('OBAT NON RACIKAN')->assertSee('OBAT RACIKAN')->assertSee('2,5 Tablet')->assertSee('0,25 mg / gram');
        $this->actingAs($this->admin)->get($this->url('clinic.medical-records.edit', [$record->id]))->assertOk()->assertSee('Obat Racikan');
        $this->actingAs($this->admin)->get($this->url('clinic.appointments.show', [$appointment->id]))->assertOk()->assertSee('Puyer Batuk Pilek');
        $this->actingAs($this->admin)->get($this->url('clinic.medical-records.print', [$record->id]))->assertOk()->assertSee('2,5 Tablet', false);
    }

    public function test_invalid_value_is_rejected_and_nothing_saved(): void
    {
        $appointment = $this->appointment();
        $this->actingAs($this->doctorUser)->post($this->url('clinic.medical-records.store'), [
            'appointment_id' => $appointment->id,
            'diagnosis' => 'ISPA',
            'prescriptions' => [['medicine_id' => $this->amox->id, 'qty' => 'sepuluh']],
        ])->assertSessionHasErrors('prescriptions');

        $this->assertSame(0, MedicalRecord::count());
        $this->assertSame(40.0, Medicine::find($this->amox->id)->stock);
    }

    public function test_pharmacy_edits_clinic_prescription_and_doctor_is_notified(): void
    {
        $appointment = $this->appointment();
        $this->actingAs($this->doctorUser)->post($this->url('clinic.medical-records.store'), [
            'appointment_id' => $appointment->id,
            'diagnosis' => 'ISPA',
            'prescriptions' => [['medicine_id' => $this->amox->id, 'qty' => '10', 'unit' => 'Tablet', 'dosage' => '3 x 1']],
        ])->assertSessionHasNoErrors();
        $record = MedicalRecord::firstOrFail();

        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.dashboard'))->assertOk()->assertSee('Data Resep dari Dokter')->assertSee('Amoxicillin');
        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.prescriptions.edit', [$record->id]))->assertOk()->assertSee('Catatan perubahan');

        // Reason is required
        $this->actingAs($this->admin)->put($this->url('clinic.pharmacy.prescriptions.update', [$record->id]), [
            'prescriptions' => [['medicine_id' => $this->amox->id, 'qty' => '6', 'unit' => 'Tablet', 'dosage' => '3 x 1']],
        ])->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->put($this->url('clinic.pharmacy.prescriptions.update', [$record->id]), [
            'prescriptions' => [['medicine_id' => $this->amox->id, 'qty' => '6', 'unit' => 'Tablet', 'dosage' => '3 x 1']],
            'racikan' => [['name' => 'Puyer', 'qty' => '5', 'unit' => 'Bungkus', 'components' => [['medicine_id' => $this->ctm->id, 'qty' => '1,5', 'unit' => 'Tablet']]]],
            'reason' => 'Stok amoxicillin terbatas, ditambah puyer CTM',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(34.0, Medicine::find($this->amox->id)->stock); // 40 - 10 + 4 returned
        $this->assertSame(98.5, Medicine::find($this->ctm->id)->stock);
        $change = PrescriptionChange::firstOrFail();
        $this->assertSame($this->doctorId, $change->doctor_id);
        $this->assertNull($change->read_at);

        // Doctor sees the bell notification, then reads it on the record page
        $this->actingAs($this->doctorUser)->get($this->url('clinic.dashboard'))->assertOk()->assertSee('Resep diubah farmasi');
        $this->actingAs($this->doctorUser)->get($this->url('clinic.medical-records.show', [$record->id]))
            ->assertOk()->assertSee('Stok amoxicillin terbatas');
        $this->assertNotNull($change->fresh()->read_at);

        // Once billed, the pharmacy can no longer change medicines
        $this->actingAs($this->admin)->get($this->url('clinic.payments.create', [$appointment->id]))->assertOk();
        DB::table('payments')->insert([
            'invoice_number' => 'INV-T', 'appointment_id' => $appointment->id, 'patient_id' => $appointment->patient_id,
            'subtotal' => 1, 'total' => 1, 'items' => '[]', 'status' => 'paid', 'payment_method' => 'cash', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->admin)->put($this->url('clinic.pharmacy.prescriptions.update', [$record->id]), [
            'prescriptions' => [['medicine_id' => $this->amox->id, 'qty' => '2']],
            'reason' => 'x',
        ])->assertSessionHasErrors('prescriptions');
    }

    public function test_external_prescription_sale_and_refund_restock(): void
    {
        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.sales.create', ['external']))->assertOk()->assertSee('Nama Dokter Peresep');

        // Doctor name is required for resep luar
        $this->actingAs($this->admin)->post($this->url('clinic.pharmacy.sales.store', ['external']), [
            'buyer_name' => 'Andi', 'payment_method' => 'cash', 'cash_received' => 100000,
            'items' => [['medicine_id' => $this->ctm->id, 'qty' => '0,5', 'unit' => 'Strip']],
        ])->assertSessionHasErrors('prescriber_name');

        $this->actingAs($this->admin)->post($this->url('clinic.pharmacy.sales.store', ['external']), [
            'buyer_name' => 'Andi', 'prescriber_name' => 'dr. Luar', 'prescriber_facility' => 'RS Sehat',
            'payment_method' => 'cash', 'cash_received' => 20000,
            'items' => [
                ['medicine_id' => $this->ctm->id, 'qty' => '2,5', 'unit' => 'Tablet', 'dosage' => '3 x 1', 'price' => ''],
                ['medicine_id' => $this->amox->id, 'qty' => '10', 'unit' => 'Tablet', 'dosage' => '3 x 1', 'price' => '900'],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $sale = PharmacySale::with('payment')->firstOrFail();
        $this->assertSame('external', $sale->type);
        $this->assertNull($sale->payment->appointment_id);
        $this->assertEquals(2.5 * 500 + 10 * 900, (float) $sale->payment->total);
        $this->assertSame(97.5, Medicine::find($this->ctm->id)->stock);
        $this->assertSame(30.0, Medicine::find($this->amox->id)->stock);

        // Revenue, lists and receipt include the sale
        $this->assertEquals(10250, Payment::revenueBetween(today()->startOfDay(), today()->endOfDay())['net']);
        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.sales.show', [$sale->id]))->assertOk()->assertSee('dr. Luar')->assertSee('2,5');
        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.sales.print', [$sale->id]))->assertOk()->assertSee('Andi');
        $this->actingAs($this->admin)->get($this->url('clinic.payments.index'))->assertOk()->assertSee('Andi');
        $this->actingAs($this->admin)->get($this->url('clinic.payments.show', [$sale->payment->id]))->assertOk();
        $this->actingAs($this->admin)->get($this->url('clinic.reports.daily'))->assertOk()->assertSee('Andi');
        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.dashboard', ['tab' => 'external']))->assertOk()->assertSee('RS Sehat');

        // Full refund with restock puts the decimal quantities back
        $this->actingAs($this->admin)->post($this->url('clinic.payments.refund', [$sale->payment->id]), [
            'amount' => 10250, 'reason' => 'Salah resep', 'refund_method' => 'cash', 'restock' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(100.0, Medicine::find($this->ctm->id)->stock);
        $this->assertSame(40.0, Medicine::find($this->amox->id)->stock);
    }

    public function test_generic_sale_checks_stock(): void
    {
        $this->actingAs($this->admin)->post($this->url('clinic.pharmacy.sales.store', ['generic']), [
            'payment_method' => 'transfer',
            'items' => [['medicine_id' => $this->dexa->id, 'qty' => '60', 'unit' => 'Tablet']],
        ])->assertSessionHasErrors('items');
        $this->assertSame(0, PharmacySale::count());

        $this->actingAs($this->admin)->post($this->url('clinic.pharmacy.sales.store', ['generic']), [
            'payment_method' => 'transfer',
            'items' => [['medicine_id' => $this->dexa->id, 'qty' => '0.5', 'unit' => 'Strip']],
        ])->assertSessionHasNoErrors();
        $this->assertSame(49.5, Medicine::find($this->dexa->id)->stock);
        $this->assertSame('Pembeli umum', Payment::firstOrFail()->customerName());

        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.dashboard', ['tab' => 'generic']))->assertOk()->assertSee('Pembeli umum');
        $this->actingAs($this->admin)->get($this->url('clinic.pharmacy.dashboard', ['tab' => 'stock']))->assertOk();
        $this->actingAs($this->admin)->get($this->url('clinic.medicines.stock-card', [$this->dexa->id]))->assertOk()->assertSee('penjualan farmasi');
    }
}
