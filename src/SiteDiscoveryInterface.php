<?php

declare(strict_types=1);

namespace Switon\Search;

use Switon\Core\Attribute\AiEntry;

/**
 * Loads `extra.switon.sites` onto {@see SitesInterface} as package defaults.
 *
 * @see \Switon\Search\SiteDiscovery
 */
#[AiEntry('site-discovery', 'site-config')]
interface SiteDiscoveryInterface
{
    /** Register `extra.switon.sites` rows onto {@see SitesInterface}. */
    public function discover(): void;
}
