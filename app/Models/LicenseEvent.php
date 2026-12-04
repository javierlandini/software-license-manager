<?php

namespace App\Models;

use App\Enums\LicenseEventType;
use Database\Factories\LicenseEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['license_id', 'actor_id', 'type', 'metadata'])]
class LicenseEvent extends Model
{
    /** @use HasFactory<LicenseEventFactory> */
    use HasFactory;

    /**
     * License events are append-only and never updated.
     */
    public const UPDATED_AT = null;

    /**
     * Insert a new event; an event that already exists can never be saved again.
     *
     * Covers save(), update(), push(), saveQuietly() and the like. Overriding the method instead
     * of listening to the `updating` model event keeps the guard active under Event::fake() and
     * withoutEvents(). Query-builder mass updates and DB-level FK actions are not intercepted.
     *
     * @param  array<string, mixed>  $options
     *
     * @throws LogicException
     */
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new LogicException('License events are append-only and cannot be updated.');
        }

        return parent::save($options);
    }

    /**
     * Events are never deleted; they only disappear when their license is deleted, through the
     * database's cascadeOnDelete foreign key.
     *
     * Covers delete(), deleteQuietly(), forceDelete() and LicenseEvent::destroy().
     *
     * @throws LogicException
     */
    public function delete(): never
    {
        throw new LogicException('License events are append-only and cannot be deleted.');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LicenseEventType::class,
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<License, $this>
     */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /**
     * The user who triggered the event, or null for system/machine events.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
