# Keeping Context Low

## Rule

Never send the full bible unless doing deep structural work.

Use:

```text
active scene + active characters + active rules + locked facts + current dialogue
```

not:

```text
all scenes + all characters + all notes + all drafts
```

## Context levels

### Thin

Use for:

- simple dialogue,
- punch-up,
- rewrite Rex only,
- quick exchange.

Contains:

- active scene,
- scene characters,
- active rule summary,
- top canon facts,
- current dialogue.

### Normal

Use for:

- Recipe Lens previews,
- recipe selection,
- comparing several approaches.

Adds:

- active recipe list,
- more context items,
- more canon.

### Deep

Use for:

- continuity,
- contradictions,
- Act 2 payoffs,
- song structure,
- arc analysis.

Adds:

- saved recipe previews,
- more pressure debts,
- callbacks,
- deprecated and experimental ideas.

## Database budgets

Budgets are stored in `settings`:

```text
context_budget_thin
context_budget_normal
context_budget_deep
```

You can edit those values in MySQL later if needed. Default budgets are intentionally small.

## Why this matters

Low context keeps outputs sharper. The GPT gets fewer stale facts and fewer distractions. The database remains the full memory.
