<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modul farmasi:
 * - stok obat dan kartu stok memakai desimal (mis. 2,5 tablet untuk racikan)
 * - pharmacy_sales: resep luar & penjualan obat generik, dibayar di farmasi lewat tabel payments
 *   (payments.appointment_id / patient_id jadi nullable untuk transaksi tanpa kunjungan)
 * - prescription_changes: perubahan resep klinik oleh farmasi, dengan alasan dan notifikasi ke dokter
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->decimal('stock', 12, 2)->default(0)->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('quantity', 12, 2)->change();
            $table->decimal('stock_before', 12, 2)->change();
            $table->decimal('stock_after', 12, 2)->change();
        });

        if (! Schema::hasTable('pharmacy_sales')) {
            Schema::create('pharmacy_sales', function (Blueprint $table) {
                $table->id();
                // external = resep dari luar, generic = penjualan obat generik tanpa resep
                $table->string('type', 20);
                $table->string('buyer_name')->nullable();
                $table->string('buyer_phone', 30)->nullable();
                $table->string('prescriber_name')->nullable();
                $table->string('prescriber_facility')->nullable();
                $table->string('prescription_number', 100)->nullable();
                $table->date('prescription_date')->nullable();
                $table->string('notes', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['type', 'created_at']);
            });
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('appointment_id')->nullable()->change();
            $table->unsignedBigInteger('patient_id')->nullable()->change();
        });

        if (! Schema::hasColumn('payments', 'pharmacy_sale_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->foreignId('pharmacy_sale_id')->nullable()->after('patient_id')->constrained('pharmacy_sales')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('prescription_changes')) {
            Schema::create('prescription_changes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medical_record_id')->constrained('medical_records')->cascadeOnDelete();
                // Doctor to notify (the examining doctor of the record)
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 500);
                $table->json('before');
                $table->json('after');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['doctor_id', 'read_at']);
            });
        }

        $grants = [
            'pharmacist' => ['pharmacy.dashboard', 'pharmacy.prescriptions', 'pharmacy.sales'],
        ];
        foreach ($grants as $name => $add) {
            $role = DB::table('roles')->where('name', $name)->first();
            if (! $role) {
                continue;
            }
            $current = json_decode($role->permissions ?? '[]', true) ?: [];
            DB::table('roles')->where('id', $role->id)->update([
                'permissions' => json_encode(array_values(array_unique(array_merge($current, $add)))),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_changes');

        if (Schema::hasColumn('payments', 'pharmacy_sale_id')) {
            // Pharmacy sales have no visit; they cannot survive the NOT NULL columns below
            $saleIds = DB::table('payments')->whereNotNull('pharmacy_sale_id')->pluck('id');
            DB::table('payment_refunds')->whereIn('payment_id', $saleIds)->delete();
            DB::table('payments')->whereIn('id', $saleIds)->delete();
            Schema::table('payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('pharmacy_sale_id'));
        }
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('appointment_id')->nullable(false)->change();
            $table->unsignedBigInteger('patient_id')->nullable(false)->change();
        });

        Schema::dropIfExists('pharmacy_sales');

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->integer('quantity')->change();
            $table->integer('stock_before')->change();
            $table->integer('stock_after')->change();
        });
        Schema::table('medicines', function (Blueprint $table) {
            $table->integer('stock')->default(0)->change();
        });
    }
};
