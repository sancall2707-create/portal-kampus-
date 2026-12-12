<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrivateMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_id',
        'recipient_id',
        'batch_code',
        'subject',
        'body',
        'edited_at',
        'category',
        'is_confidential',
        'read_at',
        'task_status',
        'accepted_at',
        'started_at',
        'completed_at',
        'deleted_by_sender_at',
        'deleted_by_recipient_at',
    ];

    protected function casts(): array
    {
        return [
            'is_confidential' => 'boolean',
            'read_at' => 'datetime',
            'edited_at' => 'datetime',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'deleted_by_sender_at' => 'datetime',
            'deleted_by_recipient_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isTask(): bool
    {
        return $this->category === 'instruksi';
    }

    public const TASK_FLOW = [
        null          => 'accepted',
        'accepted'    => 'in_progress',
        'in_progress' => 'done',
    ];

    public const TASK_LABELS = [
        'accepted'    => 'Tugas Diterima',
        'in_progress' => 'Sedang Dikerjakan',
        'done'        => 'Tugas Selesai',
    ];

    public function taskLabel(): string
    {
        return self::TASK_LABELS[$this->task_status] ?? 'Belum Direspons';
    }
}
