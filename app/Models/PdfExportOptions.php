<?php

namespace App\Models;

/**
 * PdfExportOptions — encapsulates PDF export configuration.
 */
class PdfExportOptions
{
    /** @var string 'filtered' or 'all' */
    public $scope;

    /** @var string 'grid-only' or 'grid-with-details' */
    public $content;

    /**
     * @param string $scope   'filtered' or 'all'
     * @param string $content 'grid-only' or 'grid-with-details'
     */
    public function __construct($scope = 'filtered', $content = 'grid-only')
    {
        $this->scope = $scope;
        $this->content = $content;
    }

    /**
     * Check if content mode includes details (addresses + contact persons).
     *
     * @return bool
     */
    public function includesDetails()
    {
        return $this->content === 'grid-with-details';
    }
}
