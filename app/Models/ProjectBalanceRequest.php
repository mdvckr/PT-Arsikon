<?php

namespace App\Models;

use App\Services\DocumentNumberService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectBalanceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_number',
        'request_date',
        'project_id',
        'requested_by',
        'amount',
        'purpose',
        'urgency',
        'status',
        'approved_by',
        'approved_at',
        'reference_number',
        'transfer_proof_path',
        'transfer_proof_uploaded_at',
        'transfer_proof_uploaded_by',
        'payment_id',
        'rejection_reason',
        'signer_requester',
        'signer_site_manager',
        'signer_approver',
    ];

    protected $casts = [
        'amount'                     => 'decimal:2',
        'request_date'               => 'date',
        'approved_at'                => 'datetime',
        'transfer_proof_uploaded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (empty($model->request_number)) {
                $model->request_number = DocumentNumberService::generate('PKL');
            }
            if (empty($model->request_date)) {
                $model->request_date = now()->toDateString();
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function transferProofUploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transfer_proof_uploaded_by');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function getHasTransferProofAttribute(): bool
    {
        return !empty($this->resolved_transfer_proof_path);
    }

    public function getResolvedTransferProofPathAttribute(): ?string
    {
        if (!empty($this->transfer_proof_path)) {
            return $this->transfer_proof_path;
        }
        if (!empty($this->payment?->proof_file)) {
            return $this->payment->proof_file;
        }
        if (!empty($this->reference_number)) {
            return Payment::where('project_id', $this->project_id)
                ->where('reference_number', $this->reference_number)
                ->whereNotNull('proof_file')
                ->value('proof_file');
        }
        return null;
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProjectBalanceRequestItem::class, 'project_balance_request_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'approved' => 'Disetujui PO Pusat',
            'rejected' => 'Ditolak PO Pusat',
            default    => 'Menunggu Persetujuan PO Pusat',
        };
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match($this->status) {
            'approved' => 'success',
            'rejected' => 'danger',
            default    => 'warning',
        };
    }

    public function getUrgencyLabelAttribute(): string
    {
        return match($this->urgency) {
            'urgent' => 'Mendesak (Segera)',
            default  => 'Normal',
        };
    }

    public function getUrgencyBadgeColorAttribute(): string
    {
        return match($this->urgency) {
            'urgent' => 'danger',
            default  => 'info',
        };
    }

    /**
     * Nama akun PO Pusat untuk tanda tangan persetujuan (otomatis mengikuti akun aktif atau fallback 'Pengadaan')
     */
    public function getApproverDisplayNameAttribute(): string
    {
        if ($this->approver && !empty($this->approver->name)) {
            return $this->approver->name;
        }

        if (!empty($this->signer_approver) && $this->signer_approver !== 'Admin Pengadaan Pusat') {
            return $this->signer_approver;
        }

        $poPusatUser = User::where('email', 'admin.pengadaan@arsikon.co.id')
            ->orWhereHas('roles', function ($q) {
                $q->whereIn('name', ['Admin Pengadaan', 'Admin Pengadaan']);
            })
            ->first();

        if ($poPusatUser && !empty($poPusatUser->name)) {
            return $poPusatUser->name;
        }

        return 'Pengadaan';
    }
}
