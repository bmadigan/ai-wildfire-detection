# Wildfire Alert System

![Wildfire AI Alert System Dashboard](public/assets/dashboard-email-alert.png)

An intelligent wildfire detection and notification system that automatically monitors NASA satellite fire data and sends targeted alerts to protect critical infrastructure and natural resources.

## The Problem

Wildfires pose a critical threat to communities, infrastructure, and natural resources. While NASA's FIRMS (Fire Information for Resource Management System) provides real-time satellite fire detection data globally, the raw data requires significant processing to become actionable intelligence. Organizations need a system that:

- **Automatically ingests and processes** thousands of satellite fire detections
- **Monitors specific assets** (parks, substations, communities) for nearby fire threats
- **Intelligently assesses severity** based on distance, fire intensity, and confidence levels
- **Generates contextual alerts** using historical fire data for better decision-making
- **Delivers timely notifications** to the right people when fires threaten their assets

## The Solution

This system bridges the gap between raw satellite data and actionable wildfire intelligence:

1. **Automated Data Pipeline**: Ingests NASA FIRMS CSV files, validates, deduplicates, and normalizes fire detection events
2. **Smart Asset Monitoring**: Track any location with configurable alert radii (parks, substations, communities, etc.)
3. **RAG-Enhanced Alerts**: Uses Retrieval-Augmented Generation to provide context from similar historical fires
4. **Severity Classification**: Multi-factor scoring (distance, fire radiative power, confidence, asset category)
5. **Template-Based Narratives**: Clear, consistent alert messages with grounded citations
6. **Email Notifications**: Automated delivery to asset contacts with detailed detection information

## Technology Stack

**Backend**
- Laravel 12 (PHP 8.4) - Web framework and API
- SQLite + sqlite-vec - Database with vector similarity search
- Python 3.13 + bmadigan/overpass - PHP-Python bridge for AI operations (embeddings, semantic search)

**Frontend**
- React 19 + Inertia.js v2 - SPA without API overhead
- TypeScript - Type safety
- Tailwind CSS v4 - Utility-first styling
- Wayfinder - Type-safe routing

**AI/ML**
- Hash-based embeddings (384-dim) for Python 3.13 compatibility
- Cosine similarity search for RAG context retrieval
- Groundedness validation with citation checking

**Data Source**
- NASA FIRMS - Fire Information for Resource Management System
- Real-time satellite fire detections from MODIS and VIIRS instruments

## How It Works

### High-Level Flow

```
NASA FIRMS Data → Ingest & Validate → Normalize & Index → Generate Embeddings
                                                                    ↓
Email Notifications ← Compose Alerts ← Match Assets ← Quality Classification
```

### Detailed Process

1. **Data Ingestion** (`php artisan data:pull`)
   - Reads NASA FIRMS CSV files
   - Validates satellite detection data (coordinates, confidence, FRP, timestamps)
   - Deduplicates using source keys
   - Stores raw events with full metadata

2. **Event Normalization** (`php artisan data:normalize`)
   - Assigns quality buckets (high/med/low) based on confidence and FRP
   - Computes 5-character geohash for spatial indexing
   - Generates explanatory text describing each detection
   - Links normalized events to raw data

3. **Vector Embedding** (`php artisan data:index`)
   - Converts event descriptions to 384-dimensional vectors
   - Uses Python via Overpass bridge for embedding generation
   - Stores vectors in SQLite with sqlite-vec extension
   - Enables semantic search for RAG

4. **Alert Generation** (`php artisan alerts:run`)
   - Finds qualifying events (confidence ≥ threshold, FRP ≥ threshold)
   - Computes distance to all active assets using Haversine formula
   - Filters events within asset alert radii
   - Searches similar historical events for context (RAG)
   - Calculates severity score (multi-factor: distance, FRP, confidence, category)
   - Composes alert narrative with template + citations
   - Validates groundedness (citation accuracy)
   - Creates alert records and queues email notifications

### Key Features

- **Idempotent Processing**: Commands can be run multiple times safely
- **Batch Operations**: Configurable batch sizes for memory efficiency
- **Quality Scoring**: Multi-factor assessment for reliable alerts
- **RAG Context**: Historical fire data enhances alert narratives
- **Citation Tracking**: Every fact in alerts is traceable to source events
- **Queue Workers**: Asynchronous alert generation and email delivery
- **Observability**: AI audit logs track all operations with metrics

## Features

- **NASA FIRMS Data Ingestion**: Automated CSV file processing with validation, deduplication, and checkpointing
- **Event Normalization**: Quality bucket assignment, geohash computation, and explanatory text generation
- **Vector Embeddings**: Text-to-vector conversion for semantic search using Python
- **Asset Management**: Monitor parks, substations, depots with customizable alert policies
- **Smart Alerts**: RAG-powered alert composition with template-based narratives
- **Full-Stack UI**: React + Inertia.js dashboard with real-time stats and CRUD operations
- **SQLite + sqlite-vec**: Efficient vector storage and similarity search

## Quick Start

### Requirements

- PHP 8.4+
- Node.js 18+
- Composer
- Python 3.13
- SQLite 3.x

### Installation

1. **Install dependencies**:
```bash
composer install
npm install
```

2. **Setup environment and database**:
```bash
cp .env.example .env
php artisan key:generate
php artisan migrate
```

3. **Build frontend assets**:
```bash
npm run build
```

4. **Run the demo** (optional - loads sample data and generates alerts):
```bash
# Start the application
php artisan serve

# In another terminal, start queue workers
php artisan queue:work

# Visit http://localhost:8000 and click "Run Demo"
# Or via command line:
php artisan demo:run
```

### Using Real NASA FIRMS Data

1. **Download FIRMS data** from https://firms.modaps.eosdis.nasa.gov/
   - Select MODIS or VIIRS
   - Choose CSV format
   - Download for your region and time period

2. **Create some assets to monitor**:
```bash
# Via web UI: http://localhost:8000/assets/create
# Or seed sample California assets:
php artisan db:seed --class=CanadianAssetSeeder
```

3. **Run the data pipeline**:
```bash
# Ingest raw CSV files
php artisan data:pull --dir=/path/to/firms/csvs

# Normalize events (assign quality scores, compute geohashes)
php artisan data:normalize

# Generate vector embeddings for RAG
php artisan data:index

# Generate and send alerts (with queue workers running)
php artisan alerts:run --confidence=70 --frp=10
```

4. **Access the application**:
   - Local: http://localhost:8000
   - With Herd: http://wildfire.test

## Web Interface

The application provides a full-featured web dashboard:

- **Dashboard**: System overview with event counts, alert statistics, recent runs, and latest alerts
- **Assets**: Create and manage monitored locations with customizable alert radii
- **Events**: Browse NASA FIRMS fire detections with quality classifications and metadata
- **Alerts**: View generated alerts with severity levels, narratives, and citations
- **Vectors**: Semantic search interface for RAG - find similar historical fire events

Each page includes an informational box at the bottom explaining its purpose and usage.

## Architecture

### Database Schema

- **events_raw**: Raw NASA FIRMS data with deduplication
- **events_idx**: Normalized events with quality buckets and geohashes
- **vectors**: Embedding storage for RAG search
- **assets**: Monitored locations with alert policies
- **alerts**: Generated alerts with template-based narratives and citations
- **runs**: Command execution tracking with metrics

### Actions Pattern

All business logic is encapsulated in reusable Action classes:

- `ComputeSourceKey`: Generate deduplication hash
- `ValidateCsvRow`: Validate NASA FIRMS data
- `IngestLocalCsv`: Stream and batch insert CSV files
- `NormalizeRawEvent`: Derive quality buckets and geohashes
- `EmbedText`: Generate vector embeddings via Overpass Python bridge
- `ComposeAlertNarrative`: Template-based alert composition with severity calculation

### Vector Search

SQLite-vec integration for efficient similarity search:
- Binary embedding storage
- Cosine similarity search
- Top-K retrieval for RAG context

## Configuration

### Alert Settings

Edit `config/wildfire.php` to customize alert behavior:

```php
'alerts' => [
    'min_confidence' => 70,           // Minimum detection confidence (%)
    'min_frp' => 10.0,                // Minimum fire radiative power (MW)
    'severity_distance_threshold' => [
        'high' => 10,                  // < 10km = high severity
        'med' => 25,                   // 10-25km = med severity
    ],
],

'rag' => [
    'enabled' => true,
    'top_k' => 10,                     // Number of similar events to retrieve
    'min_similarity' => 0.3,           // Minimum cosine similarity threshold
],
```

### Asset Categories

Configure category-specific alert policies:

```php
'categories' => [
    'park' => ['priority' => 'high', 'email_required' => true],
    'substation' => ['priority' => 'critical', 'email_required' => true],
    'depot' => ['priority' => 'medium', 'email_required' => true],
],
```

### Python AI Service (via Overpass)

The system uses [bmadigan/overpass](https://github.com/bmadigan/overpass) to bridge Laravel and Python for AI operations.

Configure in `.env`:

```env
OVERPASS_SCRIPT_PATH=/path/to/python/main.py  # Default: python/main.py
OVERPASS_TIMEOUT=30                            # Execution timeout in seconds
WILDFIRE_EMBEDDING_MODEL=all-MiniLM-L6-v2     # Model name (for logging)
WILDFIRE_EMBEDDING_DIMENSIONS=384              # Vector dimensions
```

**Note**: The current implementation uses hash-based embeddings for Python 3.13 compatibility. For production ML embeddings with sentence-transformers, use Python 3.11 or lower.

## Development

### Run Tests
```bash
# Note: Tests not included per project requirements
```

### Code Formatting
```bash
vendor/bin/pint
```

### Check Database
```bash
php artisan db:show
sqlite3 database/database.sqlite "SELECT COUNT(*) FROM events_raw;"
```

## Sample Data

The seeder includes 8 California locations:
- Yosemite National Park
- PG&E Substations
- Cal Fire Depots
- Lake Tahoe, Sequoia, Mount Shasta
- Joshua Tree National Park

## Project Structure

```
app/
├── Actions/           # Business logic (Events, Vectors, Assets, Alerts)
├── Console/Commands/  # Artisan commands (data:pull, data:normalize, etc)
├── Http/Controllers/  # Inertia controllers
├── Models/            # Eloquent models with relationships
└── Services/          # SqliteVecService, AiAuditLogger, BedrockService

resources/js/
├── Layouts/           # AppLayout with navigation
├── Pages/             # React pages (Dashboard, Assets, Events, Alerts)
└── Components/        # Reusable React components

database/
├── migrations/        # Schema definitions
└── seeders/           # Sample data seeders

python/
├── main.py            # Overpass entry point for AI operations
└── operations.py      # Embedding, search, and moderation logic
```

## Command Reference

### Data Pipeline Commands

| Command | Description | Common Options |
|---------|-------------|----------------|
| `data:pull` | Ingest NASA FIRMS CSV files | `--dir=/path/to/csvs` `--pattern="*.csv"` `--dry-run` |
| `data:normalize` | Normalize raw events into indexed format | `--batch=1000` `--limit=10000` |
| `data:index` | Generate vector embeddings for RAG | `--batch=100` `--force` |
| `alerts:run` | Generate and send wildfire alerts | `--confidence=70` `--frp=10` `--send` |
| `demo:run` | Load demo data and generate sample alerts | (none) |
| `demo:clear` | Clear all demo data from database | (none) |

### Database Commands

| Command | Description |
|---------|-------------|
| `db:seed --class=CanadianAssetSeeder` | Seed sample Canadian assets |
| `db:seed --class=DemoSeeder` | Load complete demo dataset (events + assets) |

### Queue Commands

| Command | Description |
|---------|-------------|
| `queue:work` | Process queued jobs (alerts, emails) |
| `queue:listen` | Process queue in development mode with auto-reload |

## Alert Email Example

When a fire is detected near a monitored asset, the system sends a detailed email notification:

```
Subject: Wildfire detection near Mount Shasta Wilderness: MED at 28 km

WILDFIRE ALERT NOTIFICATION
================================

MED SEVERITY ALERT

Asset: Mount Shasta Wilderness
Category: park
Distance: 28 km

DETECTION DETAILS
------------------
Location: 41.6619°, -122.1949°
Time: 2025-10-02 14:59 UTC
Confidence: 79%
Fire Radiative Power: 24.1 MW
Instrument: VIIRS on NOAA-21

ALERT NARRATIVE
----------------
⚠️ WILDFIRE ALERT - MED SEVERITY

A wildfire has been detected approximately 28.02 km from Mount Shasta Wilderness...

RECOMMENDED ACTIONS:
• Monitor fire activity for changes in size or direction
• Brief response teams and ensure readiness
• Review evacuation and protection plans
```

## Production Considerations

### Performance

- **Batch Processing**: Configure batch sizes based on available memory
- **Queue Workers**: Run multiple workers for concurrent alert generation
- **Database Indexing**: Indexes on lat/lon, geohash, timestamps for fast queries
- **Vector Search**: sqlite-vec provides efficient cosine similarity search

### Scalability

- **SQLite Limits**: Suitable for 10,000s of events per day; consider PostgreSQL for larger scale
- **Embeddings**: Hash-based is fast but lower quality; use sentence-transformers for production
- **Asset Count**: System tested with 100s of assets; pagination available for larger counts

### Security

- **Email Validation**: Contact emails validated before sending
- **Rate Limiting**: Configure in `config/wildfire.php` to prevent email flooding
- **Data Validation**: All NASA FIRMS inputs validated against schema
- **SQL Injection**: Protected via Eloquent ORM parameterized queries

## Troubleshooting

### sqlite-vec Extension Not Loading

If you see "WARNING: sqlite-vec extension could not be loaded":

- Vector search will be skipped (alerts still generate)
- Download sqlite-vec from https://github.com/asg017/sqlite-vec
- Place in database/extensions/ directory
- Update .env: `SQLITE_VEC_PATH=/path/to/vec0.so`

### Queue Workers Not Processing

Ensure queue workers are running:
```bash
php artisan queue:work --tries=3 --timeout=90
```

For development with auto-reload:
```bash
php artisan queue:listen
```

### No Alerts Generated

Check logs and verify:
- Assets exist and are active
- Events are within asset alert radii
- Events meet confidence/FRP thresholds
- Queue workers are running

Debug with:
```bash
php artisan alerts:run --confidence=50 --frp=5 --verbose
```

## License

Proprietary - All Rights Reserved

## Acknowledgments

- **NASA FIRMS** - Fire detection data from MODIS and VIIRS satellites
- **Laravel** - Web application framework
- **sqlite-vec** - Vector similarity search extension
