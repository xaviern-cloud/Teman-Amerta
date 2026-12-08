<?php

namespace Tests\Feature\Admin;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RefundRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_refund_actor_migration_remediates_orphan_ids_preserves_valid_and_null_and_enforces_fk(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-mig@example.test');
        $customer = $this->createUser('CUSTOMER', 'cust-mig@example.test');

        $migration = require database_path('migrations/2026_11_30_180000_add_refund_actor_fk_to_pesanan_table.php');
        $migration->down();

        $validOrder = Pesanan::create([
            'kode_pesanan' => 'ORD-HIST-VALID',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => 'DIBATALKAN',
            'status_refund' => 'SUDAH DIKEMBALIKAN',
            'nominal_refund' => 50000,
            'referensi_refund' => 'TRF-HIST-1',
            'refund_dicatat_pada' => now(),
            'refund_dicatat_oleh' => $admin->id_pengguna,
            'id_pengguna' => $customer->id_pengguna,
        ]);
        $nullOrder = Pesanan::create([
            'kode_pesanan' => 'ORD-HIST-NULL',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => 'DIBATALKAN',
            'status_refund' => 'PERLU DITINJAU',
            'refund_dicatat_oleh' => null,
            'id_pengguna' => $customer->id_pengguna,
        ]);
        $orphanOrder = Pesanan::create([
            'kode_pesanan' => 'ORD-HIST-ORPHAN',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => 'DIBATALKAN',
            'status_refund' => 'SUDAH DIKEMBALIKAN',
            'nominal_refund' => 50000,
            'referensi_refund' => 'TRF-HIST-ORPHAN',
            'refund_dicatat_pada' => now(),
            'refund_dicatat_oleh' => 999999,
            'id_pengguna' => $customer->id_pengguna,
        ]);

        $migration->up();

        $this->assertSame($admin->id_pengguna, (int) $validOrder->fresh()->refund_dicatat_oleh);
        $this->assertNull($nullOrder->fresh()->refund_dicatat_oleh);
        $this->assertNull($orphanOrder->fresh()->refund_dicatat_oleh);

        $this->expectException(QueryException::class);
        Pesanan::create([
            'kode_pesanan' => 'ORD-FK-INVALID',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => 'DIBATALKAN',
            'status_refund' => 'SUDAH DIKEMBALIKAN',
            'refund_dicatat_oleh' => 888888,
            'id_pengguna' => $customer->id_pengguna,
        ]);
    }

    public function test_record_refund_enforces_verified_amount_and_records_actor_and_timestamp(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-c05@example.test');
        $customer = $this->createUser('CUSTOMER', 'cust-c05@example.test');

        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C05-PAID',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Stok habis',
            'status_refund' => 'PERLU DITINJAU',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'bukti_pembayaran' => 'bukti/paid.jpg',
            'status' => 'TERVERIFIKASI',
            'diunggah_pada' => now(),
            'diverifikasi_pada' => now(),
        ]);

        // Nominal berbeda dari pembayaran terverifikasi ditolak.
        $mismatch = $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'konfirmasi_dana',
                'nominal_refund' => '45000.00',
            ]);
        $mismatch->assertRedirect(route('admin.pesanan.show', $order));
        $mismatch->assertSessionHasErrors(['nominal_refund']);

        // Dana tidak masuk pada pesanan dengan pembayaran terverifikasi ditolak.
        $denyNoFunds = $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'dana_tidak_masuk',
                'referensi_refund' => 'Tidak masuk',
            ]);
        $denyNoFunds->assertSessionHasErrors(['nominal_refund']);

        // Konfirmasi dana sesuai pembayaran terverifikasi berhasil.
        $confirm = $this->actingAs($admin)->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'konfirmasi_dana',
            'nominal_refund' => '50000.00',
        ]);
        $confirm->assertRedirect(route('admin.pesanan.show', $order));
        $confirm->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('MENUNGGU PENGEMBALIAN', $order->status_refund);
        $this->assertSame('50000.00', number_format((float) $order->nominal_refund, 2, '.', ''));
        $this->assertNull($order->referensi_refund);
        $this->assertSame($admin->id_pengguna, (int) $order->refund_dicatat_oleh);
        $this->assertNotNull($order->refund_dicatat_pada);
        $this->assertSame($admin->id_pengguna, (int) $order->refundDicatatOleh->id_pengguna);

        // Selesaikan pengembalian dana dengan referensi.
        $complete = $this->actingAs($admin)->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'sudah_dikembalikan',
            'referensi_refund' => '  REF-BCA-20261130  ',
        ]);
        $complete->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $this->assertSame('SUDAH DIKEMBALIKAN', $order->status_refund);
        $this->assertSame('REF-BCA-20261130', $order->referensi_refund);
        $this->assertSame('50000.00', number_format((float) $order->nominal_refund, 2, '.', ''));
        $this->assertSame($admin->id_pengguna, (int) $order->refund_dicatat_oleh);

        // Pengiriman ulang setelah SUDAH DIKEMBALIKAN ditolak.
        $duplicate = $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'sudah_dikembalikan',
                'referensi_refund' => 'REF-GANDA',
            ]);
        $duplicate->assertSessionHasErrors(['tindakan']);
    }

    public function test_record_refund_for_unverified_canceled_order_guards_excess_amount_and_supports_dana_tidak_masuk(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-unv@example.test');
        $customer = $this->createUser('CUSTOMER', 'cust-unv@example.test');

        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C05-UNVERIFIED',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 30000,
            'status' => 'DIBATALKAN',
            'alasan_batal' => 'Batal sebelum verifikasi',
            'status_refund' => 'PERLU DITINJAU',
            'id_pengguna' => $customer->id_pengguna,
        ]);

        // Nominal melebihi total pesanan ditolak.
        $excess = $this->actingAs($admin)
            ->from(route('admin.pesanan.show', $order))
            ->patch(route('admin.pesanan.refund', $order), [
                'tindakan' => 'konfirmasi_dana',
                'nominal_refund' => '35000.00',
            ]);
        $excess->assertSessionHasErrors(['nominal_refund']);

        // Dana tidak masuk mencatat referensi, pelaku, waktu, dan menjaga nominal_refund null.
        $noFunds = $this->actingAs($admin)->patch(route('admin.pesanan.refund', $order), [
            'tindakan' => 'dana_tidak_masuk',
            'referensi_refund' => 'Mutasi rekening tidak ditemukan',
        ]);
        $noFunds->assertRedirect(route('admin.pesanan.show', $order));

        $order->refresh();
        $this->assertSame('DANA TIDAK MASUK', $order->status_refund);
        $this->assertNull($order->nominal_refund);
        $this->assertSame('Mutasi rekening tidak ditemukan', $order->referensi_refund);
        $this->assertSame($admin->id_pengguna, (int) $order->refund_dicatat_oleh);
        $this->assertNotNull($order->refund_dicatat_pada);
    }

    private function createUser(string $role, string $email): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pengguna ' . $role,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'no_hp' => '081234567890',
            'peran' => $role,
        ]);
    }
}
