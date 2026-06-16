const ORIGIN = "https://api.nnb.choirbuddy.com";

const ALLOWED_PREFIXES = [
  "/api/",
];

const ALLOWED_PUBLIC_PATHS = new Set([
  "/gpt-public-probe-v4.php",
  "/gpt-public-static-v2.json",
  "/privacy-policy.php",
]);

function jsonResponse(body, status = 200) {
  return new Response(JSON.stringify(body), {
    status,
    headers: {
      "content-type": "application/json; charset=utf-8",
      "cache-control": "no-store",
      "access-control-allow-origin": "*",
      "access-control-allow-methods": "GET, POST, OPTIONS",
      "access-control-allow-headers": "Authorization, Content-Type, X-NBB-Action-Token, X-GPT-V2-Key",
      "x-nbb-proxy": "cloudflare-worker",
    },
  });
}

function isAllowedPath(pathname) {
  if (ALLOWED_PUBLIC_PATHS.has(pathname)) {
    return true;
  }
  return ALLOWED_PREFIXES.some((prefix) => pathname.startsWith(prefix));
}

export default {
  async fetch(request) {
    const url = new URL(request.url);

    if (request.method === "OPTIONS") {
      return jsonResponse({ ok: true, method: "OPTIONS" });
    }

    if (!isAllowedPath(url.pathname)) {
      return jsonResponse({ ok: false, error: "Path is not allowed through this proxy." }, 404);
    }

    const originUrl = new URL(url.pathname + url.search, ORIGIN);
    const headers = new Headers(request.headers);
    headers.set("host", new URL(ORIGIN).host);
    headers.set("user-agent", "NBBDialogueStudioGPTProxy/1.0");
    headers.delete("cf-connecting-ip");
    headers.delete("cf-ipcountry");
    headers.delete("cf-ray");
    headers.delete("x-forwarded-for");
    headers.delete("x-real-ip");

    let response;
    try {
      response = await fetch(originUrl.toString(), {
        method: request.method,
        headers,
        body: request.method === "GET" || request.method === "HEAD" ? undefined : request.body,
        redirect: "manual",
      });
    } catch (error) {
      return jsonResponse({
        ok: false,
        error: "Origin fetch failed.",
        detail: error instanceof Error ? error.message : String(error),
      }, 502);
    }

    const responseHeaders = new Headers(response.headers);
    responseHeaders.set("cache-control", "no-store");
    responseHeaders.set("access-control-allow-origin", "*");
    responseHeaders.set("access-control-allow-methods", "GET, POST, OPTIONS");
    responseHeaders.set("access-control-allow-headers", "Authorization, Content-Type, X-NBB-Action-Token, X-GPT-V2-Key");
    responseHeaders.set("x-nbb-proxy", "cloudflare-worker");
    responseHeaders.delete("set-cookie");

    return new Response(response.body, {
      status: response.status,
      statusText: response.statusText,
      headers: responseHeaders,
    });
  },
};
