<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKamarMaintenanceRequest;
use App\Models\Kamar;
use App\Models\KamarMaintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class KamarMaintenanceController extends Controller
{
    public function index(Kamar $kamar): JsonResponse
    {
        $maintenances = $kamar->maintenances()->latest('id')->get();

        return response()->json([
            'message' => 'Daftar tiket perawatan berhasil diambil.',
            'data' => $maintenances,
        ], 200);
    }

    public function store(StoreKamarMaintenanceRequest $request, Kamar $kamar): JsonResponse
    {
        $activeCount = $kamar->maintenances()
            ->whereIn('status', ['Terbuka', 'Diproses'])
            ->count();

        if ($activeCount >= 2) {
            return response()->json([
                'message' => 'Kamar sudah mencapai batas maksimal 2 tiket perawatan aktif.',
                'errors' => [
                    'kamar_id' => ['Kamar sudah mencapai batas maksimal 2 tiket perawatan aktif.'],
                ],
            ], 422);
        }

        $maintenance = DB::transaction(function () use ($request, $kamar) {
            $ticket = $kamar->maintenances()->create([
                ...$request->validated(),
                'status' => 'Terbuka',
            ]);

            if ($kamar->status === 'Tersedia') {
                $kamar->update(['status' => 'Perbaikan']);
            }

            return $ticket;
        });

        return response()->json([
            'message' => 'Tiket perawatan berhasil dibuat.',
            'data' => $maintenance,
        ], 201);
    }

    public function resolve(KamarMaintenance $maintenance): JsonResponse
    {
        if ($maintenance->status === 'Selesai') {
            return response()->json([
                'message' => 'Tiket perawatan sudah berstatus Selesai.',
            ], 422);
        }

        DB::transaction(function () use ($maintenance) {
            $maintenance->update(['status' => 'Selesai']);

            $kamar = $maintenance->kamar;
            $hasRemainingActive = $kamar->maintenances()
                ->whereIn('status', ['Terbuka', 'Diproses'])
                ->exists();

            if (! $hasRemainingActive && $kamar->status === 'Perbaikan') {
                $kamar->update(['status' => 'Tersedia']);
            }
        });

        return response()->json([
            'message' => 'Tiket perawatan berhasil diselesaikan.',
            'data' => $maintenance->fresh(),
        ], 200);
    }
}
