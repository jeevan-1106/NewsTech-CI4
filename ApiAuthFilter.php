<?php

namespace App\Filters;

use App\Models\ApiTokenModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiAuthFilter implements FilterInterface
{
    public static ?array $currentUser  = null;
    public static ?string $currentToken = null;

    public function before(RequestInterface $request, $arguments = null)
    {
        self::$currentUser  = null;
        self::$currentToken = null;

        $header = $request->getHeaderLine('Authorization');
        if (!preg_match('/^Bearer\s+([A-Fa-f0-9]+)$/i', trim($header), $matches)) {
            return service('response')->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Missing or malformed Bearer token.',
                'errors'  => (object)[],
            ]);
        }

        $plainToken = $matches[1];
        $user       = (new ApiTokenModel())->findValidUserByToken($plainToken);

        if (!$user) {
            return service('response')->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Invalid or expired API token.',
                'errors'  => (object)[],
            ]);
        }

        if (!empty($arguments) && !in_array($user['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Insufficient role permissions.',
                'errors'  => (object)[],
            ]);
        }

        self::$currentUser  = $user;
        self::$currentToken = $plainToken;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
