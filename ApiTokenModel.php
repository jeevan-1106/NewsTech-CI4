<?php

namespace App\Models;

use CodeIgniter\Model;

class ApiTokenModel extends Model
{
    protected $table         = 'api_tokens';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['user_id', 'token_hash', 'name', 'last_used_at', 'expires_at'];

    public function issueToken(int $userId, string $name = 'api-client'): string
    {
        $plainToken = bin2hex(random_bytes(32));
        $this->insert([
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $plainToken),
            'name'       => $name,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
        ]);

        return $plainToken;
    }

    public function findValidUserByToken(string $plainToken): ?array
    {
        $hash = hash('sha256', $plainToken);
        $row  = $this->select('api_tokens.id AS token_id, api_tokens.expires_at, users.id, users.name, users.email, users.role')
            ->join('users', 'users.id = api_tokens.user_id')
            ->where('api_tokens.token_hash', $hash)
            ->first();

        if (!$row) {
            return null;
        }

        if (!empty($row['expires_at']) && strtotime($row['expires_at']) < time()) {
            return null;
        }

        $this->update($row['token_id'], ['last_used_at' => date('Y-m-d H:i:s')]);
        return $row;
    }

    public function revokeToken(string $plainToken): void
    {
        $this->where('token_hash', hash('sha256', $plainToken))->delete();
    }
}
