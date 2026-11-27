<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Jobs\PortalRegistry;

class PortalController extends Controller
{
    public function index(PortalRegistry $portals): array
    {
        return $portals->availableAdapters();
    }
}
