<?php

namespace App\Models;

use BlueprintAU\Radiant\Attributes\Column;
use BlueprintAU\Radiant\Database\Schema\Enums\ColumnType;
use BlueprintAU\Radiant\Model;

/**
 * Example model.
 *
 * Radiant maps each model to a database table named after the snake-cased
 * plural of the class (`Post` → `posts`). Columns are declared with the
 * `#[Column]` attribute and every property must carry a PHP type — the type
 * drives both the DDL and the cast pipeline.
 *
 * Bring the table into the database with:
 *
 *   vendor/bin/lucent sync
 *
 * This class is a starting point — extend it or delete it as you build your
 * application.
 */
class Post extends Model
{
    #[Column(ColumnType::BigInt, primaryKey: true, autoIncrement: true)]
    public private(set) ?int $id;

    #[Column(ColumnType::String, length: 255)]
    protected string $title;

    #[Column(ColumnType::String, length: 255, unique: true)]
    protected string $slug;

    #[Column(ColumnType::Text, nullable: true)]
    protected ?string $body = null;

    public function __construct(string $title, string $slug, ?string $body = null)
    {
        $this->title = $title;
        $this->slug = $slug;
        $this->body = $body;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function body(): ?string
    {
        return $this->body;
    }
}
