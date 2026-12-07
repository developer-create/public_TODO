<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIChatController extends Controller
{
    /**
     * Display the AI Chat interface.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('ai_chat.index');
    }

    /**
     * Send messages to OpenAI Chat API and return the response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * Send messages to selected AI API and return the response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'messages' => 'required|array',
            'messages.*.role' => 'required|string|in:user,assistant,system',
            'messages.*.content' => 'required',
            'provider' => 'nullable|string|in:openai,gemini,groq',
        ]);

        $provider = $request->input('provider', 'openai');
        $messages = $request->input('messages');

        // Ensure system instruction is present
        $hasSystem = false;
        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $hasSystem = true;
                break;
            }
        }

        $systemPrompt = 'You are a helpful, professional AI assistant integrated directly into our business management system. Help the user answer questions, draft messages, analyze business logic, or debug code. Keep your responses formatted nicely in Markdown.';

        if (!$hasSystem) {
            array_unshift($messages, [
                'role' => 'system',
                'content' => $systemPrompt
            ]);
        }

        try {
            if ($provider === 'gemini') {
                $apiKey = env('GEMINI_API_KEY');
                if (empty($apiKey)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Gemini API Key is not configured. Please add `GEMINI_API_KEY` to your `.env` file.'
                    ], 400);
                }

                // Map messages to Google Gemini structure
                $contents = [];
                $systemInstruction = null;

                foreach ($messages as $msg) {
                    if ($msg['role'] === 'system') {
                        $systemInstruction = [
                            'parts' => [
                                ['text' => is_array($msg['content']) ? $msg['content'][0]['text'] : $msg['content']]
                            ]
                        ];
                    } else {
                        $role = ($msg['role'] === 'assistant') ? 'model' : 'user';
                        $parts = [];
                        
                        if (is_array($msg['content'])) {
                            foreach ($msg['content'] as $part) {
                                if ($part['type'] === 'text') {
                                    $parts[] = ['text' => $part['text']];
                                } elseif ($part['type'] === 'image_url') {
                                    $data = $part['image_url']['url'];
                                    if (preg_match('/^data:(image\/[a-zA-Z0-9+.-]+);base64,(.+)$/', $data, $matches)) {
                                        $parts[] = [
                                            'inlineData' => [
                                                'mimeType' => $matches[1],
                                                'data' => $matches[2]
                                            ]
                                        ];
                                    }
                                }
                            }
                        } else {
                            $parts[] = ['text' => $msg['content']];
                        }

                        $contents[] = [
                            'role' => $role,
                            'parts' => $parts
                        ];
                    }
                }

                $payload = ['contents' => $contents];
                if ($systemInstruction) {
                    $payload['systemInstruction'] = $systemInstruction;
                }

                $response = Http::timeout(60)
                    ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $apiKey, $payload);

                if ($response->successful()) {
                    $data = $response->json();
                    $reply = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
                    
                    return response()->json([
                        'success' => true,
                        'reply' => $reply,
                    ]);
                }

                $errorData = $response->json();
                $errorMessage = $errorData['error']['message'] ?? 'An error occurred while calling the Gemini API.';
                Log::error('Gemini API Error: ' . json_encode($errorData));

                return response()->json([
                    'success' => false,
                    'error' => $errorMessage,
                ], $response->status());

            } elseif ($provider === 'groq') {
                $apiKey = env('GROQ_API_KEY');
                if (empty($apiKey)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Groq API Key is not configured. Please add `GROQ_API_KEY` to your `.env` file.'
                    ], 400);
                }

                // Map messages to Groq compatible structure (strip images if present)
                $groqMessages = [];
                foreach ($messages as $msg) {
                    $content = $msg['content'];
                    if (is_array($content)) {
                        $textParts = [];
                        foreach ($content as $part) {
                            if ($part['type'] === 'text') {
                                $textParts[] = $part['text'];
                            }
                        }
                        $content = implode("\n", $textParts);
                    }
                    $groqMessages[] = [
                        'role' => $msg['role'],
                        'content' => $content
                    ];
                }

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(60)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => 'llama-3.1-8b-instant',
                    'messages' => $groqMessages,
                    'temperature' => 0.7,
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $reply = $data['choices'][0]['message']['content'] ?? '';
                    
                    return response()->json([
                        'success' => true,
                        'reply' => $reply,
                    ]);
                }

                $errorData = $response->json();
                $errorMessage = $errorData['error']['message'] ?? 'An error occurred while calling the Groq API.';
                Log::error('Groq API Error: ' . json_encode($errorData));

                return response()->json([
                    'success' => false,
                    'error' => $errorMessage,
                ], $response->status());

            } else {
                // OpenAI / Default
                $apiKey = env('OPENAI_API_KEY') ?? config('openai.api_key');
                if (empty($apiKey)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'OpenAI API Key is not configured. Please add your `OPENAI_API_KEY` to the `.env` file.'
                    ], 400);
                }

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(60)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'messages' => $messages,
                    'temperature' => 0.7,
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $reply = $data['choices'][0]['message']['content'] ?? '';
                    
                    return response()->json([
                        'success' => true,
                        'reply' => $reply,
                    ]);
                }

                $errorData = $response->json();
                $errorMessage = $errorData['error']['message'] ?? 'An error occurred while calling the OpenAI API.';
                Log::error('OpenAI API Error: ' . json_encode($errorData));

                return response()->json([
                    'success' => false,
                    'error' => $errorMessage,
                ], $response->status());
            }

        } catch (\Exception $e) {
            Log::critical('AIChatController Exception: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Connection timeout or error connecting to the AI service. Details: ' . $e->getMessage(),
            ], 500);
        }
    }
}
