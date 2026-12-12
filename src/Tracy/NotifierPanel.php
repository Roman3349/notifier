<?php declare(strict_types = 1);

namespace Contributte\Notifier\Tracy;

use Tracy\Helpers;
use Tracy\IBarPanel;

/**
 * Tracy panel with messages sent by the notifier
 */
final class NotifierPanel implements IBarPanel
{

	/**
	 * @param array<string, list<string>> $transports Transport names indexed by the transports group (chatter, texter, mail)
	 */
	public function __construct(
		private readonly NotificationLogger $logger,
		private readonly array $transports = [],
	)
	{
	}

	public function getTab(): string
	{
		return Helpers::capture(function (): void {
			require __DIR__ . '/templates/tab.phtml';
		});
	}

	public function getPanel(): string
	{
		return Helpers::capture(function (): void {
			require __DIR__ . '/templates/panel.phtml';
		});
	}

	/**
	 * @return list<LoggedMessage>
	 */
	public function getMessages(): array
	{
		return $this->logger->getMessages();
	}

	/**
	 * @return array<string, list<string>>
	 */
	public function getTransports(): array
	{
		return $this->transports;
	}

}
