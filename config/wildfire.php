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
    | Python AI Service Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for local Python AI operations (embeddings, etc.).
    |
    */

    'python' => [
        'path' => env('PYTHON_PATH', 'python3'),
        'timeout' => env('PYTHON_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Embedding Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for text embedding generation using local models.
    |
    */

    'embedding' => [
        'model' => env('WILDFIRE_EMBEDDING_MODEL', 'all-MiniLM-L6-v2'),
        'dimensions' => env('WILDFIRE_EMBEDDING_DIMENSIONS', 384),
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
        'checkpoint_interval' => env('WILDFIRE_CHECKPOINT_INTERVAL', 10000),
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
