<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiController extends Controller
{
    public function generateProductSeo(Request $request)
    {
        $request->validate([
            'product_name' => 'required|string|max:255',
        ]);

        $productName = $request->product_name;
        set_time_limit(120);

        $prompt = "Actúa como un experto en SEO y Copywriting para una tienda online de licencias y software. Genera el contenido para un producto llamado '{$productName}'. 
Requisitos estrictos:
- Devuelve la respuesta en formato JSON exacto sin markdown (nada de ```json).
- El JSON debe tener exactamente 3 claves: 'description', 'meta_title' y 'meta_description'.
- 'description': Descripción detallada y persuasiva del producto, de al menos 200 palabras, usando etiquetas HTML. Debes estructurar el contenido utilizando encabezados SEO (<h2> y <h3>) para separar las secciones. Es OBLIGATORIO que incluyas una sección dedicada a los requisitos del producto bajo un título que empiece por 'Requisitos' adaptado al tipo de producto (ej: '<h2>Requisitos del Sistema</h2>' para software/sistemas, '<h2>Requisitos de la Cuenta</h2>' para cuentas/suscripciones de streaming tipo Netflix, o simplemente '<h2>Requisitos</h2>' para gift cards o licencias generales).
- Además, para optimizar el SEO interno de la tienda, debes insertar de forma natural entre 1 y 2 enlaces internos HTML (<a href=\"/productos\">...</a>) usando textos de anclaje (anchor text) persuasivos que inviten a explorar más productos (ej: 'catálogo de productos', 'nuestras licencias', 'otros softwares').
- Usa listas (<ul>, <li>) si es necesario, y <strong> para resaltar palabras clave. (IMPORTANTE: NO uses la etiqueta <h1>, ya que está reservada para el título principal de la página).
- 'meta_title': Título SEO máximo de 60 caracteres.
- 'meta_description': Descripción SEO máximo de 160 caracteres.
Ejemplo de salida:
{
  \"description\": \"<p>Descubre el poder de <strong>{$productName}</strong>...</p>\",
  \"meta_title\": \"Comprar {$productName} al mejor precio\",
  \"meta_description\": \"Adquiere {$productName} con entrega inmediata y garantía. Las mejores ofertas en licencias de software originales.\"
}";

        return $this->completeJsonPrompt($prompt, 'description', 60);
    }

    public function generateBlogSeo(Request $request)
    {
        set_time_limit(120);

        $request->validate([
            'blog_title' => 'required|string|max:255',
        ]);

        $blogTitle = $request->blog_title;

        $prompt = "Actúa como un experto en SEO y Copywriting para un blog de tecnología y licencias de software. Escribe un artículo completo, profesional y optimizado para el título: '{$blogTitle}'.
Requisitos estrictos:
- Devuelve la respuesta en formato JSON exacto sin markdown.
- El JSON debe tener exactamente 4 claves: 'content', 'excerpt', 'meta_title' y 'meta_description'.
- 'content': El contenido completo del artículo del blog (mínimo 600 palabras). ESTRICTAMENTE DEBE INCLUIR ETIQUETAS HTML REALES. Usa <p> para todos los párrafos. Usa <h2> y <h3> para estructurar. Usa <ul> y <li> para listas. Usa <strong> para negritas y palabras clave importantes. NO devuelvas texto plano. Es OBLIGATORIO que el contenido sea código HTML válido listo para insertarse en un <div>.
- 'excerpt': Un resumen corto del artículo, muy persuasivo para invitar a leer (máximo 150 caracteres).
- 'meta_title': Título SEO máximo de 60 caracteres.
- 'meta_description': Descripción SEO máximo de 160 caracteres.
Ejemplo de salida:
{
  \"content\": \"<p>Si alguna vez te has preguntado...</p><h2>Primer paso</h2><p>...</p>\",
  \"excerpt\": \"Descubre los mejores consejos para dominar esto hoy mismo.\",
  \"meta_title\": \"{$blogTitle} | Guía Definitiva\",
  \"meta_description\": \"Aprende todo lo necesario sobre {$blogTitle} con nuestra guía paso a paso. Optimiza tu equipo ahora.\"
}";

        return $this->completeJsonPrompt($prompt, 'content', 90);
    }

    private function completeJsonPrompt(string $prompt, string $requiredKey, int $timeout): \Illuminate\Http\JsonResponse
    {
        $provider = Setting::get('ai_provider', 'gemini') ?: 'gemini';
        $isDeepSeek = $provider === 'deepseek';
        $providerName = $isDeepSeek ? 'DeepSeek' : 'Gemini';
        $apiKey = Setting::get($isDeepSeek ? 'deepseek_api_key' : 'gemini_api_key');

        if (! $apiKey) {
            return response()->json([
                'success' => false,
                'message' => "Por favor configura tu API Key de {$providerName} en Configuración -> Integraciones primero.",
            ], 400);
        }

        try {
            $client = Http::withoutVerifying()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout($timeout);

            if ($isDeepSeek) {
                $response = $client->withToken($apiKey)
                    ->post('https://api.deepseek.com/chat/completions', [
                        'model' => 'deepseek-chat',
                        'messages' => [
                            ['role' => 'system', 'content' => 'Eres un experto en SEO y Copywriting. Responde únicamente con JSON válido, sin markdown.'],
                            ['role' => 'user', 'content' => $prompt],
                        ],
                        'temperature' => 0.7,
                        'response_format' => ['type' => 'json_object'],
                    ]);
                $text = $response->successful()
                    ? ($response->json()['choices'][0]['message']['content'] ?? null)
                    : null;
            } else {
                $response = $client->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['temperature' => 0.7],
                ]);
                $text = $response->successful()
                    ? ($response->json()['candidates'][0]['content']['parts'][0]['text'] ?? null)
                    : null;
            }

            if ($response->successful() && is_string($text)) {
                $cleaned = preg_replace('/^```json\s*/i', '', trim($text));
                $cleaned = trim((string) preg_replace('/\s*```$/i', '', (string) $cleaned));
                $start = strpos($cleaned, '{');
                $end = strrpos($cleaned, '}');

                if ($start !== false && $end !== false && $end >= $start) {
                    $data = json_decode(substr($cleaned, $start, $end - $start + 1), true);
                    if (is_array($data) && isset($data[$requiredKey])) {
                        return response()->json([
                            'success' => true,
                            'data' => $data,
                        ]);
                    }
                }

                Log::error("AI ({$providerName}) Parsing Error:", [
                    'json_error' => json_last_error_msg(),
                    'text_snippet' => substr($cleaned, 0, 500),
                ]);
            } elseif (! $response->successful()) {
                Log::error("AI ({$providerName}) Request Error:", [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                $apiError = $response->json('error.message') ?? $response->json('message');
                if (is_string($apiError) && $apiError !== '') {
                    return response()->json([
                        'success' => false,
                        'message' => "Error de {$providerName} ({$response->status()}): {$apiError}",
                    ], 500);
                }
            }

            return response()->json([
                'success' => false,
                'message' => "Error al procesar la respuesta de {$providerName}. Por favor intenta de nuevo.",
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Error de conexión con {$providerName}: " . $e->getMessage(),
            ], 500);
        }
    }
}
