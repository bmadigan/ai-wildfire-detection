<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Alert Thresholds
    |--------------------------------------------------------------------------
    |
    | These are the default thresholds used when generating alerts.
    | They can be overridden per asset category or individual asset.
    |
    */

    'thresholds' => [
        'confidence_min' => env('WILDFIRE_CONFIDENCE_MIN', 70),
        'frp_min' => env('WILDFIRE_FRP_MIN', 10),
        'day_night' => env('WILDFIRE_DAY_NIGHT', null), // null means both, or 'D' or 'N'
    ],

    /*
    |--------------------------------------------------------------------------
    | Asset Category Policy Overrides
    |--------------------------------------------------------------------------
    |
    | Override default thresholds for specific asset categories.
    |
    */

    'category_policies' => [
        'park' => [
            'confidence_min' => 60,
            'frp_min' => 5,
        ],
        'substation' => [
            'confidence_min' => 80,
            'frp_min' => 15,
        ],
        'depot' => [
            'confidence_min' => 70,
            'frp_min' => 10,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | RAG Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for Retrieval-Augmented Generation (RAG) for alert composition.
    |
    */

    'rag' => [
        'top_k' => env('WILDFIRE_RAG_TOP_K', 10),
        'min_similarity' => env('WILDFIRE_RAG_MIN_SIMILARITY', 0.7),
    ],

    /*
    |--------------------------------------------------------------------------
    | LLM Provider Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for Amazon Bedrock LLM integration.
    |
    */

    'llm' => [
        'provider' => env('WILDFIRE_LLM_PROVIDER', 'bedrock'),
        'model' => env('WILDFIRE_LLM_MODEL', 'anthropic.claude-3-sonnet-20240229-v1:0'),
        'temperature' => env('WILDFIRE_LLM_TEMPERATURE', 0.3),
        'max_tokens' => env('WILDFIRE_LLM_MAX_TOKENS', 1000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Embedding Provider Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for text embedding generation.
    |
    */

    'embedding' => [
        'provider' => env('WILDFIRE_EMBEDDING_PROVIDER', 'bedrock'),
        'model' => env('WILDFIRE_EMBEDDING_MODEL', 'amazon.titan-embed-text-v1'),
        'dimensions' => env('WILDFIRE_EMBEDDING_DIMENSIONS', 1536),
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Ingestion Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for NASA FIRMS data ingestion.
    |
    */

    'ingestion' => [
        'data_directory' => env('WILDFIRE_DATA_DIR', storage_path('app/firms')),
        'batch_size' => env('WILDFIRE_BATCH_SIZE', 1000),
        'checkpoint_interval' => env('WILDFIRE_CHECKPOINT_INTERVAL', 5000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Alert Suppression Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for alert suppression windows to prevent alert fatigue.
    |
    */

    'suppression' => [
        'enabled' => env('WILDFIRE_SUPPRESSION_ENABLED', true),
        'window_hours' => env('WILDFIRE_SUPPRESSION_WINDOW', 24),
        'same_geohash' => env('WILDFIRE_SUPPRESSION_SAME_GEOHASH', true),
    ],

];