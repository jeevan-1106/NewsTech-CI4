<?php

namespace App\Controllers;

use App\Filters\ApiAuthFilter;
use App\Models\ApiTokenModel;
use App\Models\ArticleModel;
use App\Models\CategoryModel;
use App\Models\CommentModel;
use App\Models\UserModel;
use CodeIgniter\RESTful\ResourceController;

class ApiController extends ResourceController
{
    protected $format = 'json';

    /*
     * Every API error uses one shape:
     *   {"status": "error", "message": "...", "errors": {"field": "..."}}
     * (CodeIgniter's own fail*() helpers use a different shape, so they are not used here.)
     */
    private function apiError(int $code, string $message, array $errors = [])
    {
        return $this->respond([
            'status'  => 'error',
            'message' => $message,
            'errors'  => (object)$errors,
        ], $code);
    }

    private function validationError(array $errors)
    {
        return $this->apiError(422, 'Validation failed.', $errors);
    }

    public function login()
    {
        $payload  = $this->jsonPayload() ?? [];
        $email    = strtolower(trim((string)($payload['email'] ?? '')));
        $password = (string)($payload['password'] ?? '');

        if ($email === '' || $password === '') {
            return $this->validationError(['email' => 'Email and password are required.']);
        }

        $user = (new UserModel())->where('email', $email)->first();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return $this->apiError(401, 'Invalid email or password.');
        }

        $token = (new ApiTokenModel())->issueToken((int)$user['id'], (string)($payload['device'] ?? 'api-client'));

        return $this->respond([
            'status' => 'success',
            'data'   => [
                'token_type' => 'Bearer',
                'token'      => $token,
                'user'       => [
                    'id'    => (int)$user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email'],
                    'role'  => $user['role'],
                ],
            ],
        ]);
    }

    public function me()
    {
        $u = ApiAuthFilter::$currentUser;
        return $this->respond([
            'status' => 'success',
            'data'   => ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']],
        ]);
    }

    public function logout()
    {
        if (ApiAuthFilter::$currentToken !== null) {
            (new ApiTokenModel())->revokeToken(ApiAuthFilter::$currentToken);
        }
        return $this->respond(['status' => 'success', 'message' => 'Token revoked.']);
    }

    public function articles()
    {
        $page     = max(1, (int)($this->request->getGet('page') ?? 1));
        $perPage  = min(20, max(1, (int)($this->request->getGet('per_page') ?? 4)));
        $category = trim((string)($this->request->getGet('category') ?? ''));
        $search   = trim((string)($this->request->getGet('search') ?? ''));

        $model    = new ArticleModel();
        $articles = $model->publishedQuery($category ?: null, $search ?: null)->paginate($perPage, 'api_articles', $page);
        $pager    = $model->pager;

        return $this->respond([
            'status' => 'success',
            'data'   => $articles,
            'meta'   => [
                'page'        => $pager->getCurrentPage('api_articles'),
                'per_page'    => $perPage,
                'total'       => $pager->getTotal('api_articles'),
                'total_pages' => $pager->getPageCount('api_articles'),
                'has_more'    => $pager->getCurrentPage('api_articles') < $pager->getPageCount('api_articles'),
            ],
        ]);
    }

    public function showArticle(string $slug)
    {
        $article = (new ArticleModel())->findWithDetailsBySlug($slug);
        if (!$article || $article['status'] !== 'published') {
            return $this->apiError(404, 'Article not found.');
        }

        return $this->respond([
            'status' => 'success',
            'data'   => [
                'article'  => $article,
                'comments' => (new CommentModel())->approvedForArticle((int)$article['id']),
            ],
        ]);
    }

    public function createArticle()
    {
        $user       = ApiAuthFilter::$currentUser;
        $payload    = $this->jsonPayload();
        $validation = service('validation');
        // status is optional on create (it defaults to draft), so its rule is left out here.
        $validation->setRules(array_diff_key(self::articleRules(), ['status' => true]), self::articleMessages());

        if (!is_array($payload) || !$validation->run($payload)) {
            return $this->validationError(is_array($payload) ? $validation->getErrors() : ['payload' => 'Send a JSON object.']);
        }

        $status = in_array($user['role'], ['editor', 'admin'], true) && ($payload['status'] ?? 'draft') === 'published'
            ? 'published'
            : 'draft';

        $model = new ArticleModel();
        $title = trim((string)$payload['title']);
        $id    = $model->insert([
            'category_id'  => (int)$payload['category_id'],
            'author_id'    => (int)$user['id'],
            'title'        => $title,
            'slug'         => $model->generateUniqueSlug($title),
            'summary'      => trim((string)$payload['summary']),
            'body'         => trim((string)$payload['body']),
            'status'       => $status,
            'published_at' => $status === 'published' ? date('Y-m-d H:i:s') : null,
        ], true);

        return $this->respondCreated(['status' => 'success', 'message' => 'Article created.', 'data' => $model->find($id)]);
    }

    public function updateArticle(int $id)
    {
        $user    = ApiAuthFilter::$currentUser;
        $model   = new ArticleModel();
        $article = $model->find($id);

        if (!$article) {
            return $this->apiError(404, 'Article not found.');
        }
        if ($user['role'] === 'reporter' && (int)$article['author_id'] !== (int)$user['id']) {
            return $this->apiError(403, 'Reporters can only update their own articles.');
        }

        $payload = $this->jsonPayload();
        if (!is_array($payload) || $payload === []) {
            return $this->validationError(['payload' => 'No updatable fields provided.']);
        }

        // Validate only the fields that were sent, but every field sent must be valid
        // (an empty title or unknown category_id returns 422, not a 500 error).
        $fields = array_intersect(array_keys($payload), ['title', 'category_id', 'summary', 'body', 'status']);
        if ($fields === []) {
            return $this->validationError(['payload' => 'No updatable fields provided.']);
        }
        $rules      = array_intersect_key(self::articleRules(), array_flip($fields));
        $validation = service('validation');
        $validation->setRules($rules, self::articleMessages());
        if (!$validation->run($payload)) {
            return $this->validationError($validation->getErrors());
        }

        $data = [];
        if (in_array('title', $fields, true)) {
            $data['title'] = trim((string)$payload['title']);
            $data['slug']  = $model->generateUniqueSlug($data['title'], $id);
        }
        if (in_array('category_id', $fields, true)) {
            $data['category_id'] = (int)$payload['category_id'];
        }
        if (in_array('summary', $fields, true)) {
            $data['summary'] = trim((string)$payload['summary']);
        }
        if (in_array('body', $fields, true)) {
            $data['body'] = trim((string)$payload['body']);
        }
        if (in_array('status', $fields, true)) {
            if (!in_array($user['role'], ['editor', 'admin'], true)) {
                return $this->apiError(403, 'Only editors and admins can change the status.');
            }
            $data['status']       = $payload['status'];
            $data['published_at'] = $payload['status'] === 'published' ? ($article['published_at'] ?? date('Y-m-d H:i:s')) : null;
        }

        $model->update($id, $data);
        return $this->respond(['status' => 'success', 'message' => 'Article updated.', 'data' => $model->find($id)]);
    }

    public function deleteArticle(int $id)
    {
        $user    = ApiAuthFilter::$currentUser;
        $model   = new ArticleModel();
        $article = $model->find($id);

        if (!$article) {
            return $this->apiError(404, 'Article not found.');
        }
        if ($user['role'] === 'reporter' && (int)$article['author_id'] !== (int)$user['id']) {
            return $this->apiError(403, 'Reporters can only delete their own articles.');
        }

        $model->delete($id);
        $model->deleteImageIfUnused($article['image']);
        return $this->respondDeleted(['status' => 'success', 'message' => 'Article deleted.']);
    }

    public function categories()
    {
        return $this->respond(['status' => 'success', 'data' => (new CategoryModel())->getAllWithPublishedCounts()]);
    }

    public function comments(string $slug)
    {
        $article = (new ArticleModel())->where('slug', $slug)->where('status', 'published')->first();
        if (!$article) {
            return $this->apiError(404, 'Article not found.');
        }
        return $this->respond(['status' => 'success', 'data' => (new CommentModel())->approvedForArticle((int)$article['id'])]);
    }

    public function createComment(string $slug)
    {
        $article = (new ArticleModel())->where('slug', $slug)->where('status', 'published')->first();
        if (!$article) {
            return $this->apiError(404, 'Article not found.');
        }

        $payload = $this->jsonPayload() ?? [];
        $body    = trim((string)($payload['body'] ?? ''));
        if (strlen($body) < 2 || strlen($body) > 1000) {
            return $this->validationError(['body' => 'Comment must be 2-1000 characters.']);
        }

        $user   = ApiAuthFilter::$currentUser;
        $status = in_array($user['role'], ['editor', 'admin'], true) ? 'approved' : 'pending';
        $model  = new CommentModel();
        $id     = $model->insert([
            'article_id'  => (int)$article['id'],
            'user_id'     => (int)$user['id'],
            'author_name' => $user['name'],
            'body'        => $body,
            'status'      => $status,
        ], true);

        return $this->respondCreated(['status' => 'success', 'message' => 'Comment saved.', 'data' => $model->find($id)]);
    }

    /** Validation rules for article fields (used by POST, and by PUT/PATCH for the fields sent). */
    private static function articleRules(): array
    {
        return [
            'title'       => 'required|string|min_length[3]|max_length[220]',
            'category_id' => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'summary'     => 'required|string|min_length[5]',
            'body'        => 'required|string|min_length[10]',
            'status'      => 'required|in_list[draft,published]',
        ];
    }

    private static function articleMessages(): array
    {
        return [
            'category_id' => ['is_not_unique' => 'Category does not exist.'],
            'status'      => ['in_list' => 'Status must be draft or published.'],
        ];
    }

    /** JSON body as an array, or form/raw input; null when the JSON is invalid. */
    private function jsonPayload(): ?array
    {
        if (str_contains($this->request->getHeaderLine('Content-Type'), 'application/json')) {
            try {
                $data = $this->request->getJSON(true);
            } catch (\Throwable $e) {
                return null;
            }
            return is_array($data) ? $data : null;
        }
        $data = $this->request->getPost() ?: $this->request->getRawInput();
        return is_array($data) ? $data : null;
    }
}
