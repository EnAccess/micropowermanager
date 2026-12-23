# Rules for AI Agents

## Project Overview

MicroPowerManager (MPM) is a decentralized utility and customer management platform for mini-grids and renewable energy distribution.
It manages customers, revenues, devices (smart meters, solar home systems), and payments.

## Repository Structure

Monorepo with Docker-based services:

- `src/backend/` - See [`src/backend/AGENTS.md`](src/backend/AGENTS.md).
- `src/frontend/` — Vue.js 2 SPA. See [`src/frontend/AGENTS.md`](src/frontend/AGENTS.md).
- `docker/` — Dockerfiles for all services.
- `dev/` — Development environment config files.

When working inside `src/backend/` or `src/frontend/`, read the nested `AGENTS.md` first — it contains the conventions, patterns, and commands specific to that subtree.

## Development Environment

Start all services with Docker Compose from the repo root:

```bash
docker compose up
```

| Service                        | Port  |
| ------------------------------ | ----- |
| backend                        | 8000  |
| frontend                       | 8001  |
| mysql                          | 3306  |
| mysql_testing                  | 53306 |
| redis, scheduler, queue-worker | —     |

Backend source is mounted at `/var/www/html` inside the container.
Exec into the backend container with:

```bash
docker compose exec backend-dev bash
```

## Working Agreement

- Always use Plan Mode first, never go straight to implementation.
  Write the plan before touching any code.
  If something goes wrong mid-task, stop and re-plan.
  Never push through.
- Offload complex work to sub-agents, keep the main context clean.
- Never mark a task as complete without verifying it works.
  Run tests, check logs.
  Ask yourself: would a staff engineer approve this?

### Self-review: look for the bigger simplification

Every change, however small, ends with this review before you hand it over.
Answer these questions about your working solution:

1. Does my change filter, skip, special-case or work around something?
   If so, where is it produced, and does anything else still need it?
2. After my change, is there code whose only purpose was the behaviour I removed or worked around?
3. If I could touch any file in the repository, frontend and backend, what would the smallest diff be?
   Can it remove more lines than it adds?
4. Is there duplicated or near-duplicated logic next to what I changed that could be merged?

If you find or suspect a simplification, do not silently ship the smaller fix.
First ask the operator: describe the bigger change with a rough line count (for example "remove `Total` in `ClusterRevenueService` instead: about −16 lines") and let them decide.
If it stays open, for example because context is missing or the operator is not available, describe the possible simplification in the PR description so reviewers can decide.

## Code style guidelines

### Software engineering practise

Apply the following guidelines to all code:

- Prioritize code correctness and clarity.
  Speed and efficiency are secondary priorities unless otherwise specified.

- Prefer modification over addition.
  Implementing functionality in existing files unless it is a new logical component.
  Do not add a new parallel implementation instead generalize, extend, or refactor existing code.
  Avoid creative additions unless explicitly requested.

- Merge, don't layer.
  If you find duplicated or near-duplicated logic, consolidate it.
  Extract shared behavior into a common function, base class, contract or utility.

- Delete fearlessly.
  If your change makes existing code obsolete, remove it.
  Dead code should always be deleted.

- Refactor as part of the work, not as a separate step.
  The code base has grown organically and accumulated a lot of tech debt.
  You don't need permission to restructure code in a meaningful way.
  If completing a task cleanly requires reshaping what's already there, that's part of the task.

- Complexity budget should always be net zero or negative.
  After your change, the codebase should have the same or fewer total abstractions, files, and code paths than before.

- Follow the Scout Rule in software engineering.
  "Always leave the campground cleaner than you found it".
  Make small, incremental improvements to the codebase every time you touch it.

### Generic code style

Apply the following to all code:

- Use full words for variable names (no abbreviations like "q" for "queue").
- Explicit is better than implicit.
- Encourage a low level of code nesting.
  Return early, use appropriate data structures instead.

### Comments

Doc strings (for example PHPDoc) and inline comments follow different rules.

**Doc strings** document an interface for its callers and for tools such as type checkers and API doc generators.
They say **what** something does and what callers need to know to use it, and can be verbose where it makes sense.
They do not say **how** it does it: implementation details and technical complexity stay hidden behind the interface.

**Inline comments** should be used extremely sparingly: almost all code should have none.
If your code seems to need a comment, treat that as a sign that it is not well structured.
Refactor it until the logical flow is clear from the code alone, for example with better names, smaller functions or early returns.

The only reason left for an inline comment is a **why** that code cannot express: an external API quirk, a hidden constraint or a surprising ordering.

- **Do not say what the code does.**
- **Do not say what the code does not do.**
  "X rather than Y" and "X without Y" usually defend your choice to the reviewer.

| Inline comment                                                          | Verdict                                                  |
| ----------------------------------------------------------------------- | -------------------------------------------------------- |
| `// Loop over the meters and save them.`                                | Delete: says what the code does.                         |
| `// Compute the bounding box without pulling in a geometry library.`    | Delete: what the code does, plus a rejected alternative. |
| `// Center and zoom are no longer stored.`                              | Delete: old behaviour.                                   |
| `// A key rather than a message so the text follows a language switch.` | Rewrite: `// The text must follow a language switch.`    |
| `// SMPP requires international numbers without the leading plus sign.` | Keep: an external constraint that explains the code.     |

**Both comment types** are written for someone who sees only the current code: not the diff, the previous version, the task or the alternatives you considered.
Do not mention old behaviour.
What changed, and why, belongs in the PR description.

Before finishing, reread every doc string and inline comment you added or changed in the diff.
Rewrite or delete any that only make sense to someone who knows the old code or this task.
Delete any inline comment that does not give a non-obvious reason.

### Backend guidelines

Apply the following to backend related code:

- When implementing async operations that may fail, ensure errors propagate to the UI layer so users get meaningful feedback.

### Language specific requirements

#### Markdown

- One sentence per line.
  After `.` should be a new line.

## Known tech debt

- Vue 2 is long deprecated.

## Rules Hygiene

These agent files come in two flavors — keep them separate:

- **Rules sections** (this file's _Working Agreement_, _Code style guidelines_, and per-subtree _Conventions_) are **traps to avoid** — non-obvious, repeatedly encountered, specific-enough-to-act-on.
- **Awareness sections** (_Project Overview_, _Repository Structure_, _Common Patterns_) are **maps to follow** — concise orientation for a fresh session.

Rules go stale slowly; maps go stale fast. Keep maps short and link to the code; resist the urge to describe what the reader can learn by opening the file.

### After any agentic session

If you discover a non-obvious pattern that would help future sessions, include a **"Suggested AGENTS.md additions"** heading in your PR description with the proposed text.
Do **not** edit `AGENTS.md` inline during normal feature/fix work.

### High bar for new rules

Editing or clarifying existing rules is always welcome.
New rules must meet **all three** criteria:

1. **Non-obvious** — someone familiar with the codebase would still get it wrong without the rule.
2. **Repeatedly encountered** — it came up more than once (multiple hits in one session counts).
3. **Specific enough to act on** — a concrete instruction, not a vague principle.

### No drive-by additions

Rules emerge from validated patterns, not one-off observations.
The workflow is:

1. Agent or human reviewer notes a pattern during a session.
2. Team validates the pattern in code review.
3. A dedicated commit adds the rule with context on _why_ it exists.
