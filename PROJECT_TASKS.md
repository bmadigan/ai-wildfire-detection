# Wildfire-Near-Me — Project Tasks

> **Source of Truth**: This document tracks all implementation tasks for the Wildfire Alert System.
> **Status**: Updated 2025-09-29
> **Stack**: Laravel 12, React 19, Inertia.js v2, shadcn-ui, SQLite + sqlite-vec, Wayfinder, Prism/Bedrock

---

## Task Status Legend
- 🔲 **Pending** - Not started
- 🔄 **In Progress** - Currently being worked on
- ✅ **Complete** - Finished and verified
- 🚫 **Blocked** - Waiting on dependency or decision

---

## Phase 1: Foundation & Database Setup

### 1.1 Database Schema & Migrations

#### 1.1.1 Create `events_raw` Migration 🔲
**File**: `database/migrations/YYYY_MM_DD_000001_create_events_raw_table.php`

**Schema**:
- `id` (primary key)
- `source_key` (unique, indexed) - Hash of acq_date/time/lat/lon/satellite/instrument
- `filename` (indexed) - Origin CSV file
- `row_number` - Row number in source file
- `acq_timestamp` (indexed) - UTC timestamp
- `lat`, `lon` (decimal 10,7) - Coordinates
- `satellite`, `instrument`, `version` - Metadata
- `confidence_num` (indexed) - Normalized confidence 0-100
- `frp` (float, indexed) - Fire Radiative Power
- `daynight` (char 1) - 'D' or 'N'
- `misc_json` (nullable) - Passthrough for unknown columns
- `ingested_at` (timestamp)

**Indexes**:
- Unique: `source_key`
- Single: `filename`, `acq_timestamp`, `confidence_num`, `frp`
- Composite: `(acq_timestamp, confidence_num)`, `(lat, lon)`

**Acceptance**:
- [ ] Migration runs successfully
- [ ] All indexes created
- [ ] Foreign keys work with sqlite

---

#### 1.1.2 Create `events_idx` Migration 🔲
**File**: `database/migrations/YYYY_MM_DD_000002_create_events_idx_table.php`

**Schema**:
- `id` (primary key, fk→events_raw)
- `geohash5` (indexed) - 5-character geohash
- `quality_bucket` (enum: low/med/high, indexed)
- `text_explainer` (text) - Concatenation for RAG (instrument/satellite/version/notes)
- `distance_cache_json` (nullable) - Optional cached distances
- `indexed_at` (timestamp)

**Indexes**:
- Foreign key: `id → events_raw.id`
- Single: `geohash5`, `quality_bucket`

**Acceptance**:
- [ ] Migration runs successfully
- [ ] Foreign key constraint works
- [ ] All indexes created

---

#### 1.1.3 Create `vectors` Migration 🔲
**File**: `database/migrations/YYYY_MM_DD_000003_create_vectors_table.php`

**Schema**:
- `id` (primary key)
- `source_event_id` (fk→events_idx, indexed)
- `source_text` (text) - Original text that was embedded
- `embedding` (blob) - sqlite-vec binary format
- `meta_json` (json) - Metadata (instrument/satellite/version)
- `indexed_at` (timestamp)

**Notes**:
- Use sqlite-vec extension for vector operations
- Store embeddings as packed floats: `pack('f*', ...$embeddingArray)`

**Acceptance**:
- [ ] Migration runs successfully
- [ ] sqlite-vec extension loaded
- [ ] Can insert and query vectors

---

#### 1.1.4 Create `assets` Migration 🔲
**File**: `database/migrations/YYYY_MM_DD_000004_create_assets_table.php`

**Schema**:
- `id` (primary key)
- `name` (string)
- `lat`, `lon` (decimal 10,7)
- `radius_km_default` (integer)
- `category` (enum: park, substation, depot, etc., indexed)
- `policy_json` (json, nullable) - Threshold overrides
- `contact_email` (string)
- `active` (boolean, indexed, default true)
- `created_at`, `updated_at`

**Indexes**:
- Single: `active`, `category`
- Composite: `(lat, lon)`

**Acceptance**:
- [ ] Migration runs successfully
- [ ] JSON casting works
- [ ] All indexes created

---

#### 1.1.5 Create `alerts` Migration 🔲
**File**: `database/migrations/YYYY_MM_DD_000005_create_alerts_table.php`

**Schema**:
- `id` (primary key)
- `event_id` (fk→events_idx, indexed)
- `asset_id` (fk→assets, nullable, indexed)
- `severity` (enum: low/med/high, indexed)
- `distance_km` (float)
- `explanation_text` (text) - LLM narrative
- `citations_json` (json) - Array of citation objects
- `structured_json` (json) - When/where/actions
- `email_status` (enum: queued/sent/failed, indexed)
- `token_usage` (integer)
- `latency_ms` (integer)
- `created_at`

**Indexes**:
- Foreign keys: `event_id`, `asset_id`
- Single: `severity`, `email_status`
- Composite: `(event_id, asset_id)` - Unique for idempotency

**Acceptance**:
- [ ] Migration runs successfully
- [ ] Foreign keys work
- [ ] Unique constraint prevents duplicate alerts

---

#### 1.1.6 Create `runs` Migration 🔲
**File**: `database/migrations/YYYY_MM_DD_000006_create_runs_table.php`

**Schema**:
- `id` (primary key)
- `command` (enum: data:pull, data:normalize, data:index, alerts:run, indexed)
- `params_json` (json) - Includes per-file checkpoints
- `started_at`, `finished_at` (timestamps)
- `row_counts_json` (json) - read/written/new/skipped/rejects
- `error_json` (json, nullable)
- `cost_usd_est` (decimal, nullable)
- `latency_ms_p50` (integer, nullable)
- `latency_ms_p95` (integer, nullable)

**Indexes**:
- Single: `command`, `started_at`

**Acceptance**:
- [ ] Migration runs successfully
- [ ] JSON columns work
- [ ] Can query by command and date

---

### 1.2 Eloquent Models

#### 1.2.1 Create `EventRaw` Model 🔲
**File**: `app/Models/EventRaw.php`

**Requirements**:
- Use `Model::unguard()`
- Cast `misc_json` to array
- Cast `acq_timestamp`, `ingested_at` to datetime
- Relationship: `hasOne(EventIdx::class)`

**Acceptance**:
- [ ] Model created with proper casts
- [ ] Relationship works

---

#### 1.2.2 Create `EventIdx` Model 🔲
**File**: `app/Models/EventIdx.php`

**Requirements**:
- Use `Model::unguard()`
- Cast `distance_cache_json` to array
- Relationship: `belongsTo(EventRaw::class, 'id')`
- Relationship: `hasOne(Vector::class, 'source_event_id')`
- Relationship: `hasMany(Alert::class, 'event_id')`

**Acceptance**:
- [ ] Model created with proper casts
- [ ] All relationships work

---

#### 1.2.3 Create `Vector` Model 🔲
**File**: `app/Models/Vector.php`

**Requirements**:
- Use `Model::unguard()`
- Cast `meta_json` to array
- Relationship: `belongsTo(EventIdx::class, 'source_event_id')`

**Acceptance**:
- [ ] Model created with proper casts
- [ ] Relationship works

---

#### 1.2.4 Create `Asset` Model 🔲
**File**: `app/Models/Asset.php`

**Requirements**:
- Use `Model::unguard()`
- Cast `policy_json` to array
- Cast `active` to boolean
- Cast `lat`, `lon` to decimal:7
- Relationship: `hasMany(Alert::class)`
- Scope: `active()` for filtering active assets

**Acceptance**:
- [ ] Model created with proper casts
- [ ] Relationship works
- [ ] Scope works

---

#### 1.2.5 Create `Alert` Model 🔲
**File**: `app/Models/Alert.php`

**Requirements**:
- Use `Model::unguard()`
- Cast `citations_json`, `structured_json` to array
- Relationship: `belongsTo(EventIdx::class, 'event_id')`
- Relationship: `belongsTo(Asset::class)`

**Acceptance**:
- [ ] Model created with proper casts
- [ ] All relationships work

---

#### 1.2.6 Create `Run` Model 🔲
**File**: `app/Models/Run.php`

**Requirements**:
- Use `Model::unguard()`
- Cast `params_json`, `row_counts_json`, `error_json` to array
- Cast `started_at`, `finished_at` to datetime

**Acceptance**:
- [ ] Model created with proper casts
- [ ] Date casting works

---

### 1.3 SQLite + sqlite-vec Setup

#### 1.3.1 Configure SQLite with WAL Mode 🔲
**File**: `config/database.php`

**Requirements**:
- Enable WAL mode for better concurrency
- Enable foreign key constraints
- Set proper timeout values

**Acceptance**:
- [ ] WAL mode enabled
- [ ] Foreign keys work

---

#### 1.3.2 Load sqlite-vec Extension 🔲
**File**: `app/Providers/AppServiceProvider.php` or dedicated service

**Requirements**:
- Load sqlite-vec extension on connection
- Verify extension is available
- Add helper methods for vector operations

**Acceptance**:
- [ ] Extension loads without errors
- [ ] Can perform vector operations

---

#### 1.3.3 Create SqliteVecService 🔲
**File**: `app/Services/SqliteVecService.php`

**Methods**:
- `storeVector(int $eventId, array $embedding, array $metadata): int`
- `searchVectors(array $queryVector, int $topK = 10): array`
- `packEmbedding(array $floats): string`
- `unpackEmbedding(string $blob): array`

**Acceptance**:
- [ ] Service created
- [ ] Can store vectors
- [ ] Can search with cosine similarity
- [ ] Proper packing/unpacking

---

## Phase 2: Data Ingestion Pipeline

### 2.1 CSV Ingestion Actions

#### 2.1.1 Create `ComputeSourceKey` Action 🔲
**File**: `app/Actions/Events/ComputeSourceKey.php`

**Method**: `run(array $row): string`

**Logic**:
- Hash `{acq_date}{acq_time}{lat}{lon}{satellite}{instrument}`
- Use MD5 or SHA256
- Return consistent hash string

**Acceptance**:
- [ ] Generates consistent hashes
- [ ] Same input always produces same hash

---

#### 2.1.2 Create `ValidateCsvRow` Action 🔲
**File**: `app/Actions/Events/ValidateCsvRow.php`

**Method**: `run(array $row, array $headers): array`

**Logic**:
- Check required columns present
- Validate lat/lon ranges
- Validate date/time formats
- Return `['valid' => bool, 'errors' => array]`

**Acceptance**:
- [ ] Validates required columns
- [ ] Catches invalid coordinates
- [ ] Returns proper error messages

---

#### 2.1.3 Create `IngestLocalCsv` Action 🔲
**File**: `app/Actions/Events/IngestLocalCsv.php`

**Method**: `run(string $filepath, array $options = []): array`

**Options**:
- `batch_size` (default 1000)
- `checkpoint` (nullable, for resuming)
- `dry_run` (boolean)

**Logic**:
- Open CSV file
- Stream rows in chunks
- Validate each row
- Compute source_key
- Upsert to events_raw (idempotent)
- Track stats (rows read/written/skipped/rejects)
- Support checkpointing

**Return**:
```php
[
    'rows_read' => int,
    'rows_written' => int,
    'rows_skipped' => int,
    'rejects' => array,
]
```

**Acceptance**:
- [ ] Ingests CSV successfully
- [ ] Handles large files with streaming
- [ ] Dedupes by source_key
- [ ] Captures rejects
- [ ] Supports checkpointing

---

#### 2.1.4 Create `data:pull` Command 🔲
**File**: `app/Console/Commands/DataPullCommand.php`

**Signature**:
```
data:pull
  {--dir= : Directory containing CSV files}
  {--pattern=*.csv : File pattern to match}
  {--max-rows=50000 : Batch size}
  {--dry-run : Validate only}
```

**Logic**:
- Enumerate CSV files matching pattern
- For each file, call `IngestLocalCsv::run()`
- Record run in `runs` table
- Display progress and stats
- Handle errors gracefully

**Acceptance**:
- [ ] Command runs successfully
- [ ] Processes multiple files
- [ ] Records run stats
- [ ] Handles errors

---

### 2.2 Data Normalization

#### 2.2.1 Create `NormalizeRawEvent` Action 🔲
**File**: `app/Actions/Events/NormalizeRawEvent.php`

**Method**: `run(EventRaw $event): EventIdx`

**Logic**:
- Derive `quality_bucket` from confidence_num (low: <50, med: 50-80, high: >80)
- Compute `geohash5` from lat/lon
- Build `text_explainer`: "{instrument} on {satellite} (version {version})"
- Create or update `events_idx` record

**Acceptance**:
- [ ] Normalizes events correctly
- [ ] Quality buckets assigned properly
- [ ] Geohash computed correctly
- [ ] Text explainer built

---

#### 2.2.2 Create `data:normalize` Command 🔲
**File**: `app/Console/Commands/DataNormalizeCommand.php`

**Signature**:
```
data:normalize
  {--batch=1000 : Batch size}
  {--from-id= : Start from specific raw event ID}
```

**Logic**:
- Query `events_raw` for unprocessed rows (not in events_idx)
- Batch process via `NormalizeRawEvent::run()`
- Record run in `runs` table
- Display progress

**Acceptance**:
- [ ] Command runs successfully
- [ ] Processes all unindexed events
- [ ] Records run stats

---

### 2.3 Vector Embedding & Indexing

#### 2.3.1 Create `EmbedText` Action 🔲
**File**: `app/Actions/Vectors/EmbedText.php`

**Method**: `run(string $text): array`

**Logic**:
- Call embedding API (Bedrock Titan or Cohere)
- Return array of floats (embedding vector)
- Handle API errors
- Cache if appropriate

**Acceptance**:
- [ ] Embeds text successfully
- [ ] Returns proper float array
- [ ] Handles errors

---

#### 2.3.2 Create `data:index` Command 🔲
**File**: `app/Console/Commands/DataIndexCommand.php`

**Signature**:
```
data:index
  {--batch=100 : Batch size}
  {--from-id= : Start from specific idx event ID}
```

**Logic**:
- Query `events_idx` for unvectorized rows (not in vectors)
- For each, call `EmbedText::run($event->text_explainer)`
- Store in `vectors` table via `SqliteVecService`
- Record run in `runs` table

**Acceptance**:
- [ ] Command runs successfully
- [ ] Embeds all unindexed events
- [ ] Stores vectors properly

---

## Phase 3: Alert Generation Pipeline

### 3.1 Geospatial & Event Rules

#### 3.1.1 Create `ComputeNearestAssets` Action 🔲
**File**: `app/Actions/Assets/ComputeNearestAssets.php`

**Method**: `run(EventIdx $event): Collection`

**Logic**:
- Fetch all active assets
- Compute great-circle distance (Haversine) from event to each asset
- Filter assets within their `radius_km_default`
- Return collection sorted by distance

**Acceptance**:
- [ ] Computes distances correctly
- [ ] Returns only assets within radius
- [ ] Sorted by distance

---

#### 3.1.2 Create `SelectNewQualifyingEvents` Action 🔲
**File**: `app/Actions/Events/SelectNewQualifyingEvents.php`

**Method**: `run(array $thresholds, ?Carbon $since = null): Collection`

**Parameters**:
- `thresholds`: `['confidence' => 70, 'frp' => 10, 'daynight' => null]`
- `since`: Last run watermark (from `runs` table)

**Logic**:
- Query `events_idx` for new events since watermark
- Apply threshold filters (confidence, FRP, day/night)
- Exclude events already alerted
- Return qualifying events

**Acceptance**:
- [ ] Filters events correctly
- [ ] Respects thresholds
- [ ] Only new events since last run

---

### 3.2 RAG Context Building

#### 3.2.1 Create `SearchVectors` Action 🔲
**File**: `app/Actions/Vectors/SearchVectors.php`

**Method**: `run(array $queryVector, int $topK = 10): Collection`

**Logic**:
- Use sqlite-vec to find top-k similar vectors
- Return matched vectors with similarity scores
- Include source text and metadata

**Acceptance**:
- [ ] Searches vectors correctly
- [ ] Returns top-k results
- [ ] Includes similarity scores

---

#### 3.2.2 Create `BuildRagContext` Action 🔲
**File**: `app/Actions/Vectors/BuildRagContext.php`

**Method**: `run(EventIdx $event, Asset $asset, array $topK): string`

**Logic**:
- Format event facts (time, lat/lon, confidence, FRP)
- Format asset facts (name, category, radius, policy)
- Format retrieved narratives from top-k vectors
- Build context string for LLM prompt

**Acceptance**:
- [ ] Builds context correctly
- [ ] Includes all relevant facts
- [ ] Formats for LLM consumption

---

### 3.3 Alert Composition

#### 3.3.1 Create BedrockService 🔲
**File**: `app/Services/BedrockService.php`

**Methods**:
- `generateText(string $prompt, array $options = []): string`
- `embed(string $text): array`

**Logic**:
- Use Prism/Bedrock package
- Support multiple models (Titan, Cohere, Llama, Mistral)
- Handle API errors
- Track token usage and latency

**Acceptance**:
- [ ] Generates text successfully
- [ ] Embeds text successfully
- [ ] Tracks metrics
- [ ] Handles errors

---

#### 3.3.2 Create `ComposeAlertNarrative` Action 🔲
**File**: `app/Actions/Alerts/ComposeAlertNarrative.php`

**Method**: `run(EventIdx $event, Asset $asset, string $ragContext): array`

**Prompt Contract**:
- System: "Produce grounded, concise risk guidance. Every factual claim must cite source_event_ids."
- Include event facts, asset policy, RAG context
- Expect response with `explanation_text`, `severity`, `citations[]`, `actions[]`

**Return**:
```php
[
    'explanation_text' => string,
    'severity' => 'low|med|high',
    'citations' => array,
    'actions' => array,
    'token_usage' => int,
    'latency_ms' => int,
]
```

**Acceptance**:
- [ ] Calls LLM successfully
- [ ] Returns structured response
- [ ] Tracks token usage
- [ ] Includes citations

---

#### 3.3.3 Create `EvaluateGroundedness` Action 🔲
**File**: `app/Actions/Alerts/EvaluateGroundedness.php`

**Method**: `run(array $alertData, EventIdx $event): array`

**Logic**:
- Check that all citations reference valid event IDs
- Verify claims are supported by event facts
- Return `['grounded' => bool, 'issues' => array]`

**Acceptance**:
- [ ] Validates citations
- [ ] Detects unsupported claims
- [ ] Returns clear issues

---

### 3.4 Alert Delivery

#### 3.4.1 Create `SendAlertEmail` Action 🔲
**File**: `app/Actions/Alerts/SendAlertEmail.php`

**Method**: `run(Alert $alert, Asset $asset): bool`

**Email Format**:
- Subject: `Wildfire detection near {AssetName}: {Severity} at {Distance} km`
- Body: Explanation text with citations, structured data, actions
- Footer: Token usage, latency, policy version

**Acceptance**:
- [ ] Sends email successfully
- [ ] Proper formatting
- [ ] Includes all required fields

---

#### 3.4.2 Create `GenerateAlert` Action 🔲
**File**: `app/Actions/Alerts/GenerateAlert.php`

**Method**: `run(EventIdx $event, Asset $asset, array $thresholds): ?Alert`

**Logic**:
1. Check if alert already exists (idempotency)
2. Compute distance
3. Build RAG context via `BuildRagContext`
4. Compose narrative via `ComposeAlertNarrative`
5. Evaluate groundedness via `EvaluateGroundedness`
6. If grounded, create Alert record
7. Return Alert or null if failed

**Acceptance**:
- [ ] Creates alerts correctly
- [ ] Idempotent (no duplicates)
- [ ] Skips if not grounded

---

#### 3.4.3 Create `alerts:run` Command 🔲
**File**: `app/Console/Commands/AlertsRunCommand.php`

**Signature**:
```
alerts:run
  {--confidence=70 : Confidence threshold}
  {--frp=10 : FRP threshold}
  {--send : Send emails immediately}
```

**Logic**:
1. Get last run watermark from `runs` table
2. Select new qualifying events via `SelectNewQualifyingEvents`
3. For each event:
   - Find nearest assets via `ComputeNearestAssets`
   - Generate alert for each asset via `GenerateAlert`
   - If `--send`, send email via `SendAlertEmail`
4. Record run stats in `runs` table

**Acceptance**:
- [ ] Command runs successfully
- [ ] Generates alerts for qualifying events
- [ ] Sends emails when flag set
- [ ] Records run stats

---

## Phase 4: React Frontend (Inertia + shadcn-ui)

### 4.1 Core Setup

#### 4.1.1 Install shadcn-ui Components 🔲

**Components to install**:
- `button`, `card`, `input`, `label`, `textarea`, `select`
- `table`, `dialog`, `alert`, `badge`, `separator`
- `tabs`, `dropdown-menu`, `tooltip`, `pagination`

**Command**:
```bash
npx shadcn-ui@latest add button card input label ...
```

**Acceptance**:
- [ ] All components installed
- [ ] Theme configured in tailwind.config

---

#### 4.1.2 Setup Wayfinder 🔲

**Steps**:
1. Install: `composer require laravel/wayfinder`
2. Publish config: `php artisan vendor:publish --provider="Laravel\Wayfinder\WayfinderServiceProvider"`
3. Generate routes: `php artisan wayfinder:generate`

**Acceptance**:
- [ ] Wayfinder installed
- [ ] Route helpers generated
- [ ] Type-safe routing works in React

---

#### 4.1.3 Create AppLayout 🔲
**File**: `resources/js/Layouts/AppLayout.tsx`

**Requirements**:
- Header with navigation
- Links to Dashboard, Assets, Alerts, Events, Alert Rules, Vectors, Models, Evals
- Use Wayfinder for routes
- Responsive design

**Acceptance**:
- [ ] Layout created
- [ ] Navigation works
- [ ] Responsive

---

#### 4.1.4 Create TypeScript Type Definitions 🔲
**Files**:
- `resources/js/types/models.d.ts` - All model interfaces
- `resources/js/types/index.d.ts` - Page props, globals

**Models to define**:
- EventRaw, EventIdx, Vector, Asset, Alert, Run

**Acceptance**:
- [ ] All types defined
- [ ] TypeScript compilation works
- [ ] Autocomplete in IDE

---

### 4.2 Dashboard

#### 4.2.1 Create DashboardController 🔲
**File**: `app/Http/Controllers/DashboardController.php`

**Method**: `index()`

**Data to pass**:
```php
[
    'runs' => Run::latest()->take(10)->get(),
    'stats' => [
        'total_events' => EventRaw::count(),
        'total_alerts' => Alert::count(),
        'alerts_sent' => Alert::where('email_status', 'sent')->count(),
        'alerts_pending' => Alert::where('email_status', 'queued')->count(),
    ],
    'recentAlerts' => Alert::with(['event', 'asset'])
        ->latest()
        ->take(5)
        ->get(),
]
```

**Acceptance**:
- [ ] Controller created
- [ ] Returns proper data
- [ ] Route defined

---

#### 4.2.2 Create Dashboard Page 🔲
**File**: `resources/js/Pages/Dashboard.tsx`

**Sections**:
- Stats cards (total events, alerts sent, pending)
- Recent runs table
- Recent alerts table
- Local files panel (files discovered/processed)

**Acceptance**:
- [ ] Page created
- [ ] Displays all stats
- [ ] Tables work

---

### 4.3 Assets Management

#### 4.3.1 Create AssetController 🔲
**File**: `app/Http/Controllers/AssetController.php`

**Methods**:
- `index()` - List all assets
- `create()` - Show create form
- `store(CreateAssetRequest)` - Create asset
- `show(Asset)` - Show asset detail
- `edit(Asset)` - Show edit form
- `update(UpdateAssetRequest, Asset)` - Update asset

**Acceptance**:
- [ ] Controller created
- [ ] All methods implemented
- [ ] Routes defined

---

#### 4.3.2 Create Asset FormRequests 🔲
**Files**:
- `app/Http/Requests/CreateAssetRequest.php`
- `app/Http/Requests/UpdateAssetRequest.php`

**Validation Rules**:
- name: required, string, max:255
- lat: required, numeric, between:-90,90
- lon: required, numeric, between:-180,180
- radius_km_default: required, integer, min:1
- category: required, in:park,substation,depot
- policy_json: nullable, array
- contact_email: required, email
- active: boolean

**Acceptance**:
- [ ] FormRequests created
- [ ] Validation works
- [ ] Error messages clear

---

#### 4.3.3 Create Asset Actions 🔲
**Files**:
- `app/Actions/Assets/CreateAsset.php`
- `app/Actions/Assets/UpdateAsset.php`
- `app/Actions/Assets/DeleteAsset.php`

**Acceptance**:
- [ ] Actions created
- [ ] Business logic encapsulated
- [ ] Used in controller

---

#### 4.3.4 Create Assets Pages 🔲
**Files**:
- `resources/js/Pages/Assets/Index.tsx` - List view
- `resources/js/Pages/Assets/Create.tsx` - Create form
- `resources/js/Pages/Assets/Edit.tsx` - Edit form
- `resources/js/Pages/Assets/Show.tsx` - Detail view

**Requirements**:
- Use shadcn-ui components
- Use Inertia useForm for forms
- Use Wayfinder for routes
- Show asset details, nearby events
- Display alerts for asset

**Acceptance**:
- [ ] All pages created
- [ ] CRUD works end-to-end
- [ ] Forms handle errors

---

#### 4.3.5 Create AssetCard Component 🔲
**File**: `resources/js/Components/AssetCard.tsx`

**Requirements**:
- Display asset name, coordinates, radius, category, status
- Use shadcn Card, Badge
- Clickable to show detail

**Acceptance**:
- [ ] Component created
- [ ] Displays correctly
- [ ] Reusable

---

### 4.4 Events Explorer

#### 4.4.1 Create EventController 🔲
**File**: `app/Http/Controllers/EventController.php`

**Methods**:
- `index()` - List events with filters (paginated)
- `show(EventIdx)` - Show event detail

**Filters**:
- date_from, date_to
- quality_bucket
- daynight
- min_confidence

**Acceptance**:
- [ ] Controller created
- [ ] Pagination works
- [ ] Filters work
- [ ] Routes defined

---

#### 4.4.2 Create Events Pages 🔲
**Files**:
- `resources/js/Pages/Events/Index.tsx` - List with filters
- `resources/js/Pages/Events/Show.tsx` - Detail view

**Requirements**:
- Table with time, lat/lon, confidence, FRP, satellite/instrument
- Filters for date range, quality, day/night
- Detail shows: raw data, nearest assets, "Would Alert?" dry-run
- Use shadcn Table, Select, Input

**Acceptance**:
- [ ] Pages created
- [ ] Filters work
- [ ] Detail shows all info

---

#### 4.4.3 Create EventRow Component 🔲
**File**: `resources/js/Components/EventRow.tsx`

**Requirements**:
- Display event data in table row
- Show badges for quality, day/night
- Clickable to show detail

**Acceptance**:
- [ ] Component created
- [ ] Displays correctly

---

### 4.5 Alerts

#### 4.5.1 Create AlertController 🔲
**File**: `app/Http/Controllers/AlertController.php`

**Methods**:
- `index()` - List alerts with filters
- `show(Alert)` - Show alert detail

**Filters**:
- severity
- asset_id
- email_status
- date_from, date_to

**Acceptance**:
- [ ] Controller created
- [ ] Filters work
- [ ] Routes defined

---

#### 4.5.2 Create Alerts Pages 🔲
**Files**:
- `resources/js/Pages/Alerts/Index.tsx` - List with filters
- `resources/js/Pages/Alerts/Show.tsx` - Detail view

**Requirements**:
- Table: severity, asset, distance, timestamp, email status
- Filters: severity, asset, status, date
- Detail: narrative with inline citations, structured fields, token/cost, provider

**Acceptance**:
- [ ] Pages created
- [ ] Filters work
- [ ] Citations displayed

---

#### 4.5.3 Create AlertTable Component 🔲
**File**: `resources/js/Components/AlertTable.tsx`

**Requirements**:
- Display alerts in table
- Sortable columns
- Show badges for severity, email status
- Use shadcn Table, Badge

**Acceptance**:
- [ ] Component created
- [ ] Sortable
- [ ] Reusable

---

#### 4.5.4 Create CitationChip Component 🔲
**File**: `resources/js/Components/CitationChip.tsx`

**Requirements**:
- Display citation as chip/badge
- Link to event detail
- Show event ID, timestamp, confidence

**Acceptance**:
- [ ] Component created
- [ ] Links work
- [ ] Displays correctly

---

### 4.6 Alert Rules

#### 4.6.1 Create AlertRulesController 🔲
**File**: `app/Http/Controllers/AlertRulesController.php`

**Methods**:
- `index()` - Show current rules
- `update(UpdateAlertRulesRequest)` - Update rules

**Data**:
- Global defaults (confidence, FRP, day/night, suppression)
- Category overrides
- Asset-specific overrides

**Acceptance**:
- [ ] Controller created
- [ ] Can view/update rules
- [ ] Route defined

---

#### 4.6.2 Create Alert Rules Page 🔲
**File**: `resources/js/Pages/AlertRules/Index.tsx`

**Requirements**:
- Form to edit global defaults
- Table showing category overrides
- Table showing asset overrides
- Precedence explainer: global → category → asset

**Acceptance**:
- [ ] Page created
- [ ] Can edit rules
- [ ] Precedence clear

---

### 4.7 Vectors & RAG

#### 4.7.1 Create VectorController 🔲
**File**: `app/Http/Controllers/VectorController.php`

**Methods**:
- `index()` - Show vector stats, semantic search interface

**Data**:
- Total vectors count
- Instrument/satellite distribution
- Search functionality

**Acceptance**:
- [ ] Controller created
- [ ] Stats computed
- [ ] Route defined

---

#### 4.7.2 Create Vectors Page 🔲
**File**: `resources/js/Pages/Vectors/Index.tsx`

**Requirements**:
- Display vector stats
- Semantic search box
- Results: top-k with snippet and source event

**Acceptance**:
- [ ] Page created
- [ ] Search works
- [ ] Results display

---

#### 4.7.3 Create VectorSearch Component 🔲
**File**: `resources/js/Components/VectorSearch.tsx`

**Requirements**:
- Input for search query
- Display top-k results with similarity scores
- Link to source events

**Acceptance**:
- [ ] Component created
- [ ] Search functional
- [ ] Results clear

---

### 4.8 Models & Costs

#### 4.8.1 Create ModelConfigController 🔲
**File**: `app/Http/Controllers/ModelConfigController.php`

**Methods**:
- `index()` - Show current config
- `update(UpdateModelConfigRequest)` - Update config

**Data**:
- Provider selection (Titan/Cohere/Llama/Mistral)
- Temperature, max tokens
- Cost/latency tallies

**Acceptance**:
- [ ] Controller created
- [ ] Can view/update config
- [ ] Route defined

---

#### 4.8.2 Create Models Page 🔲
**File**: `resources/js/Pages/Models/Index.tsx`

**Requirements**:
- Form to select provider, temperature, max tokens
- Display live cost/latency tallies
- Warnings for overruns

**Acceptance**:
- [ ] Page created
- [ ] Can change config
- [ ] Stats displayed

---

### 4.9 Evals & Guardrails

#### 4.9.1 Create EvalController 🔲
**File**: `app/Http/Controllers/EvalController.php`

**Methods**:
- `index()` - Show golden-set cases
- `store(CreateEvalRequest)` - Create new eval case
- `run()` - Run evals

**Acceptance**:
- [ ] Controller created
- [ ] Can manage evals
- [ ] Routes defined

---

#### 4.9.2 Create Evals Page 🔲
**File**: `resources/js/Pages/Evals/Index.tsx`

**Requirements**:
- Table: golden-set cases (should/shouldn't alert)
- Form to add new case
- Button to run evals
- Display pass/fail results
- Red-team prompts catalog

**Acceptance**:
- [ ] Page created
- [ ] Can manage evals
- [ ] Can run evals

---

### 4.10 Run Metrics

#### 4.10.1 Create RunMetrics Component 🔲
**File**: `resources/js/Components/RunMetrics.tsx`

**Requirements**:
- Display run stats (rows read/written/skipped/rejects)
- Show latency (p50/p95)
- Show cost estimate
- Per-file checkpoints table

**Acceptance**:
- [ ] Component created
- [ ] Displays all metrics
- [ ] Reusable

---

## Phase 5: Integration & Configuration

### 5.1 Bedrock Integration

#### 5.1.1 Install Prism/Bedrock Package 🔲
**Note**: User will provide package and docs

**Steps**:
1. Install package
2. Configure credentials
3. Test connection

**Acceptance**:
- [ ] Package installed
- [ ] Credentials configured
- [ ] Can call Bedrock

---

#### 5.1.2 Implement BedrockService 🔲
**File**: `app/Services/BedrockService.php`

**See task 3.3.1**

---

### 5.2 Email Configuration

#### 5.2.1 Configure Mail Driver 🔲
**File**: `.env`

**Options**:
- SMTP for production
- Log for development

**Acceptance**:
- [ ] Mail driver configured
- [ ] Can send test email

---

#### 5.2.2 Create Alert Email Mailable 🔲
**File**: `app/Mail/AlertEmail.php`

**Requirements**:
- Blade template with alert narrative
- Citations, structured data, actions
- Footer with token usage, latency

**Acceptance**:
- [ ] Mailable created
- [ ] Template renders correctly
- [ ] Can send test email

---

### 5.3 Configuration Files

#### 5.3.1 Create Wildfire Config 🔲
**File**: `config/wildfire.php`

**Settings**:
- Default thresholds (confidence, FRP)
- Suppression windows
- RAG settings (top-k, min similarity)
- Provider defaults

**Acceptance**:
- [ ] Config file created
- [ ] All settings present
- [ ] Can be overridden in .env

---

## Phase 6: Operational Features

### 6.1 Checkpoint & Resume

#### 6.1.1 Implement Per-File Checkpointing 🔲

**Logic**:
- Store checksum, processed_bytes, last_row_source_key in runs.params_json
- On restart, check if file changed (checksum)
- If unchanged, resume from last position
- If changed, reprocess with dedupe

**Acceptance**:
- [ ] Checkpointing works
- [ ] Can resume mid-file
- [ ] Handles file changes

---

### 6.2 Error Handling

#### 6.2.1 Implement Reject Logging 🔲

**Logic**:
- Invalid CSV rows logged to runs.row_counts_json.rejects
- Display in UI (Dashboard, Run detail)
- Preview sample rejects

**Acceptance**:
- [ ] Rejects logged
- [ ] Displayed in UI

---

#### 6.2.2 Implement File Quarantine 🔲

**Logic**:
- After N failures, move file to storage/app/firms/_quarantine/
- Record in runs.params_json.quarantined_files
- Display in UI

**Acceptance**:
- [ ] Quarantine works
- [ ] Files moved
- [ ] Displayed in UI

---

### 6.3 Dry-Run Mode

#### 6.3.1 Add Dry-Run to Commands 🔲

**Commands**:
- data:pull --dry-run
- alerts:run --dry-run

**Logic**:
- Validate without persisting
- Display what would happen
- Show stats

**Acceptance**:
- [ ] Dry-run works for all commands
- [ ] No data persisted
- [ ] Stats displayed

---

## Phase 7: Documentation & Polish

### 7.1 README

#### 7.1.1 Create README.md 🔲
**File**: `README.md`

**Sections**:
- Project overview
- Architecture diagram
- Setup instructions
- Usage guide (commands, UI)
- Configuration reference
- Troubleshooting

**Acceptance**:
- [ ] README complete
- [ ] Clear instructions
- [ ] Examples provided

---

### 7.2 Seed Data

#### 7.2.1 Create Asset Seeder 🔲
**File**: `database/seeders/AssetSeeder.php`

**Data**:
- 5-10 sample assets (parks, substations, depots)
- Realistic coordinates
- Varied categories and policies

**Acceptance**:
- [ ] Seeder created
- [ ] Sample data realistic
- [ ] Can be run multiple times

---

### 7.3 Code Quality

#### 7.3.1 Run Laravel Pint 🔲

**Command**:
```bash
vendor/bin/pint --dirty
```

**Acceptance**:
- [ ] All PHP files formatted
- [ ] No style violations

---

#### 7.3.2 Run TypeScript Type Check 🔲

**Command**:
```bash
npm run type-check
```

**Acceptance**:
- [ ] No TypeScript errors
- [ ] All types valid

---

## Acceptance Criteria (Overall)

### Data Pipeline
- [ ] `data:pull` ingests local CSVs with checkpoints
- [ ] `events_raw` deduped by source_key
- [ ] `events_idx` derives buckets/geohash/explainer
- [ ] `vectors` stores only explanatory text; cosine top-k works

### Alerts
- [ ] `alerts:run` triggers on new qualifying detections inside geofences
- [ ] Emails contain narrative + citations + structured fields
- [ ] Citations reference valid event IDs

### UI
- [ ] Dashboard shows runs, latencies, token usage, golden-set results
- [ ] All 8 screens functional (Dashboard, Assets, Alerts, Events, Alert Rules, Vectors, Models, Evals)
- [ ] Provider swap works (≥2 Bedrock providers)

### Guardrails
- [ ] No uncited claims allowed
- [ ] Red-team and regression sets wired

---

## Notes

- **No Authentication**: This project intentionally excludes authentication per PRD
- **No Tests**: This project intentionally excludes tests per PRD
- **Bedrock Package**: User will provide Prism/Bedrock package and documentation
- **Sample FIRMS Data**: User should provide sample CSV files for testing

---

## Task Dependencies

```mermaid
graph TD
    A[Phase 1: Database] --> B[Phase 2: Ingestion]
    B --> C[Phase 3: Alerts]
    A --> D[Phase 4: Frontend]
    C --> D
    D --> E[Phase 5: Integration]
    E --> F[Phase 6: Operations]
    F --> G[Phase 7: Polish]
```

---

**Last Updated**: 2025-09-29
**Status**: All tasks defined, ready for implementation