# How to Use the Finished GPT

Use short commands. The GPT should call Actions automatically when needed.

## Custom GPT setup files

- Instructions: paste `gpt/GPT_INSTRUCTIONS.md`
- Action schema: paste `gpt/ACTIONS_OPENAPI.yaml`
- If Hostinger CAPTCHA blocks Actions: follow `gpt/API_SUBDOMAIN_HOSTINGER_SETUP.md` and paste `gpt/ACTIONS_OPENAPI_API_SUBDOMAIN.yaml`
- Setup checklist: follow `gpt/CUSTOM_GPT_SETUP.md`

For Action auth, use `API Key` + `Bearer`, and paste only the token copied by `bash scripts/copy_gpt_action_token.sh deploy/hostinger.env`. Do not paste the word `Bearer`.

## Best daily prompts

```text
Write a 10-line Rex/Victor exchange for the active scene. Use the best recipe automatically. Do not save.
```

```text
Preview every recipe for the active scene so I can pick one.
```

```text
Use Recipe 2 and generate the full dialogue.
```

```text
Punch up Rex only. Keep locked lines exact.
```

```text
Save this as draft_04.
```

```text
Lock lines 2 and 5.
```

```text
This is canon: Rex now wants control of the spectacle, not just escape. Save as arc_future.
```

## Recommended workflow

1. Pick the active scene on the website.
2. In the GPT, ask for Recipe Lens previews.
3. Pick a recipe or combine two.
4. Generate dialogue.
5. Ask for punch-up until it works.
6. Say “save this as draft_X”.
7. In the website, lock any lines you want preserved.
8. Paste or save evolving canon/bible notes into the website.
