<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\Github\Actions\NextSemVers;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Version\Exception\InvalidVersionString;
use WyriHaximus\Github\Actions\NextSemVers\Next;
use WyriHaximus\TestUtilities\TestCase;

use function implode;

final class NextTest extends TestCase
{
    /** @return iterable<string, array<string|bool>> */
    public static function provideVersions(): iterable
    {
        // Define versions in the following format
        // yield 'INPUT VERSION' => [
        //    INPUT VERSION,
        //    EXPECTED MAJOR VERSION,
        //    EXPECTED MINOR VERSION,
        //    EXPECTED PATCH VERSION,
        //    whether this raises an exception or not in strict mode
        // ];

        yield '0.1.0' => [
            '0.1.0', // INPUT VERSION
            '1.0.0', // EXPECTED MAJOR VERSION
            '0.2.0', // EXPECTED MINOR VERSION
            '0.1.1', // EXPECTED PATCH VERSION
            false,   // should raise exception
        ];

        yield '0.1' => [
            '0.1',
            '1.0.0',
            '0.2.0',
            '0.1.1',
            true,
        ];

        yield '1.0.0' => [
            '1.0.0',
            '2.0.0',
            '1.1.0',
            '1.0.1',
            false,
        ];

        yield '0.1.0-alpha' => [
            '0.1.0-alpha',
            '1.0.0',
            '0.2.0',
            '0.1.0',
            false,
        ];

        yield '0.1-alpha' => [
            '0.1-alpha',
            '1.0.0',
            '0.2.0',
            '0.1.0',
            true,
        ];

        yield '1.0.0-alpha' => [
            '1.0.0-alpha',
            '2.0.0',
            '1.1.0',
            '1.0.0',
            false,
        ];

        yield 'v0.1.0' => [
            'v0.1.0',
            '1.0.0',
            '0.2.0',
            '0.1.1',
            false,
        ];

        yield 'v1.0.0' => [
            'v1.0.0',
            '2.0.0',
            '1.1.0',
            '1.0.1',
            false,
        ];

        yield 'v1.0' => [
            'v1.0',
            '2.0.0',
            '1.1.0',
            '1.0.1',
            true,
        ];

        yield 'v1' => [
            'v1',
            '2.0.0',
            '1.1.0',
            '1.0.1',
            true,
        ];
    }

    #[Test]
    #[DataProvider('provideVersions')]
    public function version(string $version, string $expectedMajor, string $expectedMinor, string $expectedPatch, bool $expectException): void
    {
        $strict = false;
        $output = Next::run($version, $strict);

        self::assertStringContainsString('major=' . $expectedMajor, $output, 'major');
        self::assertStringContainsString('minor=' . $expectedMinor, $output, 'minor');
        self::assertStringContainsString('patch=' . $expectedPatch, $output, 'patch');
        self::assertStringContainsString('v_major=v' . $expectedMajor, $output, 'v_major');
        self::assertStringContainsString('v_minor=v' . $expectedMinor, $output, 'v_minor');
        self::assertStringContainsString('v_patch=v' . $expectedPatch, $output, 'v_patch');
    }

    #[Test]
    #[DataProvider('provideVersions')]
    public function strict(string $version, string $expectedMajor, string $expectedMinor, string $expectedPatch, bool $expectException): void
    {
        if ($expectException) {
            self::expectException(InvalidVersionString::class);
        }

        $strict = true;
        $output = Next::run($version, $strict);

        self::assertStringContainsString('major=' . $expectedMajor, $output, 'major');
        self::assertStringContainsString('minor=' . $expectedMinor, $output, 'minor');
        self::assertStringContainsString('patch=' . $expectedPatch, $output, 'patch');
        self::assertStringContainsString('v_major=v' . $expectedMajor, $output, 'v_major');
        self::assertStringContainsString('v_minor=v' . $expectedMinor, $output, 'v_minor');
        self::assertStringContainsString('v_patch=v' . $expectedPatch, $output, 'v_patch');
    }

    /** @return iterable<string, array<string>> */
    public static function provideMonorepoTags(): iterable
    {
        yield 'no prefix' => ['v1.28.0', '', '1.28.1'];
        yield 'component' => ['component/v1.28.0', 'component/', '1.28.1'];
        yield 'component without v' => ['component/1.28.0', 'component/', '1.28.1'];
        yield 'component pre-release' => ['component/v1.28.0-alpha', 'component/', '1.28.0'];
        yield 'nested component' => ['packages/component/v1.28.0', 'packages/component/', '1.28.1'];
        yield 'all allowed characters' => ['@Scope/my_component-2.x+y/v1.28.0', '@Scope/my_component-2.x+y/', '1.28.1'];
    }

    #[Test]
    #[DataProvider('provideMonorepoTags')]
    public function monorepoTag(string $tag, string $expectedPrefix, string $expectedPatch): void
    {
        $expectedOutput = implode("\n", [
            'major=2.0.0',
            'minor=1.29.0',
            'v_major=v2.0.0',
            'v_minor=v1.29.0',
            'patch=' . $expectedPatch,
            'v_patch=v' . $expectedPatch,
            'prefix=' . $expectedPrefix,
            '',
        ]);

        self::assertSame($expectedOutput, Next::run($tag, true));
        self::assertSame($expectedOutput, Next::run($tag, false));
    }

    #[Test]
    public function partialVersionInMonorepoTag(): void
    {
        self::assertStringContainsString("minor=1.29.0\n", Next::run('my-component.v2/v1.28', false));
        self::assertStringContainsString("prefix=my-component.v2/\n", Next::run('my-component.v2/v1.28', false));

        self::expectException(InvalidVersionString::class);

        Next::run('my-component.v2/v1.28', true);
    }

    /** @return iterable<string, array<string>> */
    public static function provideInvalidMonorepoTags(): iterable
    {
        yield 'extra output' => ["component\nmajor=9.9.9/v1.28.0"];
        yield 'newline before the slash' => ["component\n/v1.28.0"];
        yield 'command substitution' => ['$(id)/v1.28.0'];
        yield 'backticks' => ['`id`/v1.28.0'];
        yield 'command separator' => ['component;id/v1.28.0'];
        yield 'space' => ['my component/v1.28.0'];
        yield 'nothing before the slash' => ['/v1.28.0'];
        yield 'empty path segment' => ['packages//v1.28.0'];
        yield 'no version' => ['component/'];
        yield 'version before the slash' => ['v1.28.0/component'];
        yield 'newline after the version' => ["component/v1.28.0\n/component"];
    }

    #[Test]
    #[DataProvider('provideInvalidMonorepoTags')]
    public function invalidMonorepoTag(string $tag): void
    {
        self::expectException(InvalidVersionString::class);

        Next::run($tag, false);
    }

    #[Test]
    public function impossibleVersion(): void
    {
        self::expectException(InvalidVersionString::class);

        Next::run('as$#%$^&*()__dsa.dsasda.sdasdadsadsa', false);
    }
}
