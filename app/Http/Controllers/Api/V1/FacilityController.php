<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Facility::select(['id', 'code', 'name', 'is_vital'])->get()
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! in_array($request->user()->role, ['petugas_sarpras', 'kabag_sarpras'], true)) {
            return response()->json([
                'message' => 'Akses ditolak. Khusus Petugas atau Kepala Bagian Sarpras.',
            ], 403);
        }

        $validated = $request->validate([
            'code'     => ['required', 'string', 'max:20', 'unique:facilities,code'],
            'name'     => ['required', 'string', 'max:100', 'unique:facilities,name'],
            'is_vital' => ['sometimes', 'boolean'],
        ]);

        $facility = Facility::create([
            'code'     => $validated['code'],
            'name'     => $validated['name'],
            'is_vital' => $validated['is_vital'] ?? false,
        ]);

        return response()->json([
            'message' => 'Fasilitas berhasil ditambahkan',
            'data'    => $facility->only(['id', 'code', 'name', 'is_vital']),
        ], 201);
    }
}