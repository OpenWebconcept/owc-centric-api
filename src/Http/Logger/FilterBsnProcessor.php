<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Logger;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Masks every number that passes the 'elfproef' in the message, context and extra
 * data of a log record. Every request to the Centric Dataplatform contains a BSN
 * in its $filter, so this processor must be pushed onto every logger that
 * receives request URLs or response bodies.
 */
class FilterBsnProcessor implements ProcessorInterface
{
    public const MASK = 'XXXXXXXXX';

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->filterBsn($record->message),
            context: $this->filterArray($record->context),
            extra: $this->filterArray($record->extra),
        );
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    public function filterArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = $this->filterBsn($value);
            } elseif (is_array($value)) {
                $data[$key] = $this->filterArray($value);
            }
        }

        return $data;
    }

    /**
     * Digit runs longer than nine digits are scanned with a sliding window, since a BSN in a
     * URL-encoded filter is directly preceded by digits (e.g. %27900251682%27). Masking a
     * false positive in a log is acceptable, leaking a BSN is not.
     */
    public function filterBsn(string $input): string
    {
        return (string) preg_replace_callback(
            '/\d{8,}/',
            fn (array $match) => $this->maskRun($match[0]),
            $input
        );
    }

    protected function maskRun(string $run): string
    {
        if (strlen($run) <= 9) {
            return $this->isBsn($run) ? self::MASK : $run;
        }

        for ($offset = 0; $offset <= strlen($run) - 9; $offset++) {
            if ($this->isBsn(substr($run, $offset, 9))) {
                $run = substr_replace($run, self::MASK, $offset, 9);
                $offset += 8;
            }
        }

        return $run;
    }

    protected function isBsn(string $input): bool
    {
        $digits = str_split(str_pad($input, 9, '0', STR_PAD_LEFT));

        // Elfproef
        $total = 0;
        foreach ($digits as $i => $number) {
            $total += (int) $number * (9 - $i) * ((9 - $i) === 1 ? -1 : 1);
        }

        return ($total % 11) === 0;
    }
}
