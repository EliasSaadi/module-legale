import { createServer } from 'node:http';
import { appOrigin } from './support.mjs';

const page = `<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Site fictif indépendant</title>
  <script src="${appOrigin}/embed.js" defer></script>
</head>
<body>
  <h1>Site fictif indépendant</h1>
  <p id="measurement">Mesure inactive</p>
  <p id="marketing">Marketing inactif</p>
  <nav aria-label="Informations légales" data-legal-links></nav>
  <script type="text/plain" data-legal-category="measurement" data-legal-src="/assets/measurement.js"></script>
  <script type="text/plain" data-legal-category="marketing" data-legal-src="/assets/marketing.js"></script>
</body>
</html>`;

const files = {
  '/': ['text/html; charset=utf-8', page],
  '/health': ['text/plain', 'ready'],
  '/assets/measurement.js': ['text/javascript', "document.querySelector('#measurement').textContent = 'Mesure active';"],
  '/assets/marketing.js': ['text/javascript', "document.querySelector('#marketing').textContent = 'Marketing actif';"],
};

const server = createServer((request, response) => {
  const fixture = Object.hasOwn(files, request.url) ? files[request.url] : null;
  if (!fixture || request.method !== 'GET') {
    response.writeHead(404);
    response.end();
    return;
  }

  const [type, content] = fixture;
  response.writeHead(200, {
    'Content-Type': type,
    'Cache-Control': 'no-store',
    'X-Content-Type-Options': 'nosniff',
  });
  response.end(content);
});

server.listen(4173, '0.0.0.0');
