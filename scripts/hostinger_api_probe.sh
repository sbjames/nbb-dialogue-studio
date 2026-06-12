#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${1:-$ROOT/deploy/hostinger.env}"

if [[ -f "$ENV_FILE" ]]; then
  # shellcheck disable=SC1090
  source "$ENV_FILE"
fi

TOKEN="${HOSTINGER_API_TOKEN:-}"
if [[ -z "$TOKEN" ]]; then
  cat >&2 <<'HELP'
Missing HOSTINGER_API_TOKEN.

Create a Hostinger API token, then run:

  HOSTINGER_API_TOKEN='token-value' bash scripts/hostinger_api_probe.sh

Or add HOSTINGER_API_TOKEN to deploy/hostinger.env locally.
Do not commit or paste the token into docs or chat.
HELP
  exit 1
fi
export HOSTINGER_API_TOKEN="$TOKEN"

python3 - <<'PY'
import json
import os
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE = "https://developers.hostinger.com"
TOKEN = os.environ["HOSTINGER_API_TOKEN"]
TARGET_PARENT = "choirbuddy.com"
TARGET_API = "api.nnb.choirbuddy.com"


def request(path):
    req = urllib.request.Request(
        BASE + path,
        headers={
            "Authorization": f"Bearer {TOKEN}",
            "Accept": "application/json",
            "User-Agent": "NBBDialogueStudioHostingerProbe/1.0",
        },
    )
    try:
        with urllib.request.urlopen(req, timeout=30) as response:
            body = response.read().decode("utf-8")
            return response.status, json.loads(body or "{}")
    except urllib.error.HTTPError as exc:
        body = exc.read().decode("utf-8", errors="replace")
        try:
            data = json.loads(body or "{}")
        except json.JSONDecodeError:
            data = {"raw": body[:500]}
        return exc.code, data


def print_json(title, data):
    print(f"\n== {title} ==")
    print(json.dumps(data, indent=2, ensure_ascii=False)[:12000])


def get_data(payload):
    if isinstance(payload, list):
        return payload
    if not isinstance(payload, dict):
        return payload
    data = payload.get("data", payload)
    if isinstance(data, list):
        return data
    if isinstance(data, dict) and "data" in data and isinstance(data["data"], list):
        return data["data"]
    return data


status, websites_payload = request("/api/hosting/v1/websites?per_page=100")
print(f"Hosting websites status: {status}")
if status != 200:
    print_json("websites error", websites_payload)
    sys.exit(1)

websites = get_data(websites_payload)
if not isinstance(websites, list):
    print_json("websites raw", websites_payload)
    websites = []

print("\n== Websites ==")
api_website_found = False
for site in websites:
    if not isinstance(site, dict):
        continue
    domain = site.get("domain") or site.get("name") or site.get("hostname")
    username = site.get("username") or site.get("account_username") or site.get("hosting_username")
    enabled = site.get("is_enabled", site.get("enabled"))
    order_id = site.get("order_id")
    root = site.get("root_directory") or site.get("directory") or site.get("document_root")
    if str(domain) == TARGET_API:
        api_website_found = True
    print(f"- domain={domain} username={username} enabled={enabled} order_id={order_id} root={root}")

print(f"\nAPI website {TARGET_API}: {'FOUND' if api_website_found else 'NOT FOUND'}")

status, dns_payload = request(f"/api/dns/v1/zones/{urllib.parse.quote(TARGET_PARENT)}")
print(f"\nDNS zone {TARGET_PARENT} status: {status}")
if status == 200:
    zone = get_data(dns_payload)
    if isinstance(zone, dict):
        zone = zone.get("zone", zone.get("records", []))
    if not isinstance(zone, list):
        print_json("dns raw", dns_payload)
        zone = []
    print(f"\n== DNS records mentioning nnb/api ==")
    found = False
    for record in zone:
        if not isinstance(record, dict):
            continue
        name = str(record.get("name", ""))
        content = json.dumps(record.get("records", record.get("content", "")), ensure_ascii=False)
        if "nnb" in name or "api" in name or "nnb" in content or "api" in content:
            found = True
            print(json.dumps(record, indent=2, ensure_ascii=False))
    if not found:
        print("(none)")
else:
    print_json("dns error", dns_payload)

print("\n== Subdomains For ChoirBuddy Websites ==")
checked = False
for site in websites:
    if not isinstance(site, dict):
        continue
    domain = site.get("domain") or site.get("name") or site.get("hostname")
    username = site.get("username") or site.get("account_username") or site.get("hosting_username")
    if not domain or not username:
        continue
    if "choirbuddy.com" not in str(domain):
        continue
    checked = True
    path = f"/api/hosting/v1/accounts/{urllib.parse.quote(str(username))}/websites/{urllib.parse.quote(str(domain))}/subdomains"
    sub_status, sub_payload = request(path)
    print(f"{domain} ({username}) status: {sub_status}")
    if sub_status != 200:
        print_json(f"{domain} subdomain error", sub_payload)
        continue
    subdomains = get_data(sub_payload)
    if not isinstance(subdomains, list):
        print_json(f"{domain} subdomain raw", sub_payload)
        continue
    for subdomain in subdomains:
        print(json.dumps(subdomain, indent=2, ensure_ascii=False))

if not checked:
    print("(no choirbuddy.com website rows with username found)")

print(f"\n{TARGET_API} DNS currently resolves outside this script with: dig {TARGET_API} A")
PY
