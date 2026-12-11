<?php

namespace App\Controllers;

use App\Models\ArticleModel;
use App\Models\CategoryModel;
use App\Models\CommentModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminController extends BaseController
{
    public function articles(): string
    {
        $role         = (string)session()->get('user_role');
        $userId       = (int)session()->get('user_id');
        $statusFilter = (string)($this->request->getGet('status') ?? 'all');
        $authorOnly   = $role === 'reporter' ? $userId : null;

        $articleModel = new ArticleModel();
        $articles     = $articleModel->adminListQuery($authorOnly, $statusFilter)->paginate(8, 'admin_articles');

        return view('admin/articles', [
            'pageTitle'    => 'Newsroom',
            'articles'     => $articles,
            'pager'        => $articleModel->pager,
            'statusFilter' => $statusFilter,
            'stats'        => [
                'articles'         => $role === 'reporter' ? (new ArticleModel())->where('author_id', $userId)->countAllResults() : (new ArticleModel())->countAllResults(),
                'published'        => (new ArticleModel())->where('status', 'published')->countAllResults(),
                'drafts'           => (new ArticleModel())->where('status', 'draft')->countAllResults(),
                'pending_comments' => (new CommentModel())->where('status', 'pending')->countAllResults(),
            ],
        ]);
    }

    public function createArticle()
    {
        if ($this->request->is('post')) {
            return $this->saveArticle(null);
        }

        return view('admin/article_form', [
            'pageTitle'  => 'New Article',
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'article'    => null,
        ]);
    }

    public function editArticle(int $id)
    {
        $article = (new ArticleModel())->find($id);
        if (!$article) {
            throw PageNotFoundException::forPageNotFound('Article not found.');
        }
        if (!$this->canModify($article)) {
            return $this->forbiddenResponse();
        }

        if ($this->request->is('post')) {
            return $this->saveArticle($article);
        }

        return view('admin/article_form', [
            'pageTitle'  => 'Edit Article',
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'article'    => $article,
        ]);
    }

    private function saveArticle(?array $existing)
    {
        $rules = [
            'title'       => 'required|min_length[3]|max_length[220]',
            'category_id' => 'required|is_natural_no_zero',
            'summary'     => 'required|min_length[5]',
            'body'        => 'required|min_length[10]',
            'image'       => 'permit_empty|uploaded[image]|max_size[image,2048]|is_image[image]|mime_in[image,image/jpg,image/jpeg,image/png,image/webp]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role   = (string)session()->get('user_role');
        $status = $existing['status'] ?? 'draft';
        if (in_array($role, ['editor', 'admin'], true)) {
            $status = $this->request->getPost('status') === 'published' ? 'published' : 'draft';
        }

        $imageName = $existing['image'] ?? null;
        $file      = $this->request->getFile('image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $imageName = $file->getRandomName();
            $file->move(FCPATH . 'uploads', $imageName);
        }

        $articleModel = new ArticleModel();
        $title        = trim((string)$this->request->getPost('title'));
        $publishedAt  = $existing['published_at'] ?? null;
        if ($status === 'published' && empty($publishedAt)) {
            $publishedAt = date('Y-m-d H:i:s');
        } elseif ($status === 'draft') {
            $publishedAt = null;
        }

        $data = [
            'category_id'  => (int)$this->request->getPost('category_id'),
            'title'        => $title,
            'slug'         => $articleModel->generateUniqueSlug($title, $existing['id'] ?? null),
            'summary'      => trim((string)$this->request->getPost('summary')),
            'body'         => trim((string)$this->request->getPost('body')),
            'image'        => $imageName,
            'status'       => $status,
            'published_at' => $publishedAt,
        ];

        if ($existing) {
            $articleModel->update((int)$existing['id'], $data);
            // A new image replaced the old one: remove the old file if nothing else uses it.
            if (!empty($existing['image']) && $existing['image'] !== $imageName) {
                $articleModel->deleteImageIfUnused($existing['image']);
            }
            return redirect()->to('/admin/articles')->with('success', 'Article updated.');
        }

        $data['author_id'] = (int)session()->get('user_id');
        $articleModel->insert($data);
        return redirect()->to('/admin/articles')->with('success', 'Article saved as ' . $status . '.');
    }

    public function togglePublish(int $id)
    {
        $articleModel = new ArticleModel();
        $article      = $articleModel->find($id);
        if (!$article) {
            throw PageNotFoundException::forPageNotFound('Article not found.');
        }

        $newStatus = $article['status'] === 'published' ? 'draft' : 'published';
        $articleModel->update($id, [
            'status'       => $newStatus,
            'published_at' => $newStatus === 'published' ? date('Y-m-d H:i:s') : null,
        ]);

        return redirect()->to('/admin/articles')->with('success', 'Article marked as ' . $newStatus . '.');
    }

    public function deleteArticle(int $id)
    {
        $articleModel = new ArticleModel();
        $article      = $articleModel->find($id);
        if (!$article) {
            throw PageNotFoundException::forPageNotFound('Article not found.');
        }
        if (!$this->canModify($article)) {
            return $this->forbiddenResponse();
        }

        $articleModel->delete($id);
        $articleModel->deleteImageIfUnused($article['image']);
        return redirect()->to('/admin/articles')->with('success', 'Article deleted.');
    }

    public function categories(): string
    {
        $categories = (new CategoryModel())->select('categories.*, COUNT(a.id) AS total_articles')
            ->join('articles a', 'a.category_id = categories.id', 'left')
            ->groupBy('categories.id')
            ->orderBy('categories.name', 'ASC')
            ->findAll();

        return view('admin/categories', [
            'pageTitle'  => 'Categories',
            'categories' => $categories,
        ]);
    }

    public function storeCategory()
    {
        if (!$this->validate(['name' => 'required|min_length[2]|max_length[100]|is_unique[categories.name]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new CategoryModel();
        $name  = trim((string)$this->request->getPost('name'));
        $model->insert(['name' => $name, 'slug' => $model->generateUniqueSlug($name)]);

        return redirect()->to('/admin/categories')->with('success', 'Category added.');
    }

    public function updateCategory(int $id)
    {
        $model = new CategoryModel();
        if (!$model->find($id)) {
            throw PageNotFoundException::forPageNotFound('Category not found.');
        }

        $rules = ['name' => "required|min_length[2]|max_length[100]|is_unique[categories.name,id,{$id}]"];
        if (!$this->validate($rules)) {
            return redirect()->to('/admin/categories')->with('errors', $this->validator->getErrors());
        }

        $name = trim((string)$this->request->getPost('name'));
        $model->update($id, ['name' => $name, 'slug' => $model->generateUniqueSlug($name, $id)]);

        return redirect()->to('/admin/categories')->with('success', 'Category updated.');
    }

    public function deleteCategory(int $id)
    {
        if ((new ArticleModel())->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->to('/admin/categories')->with('error', 'Cannot delete category with articles.');
        }
        (new CategoryModel())->delete($id);
        return redirect()->to('/admin/categories')->with('success', 'Category deleted.');
    }

    public function comments(): string
    {
        $status       = (string)($this->request->getGet('status') ?? 'all');
        $commentModel = new CommentModel();

        return view('admin/comments', [
            'pageTitle' => 'Moderate Comments',
            'comments'  => $commentModel->moderationList($status)->paginate(10, 'admin_comments'),
            'pager'     => $commentModel->pager,
            'status'    => $status,
        ]);
    }

    public function moderateComment(int $id, string $decision)
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return redirect()->to('/admin/comments')->with('error', 'Invalid moderation action.');
        }
        (new CommentModel())->update($id, ['status' => $decision]);
        return redirect()->to('/admin/comments')->with('success', 'Comment marked as ' . $decision . '.');
    }

    public function deleteComment(int $id)
    {
        (new CommentModel())->delete($id);
        return redirect()->to('/admin/comments')->with('success', 'Comment deleted.');
    }

    public function users(): string
    {
        return view('admin/users', [
            'pageTitle' => 'Users & Roles',
            'users'     => (new UserModel())->orderBy('id', 'ASC')->findAll(),
            'roles'     => UserModel::ROLES,
        ]);
    }

    public function updateRole(int $id)
    {
        $role = (string)$this->request->getPost('role');
        if (!in_array($role, UserModel::ROLES, true)) {
            return redirect()->to('/admin/users')->with('error', 'Invalid role.');
        }
        if ($id === (int)session()->get('user_id') && $role !== 'admin') {
            return redirect()->to('/admin/users')->with('error', 'Cannot demote your own active admin account.');
        }
        (new UserModel())->update($id, ['role' => $role]);
        return redirect()->to('/admin/users')->with('success', 'User role updated.');
    }

    private function canModify(array $article): bool
    {
        $role   = (string)session()->get('user_role');
        $userId = (int)session()->get('user_id');
        return in_array($role, ['editor', 'admin'], true) || ($role === 'reporter' && (int)$article['author_id'] === $userId);
    }

    private function forbiddenResponse()
    {
        return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
            'message' => 'Reporters can only edit or delete their own articles.',
        ]));
    }
}
