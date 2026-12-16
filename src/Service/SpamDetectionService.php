<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

class SpamDetectionService
{
    private const API_URL = 'https://integrate.api.nvidia.com/v1/chat/completions';

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        private ContentPolicy $contentPolicy,
        private string $nvidiaApiKey,
        private string $nvidiaModel,
    ) {
    }

    /**
     * Checks if a ticket content is spam or out of context.
     * Returns true if it's spam, false otherwise.
     */
    public function isSpam(string $title, string $description): bool
    {
        if ($this->contentPolicy->violation($title, $description) !== null) {
            return true;
        }

        if (empty($this->nvidiaApiKey) || str_contains($this->nvidiaApiKey, 'your_')) {
            $this->logger->warning('NVIDIA API key is not configured for spam detection.');
            return false;
        }

        $prompt = <<<EOT
You are an environmental community moderator. Analyze the following ticket submitted by a citizen.

Ticket Title: $title
Ticket Description: $description

A ticket should be flagged as SPAM (true) if:
1. It is clearly nonsensical or gibberish.
2. It contains offensive, hateful, or prohibited content.
3. It is COMPLETELY unrelated to environmental issues, community cleanup, or ecological protection (e.g., trying to sell a product, talking about unrelated politics, etc.).

A ticket should NOT be flagged as spam (false) if:
1. It reports an environmental issue (trash, pollution, dead trees, recycling needs).
2. It requests information about community green events.

Reply ONLY with a JSON object containing:
- "is_spam": A boolean value (true or false).
- "reason": A short one-sentence explanation for the decision.

Example: 
{
  "is_spam": false,
  "reason": "The ticket reports a valid waste accumulation issue."
}
EOT;

        try {
            $response = $this->httpClient->request('POST', self::API_URL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->nvidiaApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->nvidiaModel,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a precise environmental content moderator. Output ONLY valid JSON.'
                        ],
                        [
                            'role' => 'user',
                            'content' => $prompt
                        ]
                    ],
                    'response_format' => ['type' => 'json_object']
                ]
            ]);

            if ($response->getStatusCode() !== 200) {
                $errorBody = $response->getContent(false);
                $this->logger->error('NVIDIA API error (Spam Detection): ' . $response->getStatusCode() . ' - ' . $errorBody);
                return false;
            }

            $data = $response->toArray();
            $textResponse = $data['choices'][0]['message']['content'] ?? '{}';
            
            $this->logger->info('Spam Detection Raw Response: ' . $textResponse);

            $decoded = json_decode($textResponse, true);
            
            if (isset($decoded['is_spam'])) {
                return (bool) $decoded['is_spam'];
            }

            return false;

        } catch (\Exception $e) {
            $this->logger->error('Failed to perform spam detection: ' . $e->getMessage());
            return false;
        }
    }
}
