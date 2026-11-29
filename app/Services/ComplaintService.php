<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintLog;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ComplaintService
{
    public function createComplaint(User $user, array $data, UploadedFile$photo): Complaint
    {
        return DB::transaction(function () use ($user, $data,$photo) {
            $facility = Facility::findOrFail($data['facility_id']);

            $criticalCategories = ['listrik', 'air', 'jaringan', 'keamanan'];
            $priority = ($facility->is_vital || in_array(strtolower($data['category']),$criticalCategories, true))
                ? 'high'
                : 'normal';

            $photoPath = $photo->store('complaints', 'public');$ticketCode = 'LPR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

            $complaint = Complaint::create([
                'ticket_code' => $ticketCode,
                'user_id'     => $user->id,
                'client_ref'  => $data['client_ref'] ?? null,
                'facility_id' => $facility->id,
                'category'    => $data['category'],
                'title'       => $data['title'],
                'description' => $data['description'],
                'photo_path'  => $photoPath,
                'priority'    => $priority,
                'status'      => 'Menunggu',
            ]);

            ComplaintLog::create([
                'complaint_id' => $complaint->id,
                'actor_id'     => $user->id,
                'status'       => 'Menunggu',
                'notes'        => 'Pengaduan baru dibuat oleh pelapor.',
            ]);

            return $complaint->load(['user', 'facility', 'logs.actor']);
        });
    }

    public function updateStatus(Complaint $complaint, User $actor, string$status, ?string $notes = null): Complaint
    {
        if (in_array($complaint->status, ['Selesai', 'Ditolak'], true)) {
            throw new ConflictHttpException('Tiket sudah berstatus final dan tidak dapat diubah lagi.');
        }

        return DB::transaction(function () use ($complaint, $actor,$status, $notes) {
            $complaint->update(['status' =>$status]);

            ComplaintLog::create([
                'complaint_id' => $complaint->id,
                'actor_id'     => $actor->id,
                'status'       => $status,
                'notes'        => $notes ?? "Status diperbarui menjadi {$status}.",
            ]);

            return $complaint->load(['user', 'facility', 'logs.actor']);
        });
    }
}