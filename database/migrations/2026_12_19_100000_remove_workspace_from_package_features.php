<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kuota "workspace" tidak lagi ditampilkan di pricing (landing, /daftar, billing):
 * hapus baris fiturnya ("1 workspace", "Workspace unlimited", dst.). Kolom
 * packages.max_workspaces dibiarkan, hanya tidak ditampilkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('package_features')->whereRaw('LOWER(label) LIKE ?', ['%workspace%'])->delete();
    }

    public function down(): void
    {
        // Tidak dikembalikan: label fitur bisa diisi ulang dari menu Paket di superadmin.
    }
};
