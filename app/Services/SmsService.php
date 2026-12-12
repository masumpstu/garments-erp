<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;

/** Generic HTTP SMS gateway (URL template with {to} {message} {api_key} {sender}). */
class SmsService
{
    public static function template(string $key, array $vars): string
    {
        $t = (string) setting('sms_template_'.$key);
        foreach ($vars as $k => $v) {
            $t = str_replace('{'.$k.'}', (string) $v, $t);
        }

        return $t;
    }

    public static function send(?string $to, string $message): void
    {
        if (! setting('sms_enabled') || ! $to || ! setting('sms_api_url')) {
            return;
        }
        $log = SmsLog::create(['company_id' => company_id(), 'to' => $to, 'message' => $message, 'status' => 'queued']);
        try {
            $vars = ['{to}' => $to, '{message}' => $message, '{api_key}' => setting('sms_api_key'), '{sender}' => setting('sms_sender_id')];
            if (setting('sms_method') === 'POST') {
                $url = strtok(setting('sms_api_url'), '?');
                parse_str((string) parse_url(setting('sms_api_url'), PHP_URL_QUERY), $params);
                $params = array_map(fn ($v) => strtr($v, $vars), $params);
                $res = Http::timeout(10)->asForm()->post($url, $params);
            } else {
                $url = strtr(setting('sms_api_url'), array_map('urlencode', $vars));
                $res = Http::timeout(10)->get($url);
            }
            $log->update(['status' => $res->successful() ? 'sent' : 'failed', 'response' => \Str::limit($res->body(), 500)]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'response' => $e->getMessage()]);
        }
    }
}
