FROM node:24-bookworm-slim

WORKDIR /tests
ENV CI=1 \
    PLAYWRIGHT_BROWSERS_PATH=/ms-playwright

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund \
    && npx playwright install --with-deps --only-shell chromium \
    && rm -rf /var/lib/apt/lists/*

COPY . ./
CMD ["node", "node_modules/@playwright/test/cli.js", "test"]
