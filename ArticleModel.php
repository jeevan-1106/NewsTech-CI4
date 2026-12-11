<?php

namespace App\Models;

use CodeIgniter\Model;

class ArticleModel extends Model
{
    protected $table         = 'articles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'category_id',
        'author_id',
        'title',
        'slug',
        'summary',
        'body',
        'image',
        'status',
        'published_at',
    ];

    public function publishedQuery(?string $categorySlug = null, ?string $search = null): self
    {
        $builder = $this->select(
            'articles.id, articles.category_id, articles.author_id, articles.title, articles.slug,
             articles.summary, articles.body, articles.image, articles.status, articles.published_at,
             articles.created_at, categories.name AS category_name, categories.slug AS category_slug,
             users.name AS author_name'
        )
            ->join('categories', 'categories.id = articles.category_id')
            ->join('users', 'users.id = articles.author_id', 'left')
            ->where('articles.status', 'published');

        if ($categorySlug !== null && $categorySlug !== '') {
            $builder->where('categories.slug', $categorySlug);
        }

        if ($search !== null && $search !== '') {
            $builder->groupStart()
                ->like('articles.title', $search)
                ->orLike('articles.summary', $search)
                ->orLike('articles.body', $search)
                ->groupEnd();
        }

        return $builder->orderBy('articles.published_at', 'DESC')->orderBy('articles.id', 'DESC');
    }

    public function findWithDetailsBySlug(string $slug): ?array
    {
        $row = $this->select(
            'articles.*, categories.name AS category_name, categories.slug AS category_slug, users.name AS author_name'
        )
            ->join('categories', 'categories.id = articles.category_id')
            ->join('users', 'users.id = articles.author_id', 'left')
            ->where('articles.slug', $slug)
            ->first();

        return $row ?: null;
    }

    public function adminListQuery(?int $authorOnlyId = null, ?string $status = null): self
    {
        $builder = $this->select(
            'articles.id, articles.author_id, articles.title, articles.slug, articles.status,
             articles.published_at, articles.created_at, categories.name AS category_name,
             users.name AS author_name'
        )
            ->join('categories', 'categories.id = articles.category_id')
            ->join('users', 'users.id = articles.author_id', 'left');

        if ($authorOnlyId !== null) {
            $builder->where('articles.author_id', $authorOnlyId);
        }

        if ($status !== null && in_array($status, ['draft', 'published'], true)) {
            $builder->where('articles.status', $status);
        }

        return $builder->orderBy('articles.id', 'DESC');
    }

    /**
     * Deletes an uploaded image from public/uploads once no article uses it any more.
     * Seed articles share images (e.g. ai.png), so a file still in use is kept.
     */
    public function deleteImageIfUnused(?string $image): void
    {
        if ($image === null || $image === '') {
            return;
        }
        if ($this->builder()->where('image', $image)->countAllResults() > 0) {
            return;
        }
        $path = FCPATH . 'uploads/' . basename($image);
        if (is_file($path)) {
            unlink($path);
        }
    }

    public function generateUniqueSlug(string $title, ?int $excludeId = null): string
    {
        $base = url_title(strtolower($title), '-', true);
        if ($base === '') {
            $base = 'article-' . time();
        }
        $slug   = $base;
        $suffix = 2;

        while (true) {
            $builder = $this->where('slug', $slug);
            if ($excludeId !== null) {
                $builder->where('id !=', $excludeId);
            }
            if ($builder->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $suffix++;
        }
    }
}
