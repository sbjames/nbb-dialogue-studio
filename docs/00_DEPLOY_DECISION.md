# Deployment Decision

Use SSH deployment as the default.

## Best setup

```text
Dedicated Hostinger subdomain
↓
SSH deploy script from Cursor
↓
Remote PHP CLI installer
↓
Custom GPT Action points to subdomain
```

## Avoid

```text
Main production site / WordPress folder
Manual File Manager uploading
Pasting secrets into chat
Editing SQL manually
```

## Minimum information you must provide locally

Put this in `deploy/hostinger.env` only:

```text
SSH host
SSH port
SSH username
remote public_html path
site URL
Hostinger DB name/user/password
admin email/password
```

The script handles the rest.
