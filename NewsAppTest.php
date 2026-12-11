<?php

use App\Database\Seeds\NewsSeeder;
use App\Models\ArticleModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class NewsAppTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = NewsSeeder::class;

    public function testPublicHomeShowsPublishedAndHidesDraft(): void
    {
        $result = $this->get('/');
        $result->assertOK();
        $result->assertSee('Latest Technology News');
        $result->assertDontSee('Upcoming Foldable Phone Durability Review');
    }

    public function testReaderRoleBlockedFromAdmin(): void
    {
        $result = $this->withSession([
            'user_id'   => 4,
            'user_name' => 'Asha Reader',
            'user_role' => 'reader',
        ])->get('/admin');

        $result->assertStatus(403);
    }

    public function testApiListArticlesReturnsJson(): void
    {
        $result = $this->get('/api/v1/articles?per_page=2');
        $result->assertOK();

        $json = json_decode($result->getJSON(), true);
        $this->assertSame('success', $json['status']);
        $this->assertCount(2, $json['data']);
        $this->assertSame(6, $json['meta']['total']);
        $this->assertTrue($json['meta']['has_more']);
    }

    public function testApiAuthAndIdorProtectionForReporter(): void
    {
        // 1. Unauthenticated create returns 401
        $unauth = $this->withBodyFormat('json')->post('/api/v1/articles', [
            'title'       => 'Unauthorized Attempt',
            'category_id' => 1,
            'summary'     => 'Summary text',
            'body'        => 'Body text content here.',
        ]);
        $unauth->assertStatus(401);

        // 2. Login as reporter
        $login = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'    => 'reporter@newstech.local',
            'password' => 'Reporter@123',
        ]);
        $login->assertOK();
        $loginJson = json_decode($login->getJSON(), true);
        $token     = $loginJson['data']['token'];
        $this->assertNotEmpty($token);

        // 3. Reporter creates article (forced to draft)
        $create = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->post('/api/v1/articles', [
                'title'       => 'Reporter Draft Story',
                'category_id' => 1,
                'summary'     => 'Reporter summary.',
                'body'        => 'Reporter detailed body content.',
                'status'      => 'published', // reporter cannot publish directly
            ]);
        $create->assertStatus(201);
        $createdJson = json_decode($create->getJSON(), true);
        $this->assertSame('draft', $createdJson['data']['status']);

        // 4. Reporter cannot edit an editor's article (IDOR -> 403)
        $otherArticle = (new ArticleModel())->where('slug', 'smartphones-continue-to-improve')->first();
        $idorAttempt  = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->put('/api/v1/articles/' . $otherArticle['id'], [
                'title' => 'Tampered Title',
            ]);
        $idorAttempt->assertStatus(403);
    }

    public function testApiPatchIsValidatedAndErrorsShareOneFormat(): void
    {
        $login = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'    => 'editor@newstech.local',
            'password' => 'Editor@123',
        ]);
        $token   = json_decode($login->getJSON(), true)['data']['token'];
        $article = (new ArticleModel())->where('slug', 'smartphones-continue-to-improve')->first();
        $url     = '/api/v1/articles/' . $article['id'];

        // Empty title and a category that does not exist -> 422, not a 500.
        $bad = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->patch($url, ['title' => '', 'category_id' => 9999]);
        $bad->assertStatus(422);
        $json = json_decode($bad->getJSON(), true);
        $this->assertSame('error', $json['status']);
        $this->assertArrayHasKey('title', $json['errors']);
        $this->assertArrayHasKey('category_id', $json['errors']);

        // 404 uses the same shape.
        $missing = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->patch('/api/v1/articles/999999', ['title' => 'Anything valid']);
        $missing->assertStatus(404);
        $this->assertSame('error', json_decode($missing->getJSON(), true)['status']);

        // A valid partial update works.
        $ok = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->patch($url, ['title' => 'Smartphones Keep Improving']);
        $ok->assertOK();
        $this->assertSame('Smartphones Keep Improving', json_decode($ok->getJSON(), true)['data']['title']);
    }
}
