# Hostinger Setup — File Manager Upload Path

> SSH available? Use `docs/02_HOSTINGER_SSH_DEPLOY.md` instead. That is now the preferred no-manual-upload route.


## Part A — Create the MySQL database

1. Log in to Hostinger hPanel.
2. Go to **Websites**.
3. Click **Manage** next to your domain.
4. In the sidebar, find **Databases**.
5. Open **Management** or **MySQL Databases**.
6. Click **Create database**.
7. Enter these values:

```text
Database name: nbb_dialogue
Database username: nbb_user
Database password: create a strong password and save it
```

Hostinger may prefix the database and username with something like `u123456789_`. That prefix is normal. Use the full prefixed values in the installer.

Save these four values:

```text
DB host: usually localhost
DB name: u123456789_nbb_dialogue
DB user: u123456789_nbb_user
DB password: the password you created
```

## Part B — Upload the website

1. In Hostinger hPanel, open **File Manager** for your domain.
2. Open the `public_html` folder.
3. Upload `dist/hostinger_upload.zip` from this package.
4. Right-click the uploaded ZIP.
5. Choose **Extract**.
6. Extract it directly into `public_html`.
7. Confirm that `index.php`, `login.php`, `api/`, `assets/`, `install/`, `private/`, `src/`, and `sql/` are directly inside `public_html`.

Correct:

```text
public_html/index.php
public_html/api/ping.php
public_html/install/index.php
```

Wrong:

```text
public_html/app/index.php
public_html/nbb-dialogue-studio/app/index.php
```

If you extracted into a subfolder by mistake, move the files up into `public_html`.

## Part C — Run the installer

Open:

```text
https://yourdomain.com/install/
```

Fill in:

```text
Site name: NBB Dialogue Studio
Base URL: https://yourdomain.com
DB host: localhost
DB name: your full Hostinger database name
DB username: your full Hostinger database username
DB password: your Hostinger database password
Admin email: your email
Admin password: choose one for this site
```

Click **Install now**.

The installer will:

- create database tables,
- seed characters, scenes, recipes, rules, and starter canon,
- create your admin login,
- generate your NBB Action token,
- write `private/config.local.php`.

## Part D — Copy the NBB Action token

After install, copy the token shown on screen.

It is also stored here:

```text
private/SECRETS_DO_NOT_SHARE.txt
```

Do not put that token in public documents or screenshots.

## Part E — Log in

Open:

```text
https://yourdomain.com/
```

Log in with the admin email and password you created.

## Part F — Delete or block installer

After confirming the site works, delete this folder from File Manager:

```text
public_html/install
```

If you forget, the installer locks itself after setup, but deleting it is cleaner.

## Troubleshooting

### Blank page

In Hostinger, confirm your domain uses a modern PHP version, preferably PHP 8.1+.

### Database connection error

Check:

- DB host is usually `localhost`.
- DB name includes the Hostinger prefix.
- DB username includes the Hostinger prefix.
- Password is exactly the one created in hPanel.

### Action says unauthorized

Check:

- GPT Action auth type is API key / Custom.
- Header name is `X-NBB-Action-Token`.
- Token matches `private/SECRETS_DO_NOT_SHARE.txt`.
- `.htaccess` has not been removed.
