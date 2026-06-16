# Custom GPT v2 Setup Steps

1. Open ChatGPT.
2. Go to Explore GPTs.
3. Select Create.
4. Open the Configure tab.
5. Name the GPT: `Custom GPT v2 Modular Runtime`.
6. Description: `A modular GPT connected to the PHP site through dynamic runtime instructions and surgical context retrieval.`
7. Paste the contents of `/custom-gpt-v2/gpt-builder-instructions.md` into Instructions.
8. Do not attach old Knowledge files from the previous GPT.
9. Do not attach old Actions from the previous GPT.
10. Capabilities:
    - Enable only what is needed.
    - For database-backed site work, Actions are required.
    - Do not enable Apps because Custom GPTs use either Apps or Actions, not both.
11. Actions:
    - Add a new action.
    - Import `/custom-gpt-v2/openapi.actions.yaml`.
    - Set authentication to API key.
    - Header name: `X-GPT-V2-Key`.
    - Value: use the new v2 secret only.
12. Test in Preview:
    - `Check runtime health.`
    - `What runtime modules are available?`
    - `Write dialogue for scene 2.`
    - `Save this dialogue.`
13. Verify server logs in `ai_tool_call_logs`.
14. Save the GPT.
15. Keep this GPT private until all tests pass.
