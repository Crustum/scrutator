<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Test\Feature;

use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use TestApp\Controller\PostController;
use TestApp\Enum\Status;
use TestApp\Enum\UserRole;
use TestApp\Event\UserCreated;
use TestApp\Model\Entity\User;
use TestApp\Model\Table\PostsTable;
use TestApp\Model\Table\UsersTable;

/**
 * TestApp boot coverage: routes load, tables resolve, schema accepts rows.
 *
 * Fixture rows are inserted and truncated by Cake around each test.
 */
class ApplicationTest extends TestCase
{
    /**
     * Fixtures managed by Cake.
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'plugin.Crustum/Scrutator.Users',
        'plugin.Crustum/Scrutator.Posts',
        'plugin.Crustum/Scrutator.Comments',
        'plugin.Crustum/Scrutator.AuditEntries',
    ];

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();

        require CONFIG . 'routes.php';
    }

    /**
     * TestApp routes resolve by name.
     *
     * @return void
     */
    public function testRoutesLoadByName(): void
    {
        $this->assertSame('/', Router::url(['_name' => 'home']));
        $this->assertSame('/dashboard', Router::url(['_name' => 'dashboard']));
        $this->assertSame('/posts', Router::url(['_name' => 'posts.index']));
        $this->assertSame(
            '/optional/en',
            Router::url(['_name' => 'optional', 'parameter' => 'en']),
        );
        $this->assertSame('/disallowed/404', Router::url(['_name' => 'disallowed.404']));
        $this->assertSame('/resources/users', Router::url(['_name' => 'resources.users.index']));
    }

    /**
     * TestApp tables resolve from the locator.
     *
     * @return void
     */
    public function testResolvesTestAppTables(): void
    {
        $this->assertInstanceOf(UsersTable::class, $this->fetchTable('Users'));
        $this->assertInstanceOf(PostsTable::class, $this->fetchTable('Posts'));
    }

    /**
     * Fixture rows are present and the schema accepts new rows.
     *
     * @return void
     */
    public function testRoundTripsUsersAndPosts(): void
    {
        $users = $this->fetchTable('Users');

        $this->assertSame(1, $users->find()->where(['email' => 'test@example.com'])->count());

        $user = $users->saveOrFail($users->newEntity([
            'name' => 'Ada',
            'email' => 'ada@example.test',
        ]));

        $posts = $this->fetchTable('Posts');

        $this->assertSame(1, $posts->find()->count());

        $posts->saveOrFail($posts->newEntity([
            'title' => 'Hello',
            'content' => 'World',
            'user_id' => $user->get('id'),
        ]));

        $this->assertSame(2, $users->find()->count());
        $this->assertSame(1, $posts->find()->where(['user_id' => $user->get('id')])->count());
    }

    /**
     * TestApp scan targets autoload.
     *
     * @return void
     */
    public function testAutoloadsTestAppScanTargets(): void
    {
        $this->assertTrue(class_exists(PostController::class));
        $this->assertTrue(enum_exists(Status::class));
        $this->assertTrue(enum_exists(UserRole::class));
        $this->assertTrue(class_exists(UserCreated::class));
        $this->assertTrue(class_exists(User::class));
    }
}
