<?php

namespace App\Http\Requests;

class MoveScrapbookItemRequest extends UpdateScrapbookPageRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'target_page_id' => ['required', 'integer', 'exists:scrapbook_pages,id'],
            'item_id' => ['required', 'string', 'max:80'],
            'target_x' => ['required', 'numeric', 'min:-200', 'max:1400'],
            'target_y' => ['required', 'numeric', 'min:-200', 'max:900'],
        ];
    }
}
