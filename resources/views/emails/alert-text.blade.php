WILDFIRE ALERT NOTIFICATION
================================

{{ strtoupper($alert->severity) }} SEVERITY ALERT

Asset: {{ $asset->name }}
Category: {{ $asset->category }}
Distance: {{ round($alert->distance_km, 1) }} km

@php
    $event = $alert->eventIdx;
    $eventRaw = $event->eventRaw;
@endphp

DETECTION DETAILS
-----------------
Location: {{ $eventRaw->lat }}°, {{ $eventRaw->lon }}°
Time: {{ $eventRaw->acq_timestamp->format('Y-m-d H:i') }} UTC
Confidence: {{ $eventRaw->confidence_num }}%
Fire Radiative Power: {{ $eventRaw->frp }} MW
Instrument: {{ $eventRaw->instrument }} on {{ $eventRaw->satellite }}


ALERT NARRATIVE
---------------
{{ $alert->explanation_text }}


@if(isset($alert->structured_json['actions']) && count($alert->structured_json['actions']) > 0)
RECOMMENDED ACTIONS
-------------------
@foreach($alert->structured_json['actions'] as $action)
- {{ $action }}
@endforeach


@endif
CITATIONS
---------
@foreach($alert->citations_json as $citation)
[{{ $citation['source_event_id'] }}] {{ $citation['fact'] }}
@endforeach


METADATA
--------
Groundedness Score: {{ round($alert->groundedness_score, 3) }}
LLM Tokens (in/out): {{ $alert->tokens_in }} / {{ $alert->tokens_out }}
Generation Latency: {{ $alert->llm_latency_ms }} ms
Alert ID: {{ $alert->id }}
Event ID: {{ $event->id }}

---
This is an automated notification from the Wildfire Alert System.
Generated on {{ now()->format('Y-m-d H:i:s') }} UTC