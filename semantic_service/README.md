# Semantic matching service (placeholder)

This directory is reserved for the semantic matching service that will
replace the current rule-based similarity calculation.

Nothing here performs real matching yet.

## Contract expected by PHP

`POST /score`

Request:

```json
{
  "lost_report": {
    "title": "Black wallet",
    "description": "Black leather wallet with my student ID inside.",
    "category_id": 2,
    "location_id": 5,
    "date_lost": "2026-11-30"
  },
  "item": {
    "title": "Black leather wallet",
    "description": "Black bifold wallet with cards inside.",
    "category_id": 2,
    "location_id": 5,
    "date_found": "2026-12-01"
  }
}
```

Response:

```json
{ "score": 96.5 }
```

The score must be between 0 and 100. The PHP client
(`src/integrations/semanticMatchClient.php`) treats a missing service or an
invalid response as "not available" and falls back to the existing
rule-based score.

## Run the placeholder

```bash
python3 semantic_service/main.py
```

Then set `SEMANTIC_SERVICE_URL=http://localhost:8100` in `.env` to enable
the PHP client. Leave it unset to keep the fallback behavior.

## Implementation notes

- Keep the service stateless.
- Normalize text before scoring.
- Combine text similarity with category, location, and date signals.
- Return a clear error status if the input is invalid.
