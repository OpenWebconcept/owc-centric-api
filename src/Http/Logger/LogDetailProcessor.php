<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Logger;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class LogDetailProcessor implements ProcessorInterface
{
    public function __construct(
        protected string $messageDetailLevel
    ) {
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        $context = $record->context;

        switch ($this->messageDetailLevel) {
            case MessageDetail::WHITE_BOX:
                $context['trace'] = (new \Exception())->getTraceAsString();

                break;
            case MessageDetail::GRAY_BOX:
                $context['response'] = $context['response']['body'] ?? null;

                break;
            case MessageDetail::BLACK_BOX:
                unset($context['arguments']);
                $context['response'] = $context['response']['body'] ?? null;

                break;
            case MessageDetail::URL_LOGGING:
            default:
                unset($context['arguments'], $context['response']);

                break;
        }

        return $record->with(context: $context);
    }
}
