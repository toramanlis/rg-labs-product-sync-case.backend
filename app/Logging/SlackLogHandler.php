<?php

namespace App\Logging;

use Illuminate\Support\Facades\Http;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

class SlackLogHandler extends AbstractProcessingHandler
{
    public function __construct(
        protected string $webhookUrl,
        protected string $username = 'Laravel Alert',
        protected string $emoji = ':warning:',
        Level $level = Level::Debug,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    /**
     * Write the log record to Slack.
     */
    protected function write(LogRecord $record): void
    {
        $message = $this->formatMessage($record);

        Http::timeout(5)->post($this->webhookUrl, [
            'username' => $this->username,
            'icon_emoji' => $this->emoji,
            'text' => $message,
        ]);
    }

    /**
     * Format the log record into a Slack message.
     */
    protected function formatMessage(LogRecord $record): string
    {
        $level = strtoupper($record->level->name);
        $message = $record->message;
        $context = $record->context;

        $text = "*[{$level}]* {$message}\n";

        if (! empty($context)) {
            $text .= "```\n";
            foreach ($context as $key => $value) {
                if (is_array($value) || is_object($value)) {
                    $value = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                }
                $text .= "{$key}: {$value}\n";
            }
            $text .= "```";
        }

        return $text;
    }
}
