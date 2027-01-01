<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table            = 'audit_log';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'entity_type',
        'entity_id',
        'action',
        'field_name',
        'old_value',
        'new_value',
        'occurred_at',
        'actor_user_id',
        'reason',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function record(
        string $entityType,
        int $entityId,
        string $action,
        ?string $fieldName = null,
        mixed $oldValue = null,
        mixed $newValue = null,
        ?int $actorUserId = null,
        ?string $reason = null
    ): bool {
        return (bool) $this->insert([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'field_name' => $fieldName,
            'old_value' => $oldValue === null ? null : (is_scalar($oldValue) ? (string) $oldValue : json_encode($oldValue)),
            'new_value' => $newValue === null ? null : (is_scalar($newValue) ? (string) $newValue : json_encode($newValue)),
            'occurred_at' => date('Y-m-d H:i:s'),
            'actor_user_id' => $actorUserId,
            'reason' => $reason,
        ]);
    }
}
