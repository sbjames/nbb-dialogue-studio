# AI Cluster Assist

AI Cluster Assist is an internal, authenticated authoring workspace for coordinated groups of real dialogue-writer controls. It is not a Custom GPT Action and does not modify GPT v2 or writing-packet contracts.

## Dialogue Writer Integrations

- **Scene Story Engine:** open `Edit scene`, then `Pressure + characters`, then `Scene Assist`.
- **Exchange Story Engine:** open an exchange card, open `Fields`, then `Exchange Assist`.
- **Character Scene Engine:** open `Edit scene`, then `Pressure + characters`, then `Character Assist` on a character card.

The workspace provides cluster chat, coordinated generation, model and temperature controls, prompt variants, context-source inspection, AI locks, target-only quick edit, diff review, selective apply/reject, stale-proposal blocking, and session-level revert.

Scene and character changes remain unsaved draft values until `Save scene fields` is used. Exchange controls continue through the dialogue writer's existing metadata autosave. The AI endpoint never writes domain records.

For browser-local use, run the existing OpenAI-compatible profile at `http://127.0.0.1:1234/v1` with CORS enabled. Model discovery uses `/models` and prefers an ID containing `gemma-4-26b-a4b-qat`.

## Request Modes

- `cluster_chat`: conversational response plus zero or more proposals.
- `generate_cluster`: coordinated review of the whole registered field group.
- `quick_edit`: zero or one proposal for exactly one target field.

The model returns JSON only:

```json
{
  "message": "Concise user-facing response.",
  "changes": [
    {
      "field_key": "pressure",
      "value": "Complete replacement text.",
      "reason": "Concise reason."
    }
  ]
}
```

The server validates entity type, registered fields, lengths, history, prompt choice, locks, quick-edit target, duplicate keys, and model output. It attaches each trusted `base_value`; the browser applies only when the real control still exactly matches that value.

## Registering Another Cluster

1. Add the trusted semantic definition to `app/config/ai-clusters.php`.
2. Register its prompt field in `App\AiAssist\FieldRegistry` and seed a versioned prompt through `App\AiAssist\Database`.
3. Mark the real controls with `data-ai-cluster-field`, wrap them in `data-ai-cluster-scope`, and add a `data-ai-cluster-open` trigger.
4. Extend `ClusterContextBuilder` only when that entity needs a new canonical read path.
5. Add registry, request, response, and browser tests. Core UI code should not fork.

Set `AI_CLUSTER_ASSIST_ENABLED=0` to disable service execution without changing domain data.
