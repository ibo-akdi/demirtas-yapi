<?php
declare(strict_types=1);

namespace App\Ai;

use App\Core\Env;

/** OpenAI uyumlu sohbet API istemcisi (Groq, Gemini OpenAI-uyumlu uç noktası, OpenRouter...). */
final class LlmClient
{
    private static $mock = null;

    public static function setMock(?callable $fn): void
    {
        self::$mock = $fn;
    }

    public static function configured(): bool
    {
        return self::$mock !== null || (string) Env::get('LLM_API_KEY', '') !== '';
    }

    public static function chat(array $messages, bool $json = false): string
    {
        if (self::$mock) {
            return (self::$mock)($messages, $json);
        }
        $body = [
            'model' => Env::get('LLM_MODEL', 'llama-3.3-70b-versatile'),
            'messages' => $messages,
            'temperature' => 0,
            'max_tokens' => 1200,
        ];
        if ($json) {
            $body['response_format'] = ['type' => 'json_object'];
        }
        $ch = curl_init(rtrim(Env::get('LLM_BASE_URL', 'https://api.groq.com/openai/v1'), '/') . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 40,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . Env::get('LLM_API_KEY')],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false || $code >= 400) {
            throw new \RuntimeException("LLM API hatası ($code): " . ($err ?: mb_substr((string) $res, 0, 300)));
        }
        $d = json_decode((string) $res, true);
        return (string) ($d['choices'][0]['message']['content'] ?? '');
    }

    /** Yanıttan ilk JSON nesnesini çıkarır (model kod bloğuna sarsa bile). */
    public static function extractJson(string $text): ?array
    {
        $text = trim($text);
        $d = json_decode($text, true);
        if (is_array($d)) {
            return $d;
        }
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $d = json_decode($m[0], true);
            return is_array($d) ? $d : null;
        }
        return null;
    }
}
