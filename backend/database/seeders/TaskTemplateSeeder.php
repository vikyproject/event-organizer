<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TaskTemplate;

class TaskTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            // ACARA
            ['title' => 'Menyusun Rundown Acara', 'category' => 'acara', 'difficulty' => 'sulit', 'points' => 30, 'description' => 'Membuat susunan acara lengkap dari awal hingga akhir'],
            ['title' => 'Briefing MC & Pengisi Acara', 'category' => 'acara', 'difficulty' => 'sedang', 'points' => 20, 'description' => 'Koordinasi dengan MC dan pengisi acara sebelum hari-H'],
            ['title' => 'Gladi Resik / Technical Meeting', 'category' => 'acara', 'difficulty' => 'sulit', 'points' => 25, 'description' => 'Memimpin sesi gladi resik sebelum acara berlangsung'],
            ['title' => 'Dokumentasi Jalannya Acara', 'category' => 'acara', 'difficulty' => 'mudah', 'points' => 10, 'description' => 'Mencatat dan melaporkan progres acara secara realtime'],

            // PERLENGKAPAN
            ['title' => 'Cek & Siapkan Peralatan Sound System', 'category' => 'perlengkapan', 'difficulty' => 'sedang', 'points' => 20, 'description' => 'Memastikan sound system berfungsi dengan baik'],
            ['title' => 'Setting Venue & Dekorasi', 'category' => 'perlengkapan', 'difficulty' => 'sulit', 'points' => 30, 'description' => 'Mengatur tata letak venue sesuai konsep acara'],
            ['title' => 'Inventarisasi Barang Pinjaman', 'category' => 'perlengkapan', 'difficulty' => 'mudah', 'points' => 10, 'description' => 'Mencatat barang yang dipinjam dan harus dikembalikan'],
            ['title' => 'Bongkar Pasang Venue', 'category' => 'perlengkapan', 'difficulty' => 'sedang', 'points' => 15, 'description' => 'Setup dan pembongkaran venue sebelum/sesudah acara'],

            // KONSUMSI
            ['title' => 'Pemesanan Catering', 'category' => 'konsumsi', 'difficulty' => 'mudah', 'points' => 10, 'description' => 'Menghubungi dan booking vendor catering'],
            ['title' => 'Distribusi Konsumsi ke Panitia & Peserta', 'category' => 'konsumsi', 'difficulty' => 'sedang', 'points' => 15, 'description' => 'Mengatur pembagian konsumsi tepat waktu'],

            // PUBLIKASI & DOKUMENTASI
            ['title' => 'Desain Poster & Banner', 'category' => 'publikasi', 'difficulty' => 'sulit', 'points' => 25, 'description' => 'Membuat materi visual promosi event'],
            ['title' => 'Posting Konten Media Sosial', 'category' => 'publikasi', 'difficulty' => 'mudah', 'points' => 10, 'description' => 'Mengelola konten media sosial sebelum/saat event'],
            ['title' => 'Liputan & Foto/Video Event', 'category' => 'publikasi', 'difficulty' => 'sedang', 'points' => 20, 'description' => 'Dokumentasi foto dan video selama event'],
            ['title' => 'Editing Video Recap', 'category' => 'publikasi', 'difficulty' => 'sulit', 'points' => 30, 'description' => 'Mengedit video highlight setelah event selesai'],

            // HUMAS
            ['title' => 'Koordinasi dengan Pembicara/Tamu', 'category' => 'humas', 'difficulty' => 'sedang', 'points' => 20, 'description' => 'Menghubungi dan mengatur kebutuhan tamu undangan'],
            ['title' => 'Penyambutan Tamu VIP', 'category' => 'humas', 'difficulty' => 'sedang', 'points' => 15, 'description' => 'Menyambut dan mendampingi tamu penting saat acara'],

            // KEAMANAN
            ['title' => 'Koordinasi Keamanan & Ketertiban', 'category' => 'keamanan', 'difficulty' => 'sedang', 'points' => 20, 'description' => 'Mengatur alur masuk dan keamanan selama acara'],
            ['title' => 'Pengawasan Jalur Evakuasi', 'category' => 'keamanan', 'difficulty' => 'sulit', 'points' => 25, 'description' => 'Memastikan jalur evakuasi aman dan tidak terhalang'],

            // SPONSORSHIP
            ['title' => 'Follow Up Sponsor', 'category' => 'sponsorship', 'difficulty' => 'sedang', 'points' => 20, 'description' => 'Menghubungi calon sponsor untuk kerjasama'],
            ['title' => 'Pembuatan Proposal Sponsorship', 'category' => 'sponsorship', 'difficulty' => 'sulit', 'points' => 30, 'description' => 'Menyusun proposal penawaran sponsor'],

            // KEUANGAN
            ['title' => 'Rekap Pemasukan & Pengeluaran', 'category' => 'keuangan', 'difficulty' => 'sedang', 'points' => 20, 'description' => 'Mencatat seluruh transaksi keuangan event'],
            ['title' => 'Penyusunan LPJ Keuangan', 'category' => 'keuangan', 'difficulty' => 'sangat_sulit', 'points' => 40, 'description' => 'Membuat laporan pertanggungjawaban keuangan lengkap'],

            // KESEKRETARIATAN
            ['title' => 'Pembuatan Surat Resmi', 'category' => 'kesekretariatan', 'difficulty' => 'mudah', 'points' => 10, 'description' => 'Membuat surat undangan, izin, atau tugas'],
            ['title' => 'Pengarsipan Dokumen Event', 'category' => 'kesekretariatan', 'difficulty' => 'mudah', 'points' => 10, 'description' => 'Menyimpan dan mengorganisir dokumen-dokumen event'],
        ];

        foreach ($templates as $t) {
            TaskTemplate::create([
                'title'       => $t['title'],
                'description' => $t['description'],
                'category'    => $t['category'],
                'difficulty'  => $t['difficulty'],
                'points'      => $t['points'],
                'is_active'   => true,
            ]);
        }

        echo "✅ " . count($templates) . " task template berhasil dibuat!\n";
    }
}