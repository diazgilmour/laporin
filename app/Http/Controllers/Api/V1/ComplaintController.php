<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintRequest;
use App\Http\Requests\UpdateComplaintStatusRequest;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Models\ComplaintLog;
use App\Services\ComplaintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ComplaintController extends Controller
{
    public function __construct(
        protected ComplaintService $complaintService
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Complaint::class);

        $query = Complaint::with(['user', 'facility'])
            ->orderByRaw("CASE WHEN priority = 'high' THEN 0 ELSE 1 END")
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return ComplaintResource::collection($query->get());
    }

    public function myComplaints(Request $request)
    {
        $complaints = Complaint::with(['user', 'facility', 'logs.actor'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return ComplaintResource::collection($complaints);
    }

    public function store(StoreComplaintRequest $request)
    {
        if ($request->filled('client_ref')) {
            $existing = Complaint::with(['user', 'facility', 'logs.actor'])
                ->where('user_id', $request->user()->id)
                ->where('client_ref', $request->input('client_ref'))
                ->first();

            if ($existing) {
                return (new ComplaintResource($existing))
                    ->additional(['message' => 'Pengajuan sudah tercatat'])
                    ->response()
                    ->setStatusCode(200);
            }
        }

        $complaint = $this->complaintService->createComplaint(
            $request->user(),
            $request->validated(),
            $request->file('photo')
        );

        return (new ComplaintResource($complaint))
            ->additional(['message' => 'Pengaduan berhasil dibuat'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Complaint $complaint)
    {
        Gate::authorize('view', $complaint);

        $complaint->load(['user', 'facility', 'logs.actor']);

        return new ComplaintResource($complaint);
    }

    public function updateStatus(UpdateComplaintStatusRequest $request, Complaint $complaint)
    {
        Gate::authorize('updateStatus', $complaint);

        $updated = $this->complaintService->updateStatus(
            $complaint,
            $request->user(),
            $request->validated('status'),
            $request->validated('notes')
        );

        return (new ComplaintResource($updated))
            ->additional(['message' => 'Status pengaduan berhasil diperbarui']);
    }

    public function resetAll(Request $request): JsonResponse
    {
        if (! in_array($request->user()->role, ['petugas_sarpras', 'kabag_sarpras'], true)) {
            return response()->json([
                'message' => 'Akses ditolak. Khusus Petugas atau Kepala Bagian Sarpras.',
            ], 403);
        }

        Storage::disk('public')->deleteDirectory('complaints');
        Storage::disk('public')->makeDirectory('complaints');

        Schema::disableForeignKeyConstraints();

        try {
            ComplaintLog::truncate();
            Complaint::truncate();
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return response()->json([
            'message' => 'Seluruh tiket pengaduan berhasil direset ke 0.',
        ], 200);
    }
}