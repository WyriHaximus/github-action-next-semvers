<?php

declare(strict_types=1);

use ComposerUnused\ComposerUnused\Configuration\Configuration;
use ComposerUnused\ComposerUnused\Configuration\NamedFilter;

// composer-unused doesn't detect that src/Next.php uses constants from this package.
return static fn (Configuration $config): Configuration => $config->addNamedFilter(NamedFilter::fromString('wyrihaximus/constants'));
