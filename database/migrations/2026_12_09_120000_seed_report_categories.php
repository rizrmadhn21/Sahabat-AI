<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Add standard incident categories while preserving existing data. */
    public function up(): void
    {
        if (!Schema::hasTable('report_categories')) {
            return;
        }

        $categories = [
            ['VERBAL', 'Ucapan menyakitkan atau mengejek', 'Ejekan, hinaan, panggilan yang menyakiti, atau ancaman melalui ucapan.'],
            ['SOCIAL', 'Dikucilkan atau dipermalukan', 'Pengucilan yang berulang, penyebaran rumor, atau mempermalukan seseorang.'],
            ['PHYSICAL', 'Ancaman atau kekerasan fisik', 'Tindakan atau ancaman yang mengganggu keselamatan fisik.'],
            ['DIGITAL', 'Perundungan di ruang digital', 'Pesan, unggahan, atau tindakan berulang yang menyakiti melalui media digital.'],
            ['UNSURE', 'Belum yakin, ingin bertanya', 'Kejadian yang perlu dibantu untuk dipahami lebih lanjut.'],
        ];

        foreach ($categories as [$code, $name, $description]) {
            if (!DB::table('report_categories')->where('category_code', $code)->exists()) {
                DB::table('report_categories')->insert([
                    'category_code' => $code,
                    'category_name' => $name,
                    'description' => $description,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep categories so existing reports and references remain valid.
    }
};
