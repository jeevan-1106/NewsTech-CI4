<?php

namespace App\Models;

use CodeIgniter\Model;

class CommentModel extends Model
{
    protected $table         = 'comments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['article_id', 'user_id', 'author_name', 'body', 'status'];

    public function approvedForArticle(int $articleId): array
    {
        return $this->where('article_id', $articleId)
            ->where('status', 'approved')
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    public function moderationList(?string $status = null): self
    {
        $builder = $this->select('comments.*, articles.title AS article_title, articles.slug AS article_slug')
            ->join('articles', 'articles.id = comments.article_id');

        if ($status !== null && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $builder->where('comments.status', $status);
        }

        return $builder->orderBy('comments.id', 'DESC');
    }
}
