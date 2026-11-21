<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;
use TestApp\Model\Trait\HasNotesTrait;

/**
 * Test application post.
 */
class Post extends Entity
{
    use HasNotesTrait;

    /**
     * Virtual fields exposed by the entity.
     *
     * @var list<string>
     */
    protected array $_virtual = [
        'public_note',
        'secret_note',
    ];

    /**
     * Fields that can be mass assigned.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'title' => true,
        'content' => true,
        'user_id' => true,
    ];

    /**
     * Whether the post is published.
     *
     * @return bool
     */
    public function isPublished(): bool
    {
        return $this->get('published_at') !== null;
    }

    /**
     * Whether the given user owns the post.
     *
     * @param \TestApp\Model\Entity\User $user User
     * @return bool
     */
    public function isOwner(User $user): bool
    {
        return $this->get('user_id') === $user->get('id');
    }
}
