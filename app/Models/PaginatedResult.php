<?php

namespace App\Models;

/**
 * PaginatedResult — wraps a page of data with pagination metadata.
 */
class PaginatedResult
{
    /** @var array */
    public $data;

    /** @var array */
    public $pagination;

    /**
     * @param array $data      Array of result items
     * @param int   $page      Current page number
     * @param int   $perPage   Items per page
     * @param int   $total     Total number of matching records
     */
    public function __construct(array $data, $page, $perPage, $total)
    {
        $this->data = $data;
        $this->pagination = [
            'page'        => (int) $page,
            'per_page'    => (int) $perPage,
            'total'       => (int) $total,
            'total_pages' => (int) ceil($total / max($perPage, 1)),
        ];
    }
}
