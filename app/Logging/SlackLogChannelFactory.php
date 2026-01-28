<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Illuminate\Support\Facades\App;
use Monolog\Level;
use Monolog\Logger as MonologLogger;
use Psr\Log\LoggerInterface;

class SlackLogChannelFactory
{
    public function __invoke(array $config): LoggerInterface
    {
        $webhookUrl = $config['url'] ?? env('LOG_SLACK_WEBHOOK_URL');
        $username = $config['username'] ?? env('LOG_SLACK_USERNAME', 'Laravel Alert');
        $emoji = $config['emoji'] ?? env('LOG_SLACK_EMOJI', ':warning:');
        $level = Level::fromName($config['level'] ?? 'debug');

        if (empty($webhookUrl)) {
            throw new \InvalidArgumentException('Slack webhook URL is required for alert_log channel');
        }

        $handler = new SlackLogHandler($webhookUrl, $username, $emoji, $level);
        $monolog = new MonologLogger('alert_log');
        $monolog->pushHandler($handler);

        return new Logger($monolog, App::make('log')->getEventDispatcher());
    }
}
