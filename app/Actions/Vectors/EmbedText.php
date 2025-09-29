<?php

declare(strict_types=1);

namespace App\Actions\Vectors;

/**
 * EmbedText Action
 *
 * Generates vector embeddings for text using Amazon Bedrock.
 * TODO: Replace with actual Bedrock API call once package is provided.
 */
class EmbedText
{
    /**
     * Embed text into a vector representation.
     *
     * @return array<int, float>
     */
    public function run(string $text): array
    {
        // TODO: Replace this placeholder with actual Bedrock embedding call
        // Example: return $this->bedrockService->embed($text);

        // For now, return a mock embedding vector (1536 dimensions like OpenAI ada-002)
        // This allows the system to be tested before Bedrock integration
        return $this->generateMockEmbedding($text);
    }

    /**
     * Generate a mock embedding for testing purposes.
     * TODO: Remove this method once Bedrock integration is complete.
     *
     * @return array<int, float>
     */
    protected function generateMockEmbedding(string $text): array
    {
        // Generate deterministic mock embedding based on text hash
        // This ensures same text always gets same embedding for testing
        $hash = md5($text);
        $seed = hexdec(substr($hash, 0, 8));

        mt_srand($seed);

        $embedding = [];
        for ($i = 0; $i < 1536; $i++) {
            $embedding[] = (mt_rand() / mt_getrandmax()) * 2 - 1; // Range: -1 to 1
        }

        // Normalize to unit vector
        $magnitude = sqrt(array_sum(array_map(fn ($x) => $x * $x, $embedding)));
        if ($magnitude > 0) {
            $embedding = array_map(fn ($x) => $x / $magnitude, $embedding);
        }

        return $embedding;
    }
}
