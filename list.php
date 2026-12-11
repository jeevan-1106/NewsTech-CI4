<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="nt-layout">
    <section>
        <h2><?= esc($heading) ?></h2>

        <?php if (empty($articles)): ?>
            <p>No published articles found.</p>
        <?php else: ?>
            <?php foreach ($articles as $a): ?>
                <article class="article-card">
                    <p class="nt-category"><?= esc($a['category_name']) ?></p>
                    <?php if (!empty($a['image'])): ?>
                        <img src="<?= base_url('uploads/' . $a['image']) ?>" class="nt-thumb" alt="<?= esc($a['title']) ?>">
                    <?php endif; ?>
                    <h3><?= esc($a['title']) ?></h3>
                    <p><?= esc($a['summary']) ?></p>
                    <a href="<?= site_url('article/' . $a['slug']) ?>">Read more</a>
                </article>
            <?php endforeach; ?>

            <?php if (!empty($pager)): ?>
                <div><?= $pager->links('news', 'default_full') ?></div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <aside>
        <h3>Categories</h3>
        <ul>
            <?php foreach ($categories as $c): ?>
                <li>
                    <a href="<?= site_url('category/' . $c['slug']) ?>"><?= esc($c['name']) ?></a>
                    (<?= (int)$c['article_count'] ?>)
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a href="<?= site_url('live-feed') ?>">Open Live AJAX Feed</a></p>
    </aside>
</div>
<?= $this->endSection() ?>
