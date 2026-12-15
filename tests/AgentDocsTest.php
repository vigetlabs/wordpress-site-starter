<?php
/**
 * Tests for the agent instruction files.
 *
 * @package ComposerScripts
 */

namespace Viget\ComposerScripts\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * AgentDocsTest
 */
class AgentDocsTest extends TestCase {

	private const ROOT = __DIR__ . '/..';

	private const WRAPPERS = [
		'.claude/skills/viget-block-generator/SKILL.md',
		'.codex/skills/viget-block-generator/SKILL.md',
		'.cursor/skills/viget-block-generator/SKILL.md',
		'.github/skills/viget-block-generator/SKILL.md',
	];

	public function testSkillWrappersMatch(): void {
		$expected = file_get_contents( self::ROOT . '/' . self::WRAPPERS[0] );

		foreach ( self::WRAPPERS as $wrapper ) {
			$this->assertFileExists( self::ROOT . '/' . $wrapper );
			$this->assertSame( $expected, file_get_contents( self::ROOT . '/' . $wrapper ), "$wrapper differs from " . self::WRAPPERS[0] );
		}
	}

	public function testSkillWrapperPointsToBlocksGuide(): void {
		$this->assertStringContainsString( 'wp-content/themes/<theme-slug>/blocks/AGENTS.md', file_get_contents( self::ROOT . '/' . self::WRAPPERS[0] ) );
		$this->assertFileExists( self::ROOT . '/wp-content/themes/wp-starter/blocks/AGENTS.md' );
	}

	#[DataProvider( 'agentFiles' )]
	public function testRelativeLinksResolve( string $file ): void {
		preg_match_all( '#\]\(([^)\s]+)\)#', file_get_contents( self::ROOT . '/' . $file ), $matches );

		foreach ( $matches[1] as $link ) {
			if ( preg_match( '#^(https?:|mailto:|\#)#', $link ) ) {
				continue;
			}

			$path = dirname( self::ROOT . '/' . $file ) . '/' . strtok( $link, '#' );
			$this->assertFileExists( $path, "$file links to missing $link" );
		}
	}

	public static function agentFiles(): array {
		return [
			'root'   => [ 'AGENTS.md' ],
			'blocks' => [ 'wp-content/themes/wp-starter/blocks/AGENTS.md' ],
		];
	}
}
