<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads the first worksheet as associative arrays keyed by the header row.
 */
class HeadingRows implements ToArray, WithHeadingRow
{
    public function array(array $array): void
    {
        // Rows are returned by Excel::toArray(); no collection needed here.
    }
}
