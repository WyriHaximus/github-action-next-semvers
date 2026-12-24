<?php

declare(strict_types=1);

namespace WyriHaximus\Github\Actions\NextSemVers;

use Version\Exception\InvalidVersionString;
use Version\Version;

use function count;
use function explode;
use function preg_match;
use function str_contains;

use const WyriHaximus\Constants\Numeric\ONE;
use const WyriHaximus\Constants\Numeric\TWO;

final class Next
{
    private const int PRE_RELEASE_CHUNK_COUNT = 2;

    // Prefixes are passed on as is, so don't allow anything that's unsafe in the output file or in a shell command
    private const string MONOREPO_TAG_REGEX = '#^(?P<prefix>(?:[A-Za-z0-9_.@+-]+/)*)(?P<version>[^/]*)$#D';

    public static function run(string $versionString, bool $strict): string
    {
        // split versionString after the last '/' (in case it is a monorepo tag)
        if (preg_match(self::MONOREPO_TAG_REGEX, $versionString, $tag) !== ONE) {
            throw InvalidVersionString::notParsable($versionString);
        }

        $version = self::parse($tag['version'], $strict);

        $wasPreRelease = false;

        // if current version is a pre-release
        if ($version->isPreRelease()) {
            // get current version by removing anything else (pre-release and build metadata)
            $version       = Version::from($version->getMajor(), $version->getMinor(), $version->getPatch());
            $wasPreRelease = true;
        }

        ///////////////////////////////////////////////////////////////////////////////////////////////
        // Raw versions
        ///////////////////////////////////////////////////////////////////////////////////////////////
        $output  = 'major=' . $version->incrementMajor() . "\n";
        $output .= 'minor=' . $version->incrementMinor() . "\n";

        ///////////////////////////////////////////////////////////////////////////////////////////////
        // v prefixed versions
        ///////////////////////////////////////////////////////////////////////////////////////////////
        $output .= 'v_major=v' . $version->incrementMajor() . "\n";
        $output .= 'v_minor=v' . $version->incrementMinor() . "\n";

        // check if current version is a pre-release
        if ($wasPreRelease) {
            // use current version (without pre-release)
            $output .= 'patch=' . $version . "\n";
            // v prefixed versions
            $output .= 'v_patch=v' . $version . "\n";
        } else {
            // increment major/minor/patch version
            $output .= 'patch=' . $version->incrementPatch() . "\n";
            // v prefixed versions
            $output .= 'v_patch=v' . $version->incrementPatch() . "\n";
        }

        ///////////////////////////////////////////////////////////////////////////////////////////////
        // Everything before the version, empty when it isn't a monorepo tag
        ///////////////////////////////////////////////////////////////////////////////////////////////
        $output .= 'prefix=' . $tag['prefix'] . "\n";

        return $output;
    }

    private static function parse(string $versionString, bool $strict): Version
    {
        try {
            return Version::fromString($versionString);
        } catch (InvalidVersionString $invalidVersionException) {
            if ($strict === true) {
                throw $invalidVersionException;
            }

            if (count(explode('.', $versionString)) === ONE + TWO) {
                throw $invalidVersionException;
            }

            // split versionString by '-' (in case it is a pre-release)
            if (str_contains($versionString, '-')) {
                [$versionString, $preRelease] = explode('-', $versionString, self::PRE_RELEASE_CHUNK_COUNT);
                $versionString               .= '.0-' . $preRelease;
            } else {
                $versionString .= '.0';
            }

            return self::parse($versionString, $strict);
        }
    }
}
