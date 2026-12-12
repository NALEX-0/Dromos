<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class SmsMessage
{
    public const MAX_LENGTH = 480;
    public const ARRIVAL_OPTIONS = [15, 30, 45];
    private const DEFAULT_ARRIVAL_TEMPLATE = 'Το όχημά μας θα φτάσει σε περίπου {minutes} λεπτά (στις {time}).';

    public static function current(): string
    {
        return DB::table('sms_settings')->where('key', 'message')->value('value')
            ?? 'Το όχημά μας πλησιάζει στη διεύθυνσή σας.';
    }

    public static function arrivalEnabled(): bool
    {
        return self::hasArrivalPlaceholder(self::template());
    }

    private static function arrivalTemplate(): string
    {
        return DB::table('sms_settings')->where('key', 'arrival_template')->value('value')
            ?? self::DEFAULT_ARRIVAL_TEMPLATE;
    }

    public static function template(): string
    {
        return self::savedTemplate() ?? (
            DB::table('sms_settings')->where('key', 'arrival_enabled')->value('value') === '1'
                ? self::arrivalTemplate()
                : self::current()
        );
    }

    private static function savedTemplate(): ?string
    {
        return DB::table('sms_settings')->where('key', 'message_template')->value('value');
    }

    public static function withoutArrival(string $template): string
    {
        return trim(implode("\n", array_filter(
            preg_split('/\R/u', $template),
            fn (string $line) => ! self::hasArrivalPlaceholder($line),
        )));
    }

    public static function hasArrivalPlaceholder(string $text): bool
    {
        return str_contains($text, '{minutes}') || str_contains($text, '{time}');
    }

    public static function render(?int $minutes): string
    {
        $template = self::template();
        if ($minutes === null) {
            return self::withoutArrival($template);
        }

        return strtr($template, [
            '{minutes}' => (string) $minutes,
            '{time}' => now('Europe/Athens')->addMinutes($minutes)->format('H:i'),
        ]);
    }

    public static function save(string $message): void
    {
        DB::table('sms_settings')->upsert(
            [
                ['key' => 'message_template', 'value' => $message],
            ],
            ['key'],
            ['value'],
        );
    }
}
