# Wildfire Alert System

A comprehensive wildfire detection and alert system that ingests NASA FIRMS fire detection data, uses RAG (Retrieval-Augmented Generation) for contextual alert composition, and sends targeted notifications to monitored assets.

## Features

- **NASA FIRMS Data Ingestion**: Automated CSV file processing with validation, deduplication, and checkpointing
- **Event Normalization**: Quality bucket assignment, geohash computation, and explanatory text generation
- **Vector Embeddings**: Text-to-vector conversion for semantic search (Bedrock-ready)
- **Asset Management**: Monitor parks, substations, depots with customizable alert policies
- **Smart Alerts**: RAG-powered alert composition with LLM-generated narratives
- **Full-Stack UI**: React + Inertia.js dashboard with real-time stats and CRUD operations
- **SQLite + sqlite-vec**: Efficient vector storage and similarity search

## Tech Stack

- **Backend**: Laravel 12, PHP 8.4
- **Frontend**: React 19, Inertia.js v2, TypeScript, Tailwind CSS v4
- **Database**: SQLite with WAL mode + sqlite-vec extension
- **LLM**: Amazon Bedrock (placeholders ready for integration)
- **Routing**: Type-safe routing with Wayfinder

## Installation

### Requirements

- PHP 8.4+
- Node.js 18+
- Composer
- Laravel Herd (recommended) or php artisan serve
- sqlite-vec extension

### Setup

1. **Clone and install dependencies**:
```bash
cd wildfire
composer install
npm install
```

2. **Configure environment**:
```bash
cp .env.example .env
php artisan key:generate
```

3. **Run migrations**:
```bash
php artisan migrate
```

4. **Seed sample data**:
```bash
php artisan db:seed --class=AssetSeeder
```

5. **Build frontend**:
```bash
npm run build
# Or for development with HMR:
npm run dev
```

6. **Access the application**:
- With Herd: http://wildfire.test
- With artisan: http://localhost:8000

## Usage

### Data Pipeline

**1. Ingest NASA FIRMS CSV Data**:
```bash
php artisan data:pull --dir=/path/to/firms/csvs --pattern="*.csv"
# With dry-run:
php artisan data:pull --dir=/path/to/csvs --dry-run
```

**2. Normalize Raw Events**:
```bash
php artisan data:normalize --batch=1000
```

**3. Generate Vector Embeddings**:
```bash
php artisan data:index --batch=100
```

### Alert Generation

**Generate Alerts** (once Bedrock is integrated):
```bash
php artisan alerts:run --confidence=70 --frp=10 --send
```

### Web Interface

- **Dashboard**: Overview of system stats, recent runs, and alerts
- **Assets**: Manage monitored locations with CRUD operations
- **Events**: Browse normalized fire detection events
- **Alerts**: View generated alerts with severity indicators

## Architecture

### Database Schema

- **events_raw**: Raw NASA FIRMS data with deduplication
- **events_idx**: Normalized events with quality buckets and geohashes
- **vectors**: Embedding storage for RAG search
- **assets**: Monitored locations with alert policies
- **alerts**: Generated alerts with LLM narratives and citations
- **runs**: Command execution tracking with metrics

### Actions Pattern

All business logic is encapsulated in reusable Action classes:

- `ComputeSourceKey`: Generate deduplication hash
- `ValidateCsvRow`: Validate NASA FIRMS data
- `IngestLocalCsv`: Stream and batch insert CSV files
- `NormalizeRawEvent`: Derive quality buckets and geohashes
- `EmbedText`: Generate vector embeddings (Bedrock placeholder)

### Vector Search

SQLite-vec integration for efficient similarity search:
- Binary embedding storage
- Cosine similarity search
- Top-K retrieval for RAG context

## Configuration

Edit `config/wildfire.php` to customize:

- Alert thresholds (confidence, FRP)
- Category-specific policies
- RAG settings (top-k, min similarity)
- LLM provider and model selection
- Data ingestion batch sizes
- Alert suppression windows

## Bedrock Integration

To integrate Amazon Bedrock:

1. Install the Prism/Bedrock package (user-provided)
2. Configure credentials in `.env`:
```env
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-west-2
```

3. Update `app/Actions/Vectors/EmbedText.php` to replace mock embedding
4. Implement `app/Services/BedrockService.php` for LLM calls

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
└── Services/          # SqliteVecService, BedrockService

resources/js/
├── Layouts/           # AppLayout with navigation
├── Pages/             # React pages (Dashboard, Assets, Events, Alerts)
└── Components/        # Reusable React components

database/
├── migrations/        # Schema definitions
└── seeders/           # Sample data seeders
```

## Commands Reference

| Command | Description |
|---------|-------------|
| `data:pull` | Ingest NASA FIRMS CSV files |
| `data:normalize` | Normalize raw events into indexed format |
| `data:index` | Generate vector embeddings |
| `alerts:run` | Generate and send alerts |
| `db:seed --class=AssetSeeder` | Seed sample assets |

## License

Proprietary - All Rights Reserved

## Support

For issues or questions, check:
- `IMPLEMENTATION_STATUS.md` for progress tracking
- `PROJECT_TASKS.md` for detailed task breakdown
- `docs/prd.md` for full product requirements