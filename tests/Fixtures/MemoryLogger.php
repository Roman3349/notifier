<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Psr\Log\AbstractLogger;
use Stringable;

final class MemoryLogger extends AbstractLogger
{

	/** @var list<array{level: mixed, message: string, context: array<mixed>}> */
	public array $records = [];

	/**
	 * @param array<mixed> $context
	 */
	public function log(mixed $level, string|Stringable $message, array $context = []): void
	{
		$this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
	}

}
