# Dynamic Fields Worth Tracking

These are the fields the app should let you store because they change during writing.

## Why these categories

Story-bible guidance commonly includes characters, worldbuilding, timeline, plot, themes, tone/voice, and rules that prevent continuity errors. Musical-writing guidance emphasizes character want, obstacles, act/scene/song purpose, and structure. This system converts those ideas into practical database fields.

## Character fields

| Field | Why it matters |
|---|---|
| Core identity | Stable truth so the character does not drift. |
| Current want | Changes by scene and act. Drives dialogue. |
| Current fear | Determines avoidance and defensive tactics. |
| Public mask | How the character performs under witnesses. |
| Private want | What the scene pressure exposes. |
| Tactic | How the character applies or resists pressure. |
| Leverage | What the character can use to win status. |
| Wound | What pressure hurts most. |
| Arc belief | What the character currently believes. |
| Arc future | Planned later shift. |
| Voice notes | Keeps dialogue distinct. |
| Do-not-write | Prevents bad versions recurring. |

## Scene fields

| Field | Why it matters |
|---|---|
| Pressure | The trap driving the scene. |
| Evidence object | Physical proof, prop, document, quote, witness. |
| Public witnesses | Who turns private pressure public. |
| Deadline | Countdown, appointment, price, arrival, interruption. |
| Emotional core | Why the scene matters beyond jokes. |
| Exit state | What must be different by the end. |
| Song trigger | Why speech becomes too small. |
| Scene-specific character want | Prevents whole-character overcorrection. |

## Dialogue fields

| Field | Why it matters |
|---|---|
| Locked line | Preserves approved material. |
| Beat label | Connects line to recipe beat. |
| Pressure shift | Explains what the line does. |
| Status shift | Tracks who gains/loses power. |
| Evidence used | Tracks props, quotes, witnesses. |

## Musical fields

| Field | Why it matters |
|---|---|
| Song function | I Want, patter, argument, reveal, reprise, 11 o'clock seed. |
| Motif | Reusable musical/dramatic idea. |
| Refrain seed | Phrase that may become lyric. |
| Rhythm pressure | Repetition/countdown/chant that pushes dialogue into song. |
| Reprise payload | What a callback means differently later. |

## Living-bible fields

| Field | Why it matters |
|---|---|
| Canon item | Accepted truth. |
| Experimental item | Possible truth under testing. |
| Deprecated item | Old truth to avoid reviving. |
| Pressure debt | Setup that deserves payoff. |
| Callback | Line/object/phrase that can return later. |
| Banned pattern | Prevents the GPT repeating unwanted comedy. |
| Contradiction | Item needing a decision. |
| Image reference | Costume/prop/set/visual inspiration that may affect writing. |

## Status labels

Use these exact statuses:

| Status | Meaning |
|---|---|
| `active` | Current accepted truth. |
| `experimental` | Try it, but do not rely on it. |
| `deprecated` | Do not use unless deliberately revived. |
| `locked` | Must not be contradicted. |
| `scene_specific` | True only in that scene. |
| `arc_future` | Planned later change. |
| `contradiction` | Needs a decision. |
