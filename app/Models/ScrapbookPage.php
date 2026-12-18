<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $scrapbook_book_id
 * @property int $page_number
 * @property string|null $title
 * @property string $paper_theme
 * @property array<int, array<string, mixed>>|null $items
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ScrapbookPage extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    public const PAPER_THEMES = [
        'cream-paper',
        'dot-grid',
        'lined-diary',
        'kraft-linen',
        'blush-petal',
        'midnight-plum',
    ];

    public const ITEM_TYPES = [
        'photo',
        'note',
        'quote',
        'ost',
        'sticker',
        'heading',
    ];

    protected $fillable = [
        'scrapbook_book_id',
        'page_number',
        'title',
        'paper_theme',
        'items',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
            'items' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ScrapbookBook, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(ScrapbookBook::class, 'scrapbook_book_id');
    }
}
