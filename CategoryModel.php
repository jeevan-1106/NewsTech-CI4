<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'slug'];

    public function getAllWithPublishedCounts(): array
    {
        return $this->select('categories.id, categories.name, categories.slug, COUNT(a.id) AS article_count')
            ->join('articles a', "a.category_id = categories.id AND a.status = 'published'", 'left')
            ->groupBy('categories.id, categories.name, categories.slug')
            ->orderBy('categories.name', 'ASC')
            ->findAll();
    }

    public function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        helper('text');
        $base = url_title(strtolower($name), '-', true);
        if ($base === '') {
            $base = 'category-' . time();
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
