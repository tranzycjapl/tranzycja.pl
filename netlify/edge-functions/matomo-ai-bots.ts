// Tracking wejść asystentów AI w Matomo
// Boty nie uruchamiają matomo.js, więc wysyłamy request z serwera (edge).
// https://matomo.org/faq/how-to/set-up-ai-chatbot-tracking-with-the-http-tracking-api/
// https://developer.matomo.org/api-reference/tracking-api#tracking-bots (Matomo >= 5.7.0)
import type { Config, Context } from "@netlify/edge-functions";

const MATOMO_URL = "https://matomo.tranzycja.pl/matomo.php";
const SITE_ID = "1";

// Lista UA obsługiwanych przez Matomo, inne boty Matomo i tak odrzuca, więc ich nie wysyłamy.
// https://matomo.org/faq/how-to/install-ai-chatbot-tracking/
const AI_BOT_RE = /ChatGPT-User|MistralAI-User|Gemini-Deep-Research|Claude-User|Perplexity-User|Google-NotebookLM/i;

export default async (request: Request, context: Context) => {
  const response = await context.next();
  const ua = request.headers.get("user-agent") ?? "";
  if (!AI_BOT_RE.test(ua)) return response;

  const isDownload = new URL(request.url).pathname.startsWith("/media/docs/");
  const params = new URLSearchParams({
    idsite: SITE_ID,
    rec: "1",
    recMode: "1",
    ua,
    [isDownload ? "download" : "url"]: request.url,
    http_status: String(response.status),
    source: "Netlify",
  });

  context.waitUntil(
    fetch(`${MATOMO_URL}?${params}`, { signal: AbortSignal.timeout(5000) })
      .then(() => {}, () => {}),
  );
  return response;
};

export const config: Config = {
  path: "/*",
  excludedPath: ["/assets/*", "/media/img/*", "/favicon.ico", "/apple-touch-icon*"],
};
