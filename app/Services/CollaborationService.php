<?php

namespace App\Services;

use App\Models\Company;
use App\Models\University;
use App\Models\Collaboration;
use Illuminate\Database\Eloquent\Collection;

class CollaborationService
{
    /**
     * Gửi yêu cầu hợp tác.
     *
     * @param string $initiatedBy Bên gửi: 'company' hoặc 'university' (không phải tên vai trò).
     */
    public function sendRequest(Company $company, University $university, string $initiatedBy): Collaboration
    {
        // Check if a request already exists
        $existing = Collaboration::where('company_id', $company->id)
                                ->where('university_id', $university->id)
                                ->first();

        if ($existing) {
            if ($existing->status === 'approved') {
                throw new \Exception('Hai bên đã đang hợp tác với nhau rồi.');
            }
            if ($existing->status === 'pending') {
                throw new \Exception('Đã có yêu cầu hợp tác đang chờ xử lý.');
            }
            if ($existing->status === 'rejected') {
                if (!$existing->canBeResent()) {
                    $cooldownEnd = $existing->resendAvailableAt();
                    $daysLeft = (int) ceil(now()->diffInDays($cooldownEnd, false));
                    throw new \Exception("Yêu cầu đã bị từ chối. Bạn có thể gửi lại sau {$daysLeft} ngày nữa (sau {$cooldownEnd->vnFormat('d/m/Y')}).");
                }
                // Cooldown passed — reuse the record
                $existing->update(['status' => 'pending', 'initiated_by' => $initiatedBy]);
                return $existing;
            }
        }

        return Collaboration::create([
            'company_id' => $company->id,
            'university_id' => $university->id,
            'status' => 'pending',
            'initiated_by' => $initiatedBy,
        ]);
    }

    /**
     * Bên nhận chấp thuận yêu cầu hợp tác
     */
    public function approveRequest(Collaboration $collaboration): bool
    {
        if ($collaboration->status !== 'pending') {
            throw new \Exception('Yêu cầu này đã được xử lý trước đó.');
        }

        return $collaboration->update(['status' => 'approved']);
    }

    /**
     * Bên nhận từ chối yêu cầu hợp tác
     */
    public function rejectRequest(Collaboration $collaboration): bool
    {
        if ($collaboration->status !== 'pending') {
            throw new \Exception('Yêu cầu này đã được xử lý trước đó.');
        }

        return $collaboration->update(['status' => 'rejected']);
    }

    /**
     * Check if a Company and University are actively collaborating
     */
    public function isCollaborating(Company $company, University $university): bool
    {
        return Collaboration::where('company_id', $company->id)
                            ->where('university_id', $university->id)
                            ->where('status', 'approved')
                            ->exists();
    }

    /**
     * Get all approved universities for a company
     */
    public function getCollaboratingUniversities(Company $company): Collection
    {
        return University::whereHas('collaborations', function ($query) use ($company) {
            $query->where('company_id', $company->id)
                  ->where('status', 'approved');
        })->get();
    }
}
