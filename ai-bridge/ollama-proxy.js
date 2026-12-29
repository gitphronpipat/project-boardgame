// Local reverse proxy for Ollama: rewrites Host header to localhost:11434
// so external tunnels (localhost.run / trycloudflare) never trigger HTTP 403.
const http = require('http');

const PROXY_PORT = parseInt(process.env.PROXY_PORT || '11435', 10);
const OLLAMA_PORT = parseInt(process.env.OLLAMA_PORT || '11434', 10);

const server = http.createServer((req, res) => {
  const headers = Object.assign({}, req.headers, {
    host: `localhost:${OLLAMA_PORT}`,
  });
  delete headers.origin;

  const proxyReq = http.request(
    {
      hostname: '127.0.0.1',
      port: OLLAMA_PORT,
      path: req.url,
      method: req.method,
      headers,
    },
    (proxyRes) => {
      res.writeHead(proxyRes.statusCode || 200, proxyRes.headers);
      proxyRes.pipe(res, { end: true });
    }
  );

  proxyReq.on('error', (err) => {
    if (!res.headersSent) {
      res.writeHead(502, { 'Content-Type': 'application/json' });
    }
    res.end(JSON.stringify({ error: 'Ollama proxy error: ' + err.message }));
  });

  req.pipe(proxyReq, { end: true });
});

server.listen(PROXY_PORT, '127.0.0.1', () => {
  console.log(`Ollama Host-Header Proxy listening on http://127.0.0.1:${PROXY_PORT} -> 127.0.0.1:${OLLAMA_PORT}`);
});
