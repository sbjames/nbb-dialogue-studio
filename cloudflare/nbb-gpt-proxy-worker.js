const ORIGIN = "https://api.nbb.choirbuddy.com";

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
    headers: proxyHeaders({
      "content-type": "application/json; charset=utf-8",
    }),
  });
}

function isAllowedPath(pathname) {
  if (ALLOWED_PUBLIC_PATHS.has(pathname)) {
    return true;
  }
  return ALLOWED_PREFIXES.some((prefix) => pathname.startsWith(prefix));
}

function isGptV2Path(pathname) {
  return pathname.startsWith("/api/gpt-v2/");
}

function proxyHeaders(headers = {}) {
  const responseHeaders = new Headers(headers);
  responseHeaders.set("cache-control", "no-store");
  responseHeaders.set("access-control-allow-origin", "*");
  responseHeaders.set("access-control-allow-methods", "GET, POST, OPTIONS");
  responseHeaders.set("access-control-allow-headers", "Authorization, Content-Type, X-NBB-Action-Token, X-GPT-V2-Key");
  responseHeaders.set("x-nbb-proxy", "cloudflare-worker");
  responseHeaders.delete("set-cookie");
  return responseHeaders;
}

function gptV2ProxyError(status, code, message, detail = "") {
  return jsonResponse({
    ok: false,
    request_id: crypto.randomUUID(),
    data: null,
    errors: [
      {
        code,
        message,
        recoverable: status >= 500,
      },
    ],
    meta: {
      runtime_version: "v1.0.0",
      proxy: "cloudflare-worker",
      detail,
    },
  }, status);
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

    const responseHeaders = proxyHeaders(response.headers);

    if (isGptV2Path(url.pathname)) {
      const contentType = response.headers.get("content-type") || "";
      if (!contentType.toLowerCase().includes("application/json")) {
        const bodyText = await response.text();
        return gptV2ProxyError(
          response.status || 502,
          "NON_JSON_ORIGIN_RESPONSE",
          "The GPT v2 origin returned a non-JSON response.",
          bodyText.slice(0, 300)
        );
      }
      responseHeaders.set("content-type", "application/json; charset=utf-8");
    }

    return new Response(response.body, {
      status: response.status,
      statusText: response.statusText,
      headers: responseHeaders,
    });
  },
};
