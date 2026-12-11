<?php

namespace App\Controllers;

use App\Models\ArticleModel;
use App\Models\CategoryModel;
use App\Models\CommentModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class HomeController extends BaseController
{
    public function index(): string
    {
        $articleModel = new ArticleModel();
        return view('public/list', [
            'pageTitle'  => 'Home',
            'heading'    => 'Latest Technology News',
            'articles'   => $articleModel->publishedQuery()->paginate(4, 'news'),
            'pager'      => $articleModel->pager,
            'categories' => (new CategoryModel())->getAllWithPublishedCounts(),
        ]);
    }

    public function category(string $slug): string
    {
        $categoryModel = new CategoryModel();
        $category      = $categoryModel->where('slug', $slug)->first();
        if (!$category) {
            throw PageNotFoundException::forPageNotFound('Category not found.');
        }

        $articleModel = new ArticleModel();
        return view('public/list', [
            'pageTitle'  => $category['name'],
            'heading'    => 'Category: ' . $category['name'],
            'articles'   => $articleModel->publishedQuery($slug)->paginate(4, 'news'),
            'pager'      => $articleModel->pager,
            'categories' => $categoryModel->getAllWithPublishedCounts(),
        ]);
    }

    public function search(): string
    {
        $q            = trim((string)$this->request->getGet('q'));
        $articleModel = new ArticleModel();

        $articles = $q !== '' ? $articleModel->publishedQuery(null, $q)->paginate(4, 'news') : [];

        return view('public/list', [
            'pageTitle'   => 'Search',
            'heading'     => $q !== '' ? 'Search: "' . $q . '"' : 'Search News',
            'searchQuery' => $q,
            'articles'    => $articles,
            'pager'       => $q !== '' ? $articleModel->pager : null,
            'categories'  => (new CategoryModel())->getAllWithPublishedCounts(),
        ]);
    }

    public function article(string $slug): string
    {
        $article      = (new ArticleModel())->findWithDetailsBySlug($slug);
        $role         = session()->get('user_role');
        $canViewDraft = in_array($role, ['editor', 'admin'], true)
            || ($role === 'reporter' && (int)($article['author_id'] ?? 0) === (int)session()->get('user_id'));

        if (!$article || ($article['status'] !== 'published' && !$canViewDraft)) {
            throw PageNotFoundException::forPageNotFound('Article not found.');
        }

        return view('public/article', [
            'pageTitle'  => $article['title'],
            'article'    => $article,
            'comments'   => (new CommentModel())->approvedForArticle((int)$article['id']),
            'categories' => (new CategoryModel())->getAllWithPublishedCounts(),
        ]);
    }

    public function postComment(string $slug)
    {
        $article = (new ArticleModel())->where('slug', $slug)->where('status', 'published')->first();
        if (!$article) {
            throw PageNotFoundException::forPageNotFound('Article not found.');
        }

        $isAjax = $this->request->isAJAX();

        if (!$this->validate(['body' => 'required|min_length[2]|max_length[1000]'])) {
            if ($isAjax) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Comment must be 2-1000 characters.',
                    'errors'  => $this->validator->getErrors(),
                    'csrf'    => csrf_hash(),
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role   = (string)session()->get('user_role');
        $status = in_array($role, ['editor', 'admin'], true) ? 'approved' : 'pending';

        $commentModel = new CommentModel();
        $id = $commentModel->insert([
            'article_id'  => (int)$article['id'],
            'user_id'     => (int)session()->get('user_id'),
            'author_name' => (string)session()->get('user_name'),
            'body'        => trim((string)$this->request->getPost('body')),
            'status'      => $status,
        ], true);

        $msg = $status === 'approved' ? 'Comment published.' : 'Comment submitted for editor moderation.';

        if ($isAjax) {
            // csrf: the token is regenerated after each POST, so send the new one back to the page.
            return $this->response->setStatusCode(201)->setJSON([
                'status'  => 'success',
                'message' => $msg,
                'data'    => $commentModel->find($id),
                'csrf'    => csrf_hash(),
            ]);
        }

        return redirect()->to('/article/' . $article['slug'] . '#comments')->with('success', $msg);
    }

    public function liveFeed(): string
    {
        return view('public/live_feed', [
            'pageTitle'  => 'Live API Feed',
            'categories' => (new CategoryModel())->getAllWithPublishedCounts(),
        ]);
    }
}
