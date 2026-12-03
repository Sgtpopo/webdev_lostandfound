"""
PUP-SPOT semantic matching service (placeholder).

This file is a skeleton only. It exposes the HTTP shape the PHP backend
expects but does not implement any matching logic yet.

Run locally:
    python3 semantic_service/main.py

Endpoints:
    GET  /health -> {"status": "ok"}
    POST /score  -> {"score": <0-100>}  (currently returns 501)

TODO for the implementer:
    1. Choose the model / embedding approach (for example, sentence
       embeddings plus cosine similarity, or a TF-IDF baseline).
    2. Validate and sanitize the incoming lost_report and item objects.
    3. Combine text similarity with category, location, and date signals.
    4. Return a score between 0 and 100.
    5. Add request logging and a health check for the PHP client.
"""

import json
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer


class SemanticMatchHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path == "/health":
            self._send_json(200, {"status": "ok"})
            return

        self._send_json(404, {"message": "Endpoint not found."})

    def do_POST(self):
        if self.path != "/score":
            self._send_json(404, {"message": "Endpoint not found."})
            return

        content_length = int(self.headers.get("Content-Length", 0))
        raw_body = self.rfile.read(content_length) if content_length else b"{}"

        try:
            payload = json.loads(raw_body)
        except json.JSONDecodeError:
            self._send_json(400, {"message": "Invalid JSON body."})
            return

        # TODO: implement the real similarity calculation here.
        _ = payload
        self._send_json(501, {"message": "Semantic matching is not implemented yet."})

    def _send_json(self, status, body):
        encoded = json.dumps(body).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(encoded)))
        self.end_headers()
        self.wfile.write(encoded)

    def log_message(self, format, *args):
        # Keep the default request logging behavior.
        super().log_message(format, *args)


if __name__ == "__main__":
    server = ThreadingHTTPServer(("0.0.0.0", 8100), SemanticMatchHandler)
    print("Semantic matching placeholder listening on http://0.0.0.0:8100")
    server.serve_forever()
