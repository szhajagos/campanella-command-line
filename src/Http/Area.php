<?php

declare(strict_types=1);

namespace Campanella\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A part of the site that is not made of routes and takes care of its own requests.
 */
interface Area
{
    public function owns(string $address): bool;

    /**
     * @return Response|null null if there is no such page
     */
    public function handle(Request $request, string $address): ?Response;
}
