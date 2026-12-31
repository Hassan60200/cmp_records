#!/usr/bin/env bash
# Démarre la pile des tests de bout en bout (profil Compose "e2e" : php-e2e, front-e2e, stripe-cli-e2e) et attend
# qu'elle réponde. Appelé par `make e2e` / `make e2e-ui` depuis la racine du dépôt.
#
#   E2E_SKIP_STRIPE=1  : pas d'écouteur Stripe (les tests de paiement sont sautés)
#
# Le secret de signature des webhooks de stripe-cli-e2e n'est jamais affiché : il passe de la CLI Stripe au
# conteneur php-e2e par la variable E2E_STRIPE_WEBHOOK_SECRET (interpolée dans docker-compose.yml).
set -euo pipefail

cd "$(dirname "$0")/../.."
DC=(docker compose --profile e2e)
ENV_LOCAL=cmp_records_back/.env.local

if ! docker compose ps --status running --services 2>/dev/null | grep -qx database; then
  echo "La pile de dev ne tourne pas (MySQL et Mailpit sont partagés) : lancer d'abord 'make up'." >&2
  exit 1
fi

if [ "${E2E_SKIP_STRIPE:-0}" = "1" ]; then
  echo "E2E_SKIP_STRIPE=1 : écouteur Stripe non démarré, tests de paiement sautés."
  "${DC[@]}" rm -sf stripe-cli-e2e >/dev/null 2>&1 || true
  export E2E_STRIPE_WEBHOOK_SECRET=""
else
  if ! grep -q '^STRIPE_SECRET_KEY=sk_test_' "$ENV_LOCAL" 2>/dev/null || grep -q '^STRIPE_SECRET_KEY=.*change_me' "$ENV_LOCAL"; then
    echo "Clé Stripe de test absente : mettre STRIPE_SECRET_KEY=sk_test_… dans $ENV_LOCAL (ou lancer avec E2E_SKIP_STRIPE=1)." >&2
    exit 1
  fi
  # --no-deps : php-e2e est (re)créé plus bas, avec le secret
  "${DC[@]}" up -d --no-deps stripe-cli-e2e
  # Même appareil et même clé que l'écoute en cours : même secret que celui qui signe les webhooks relayés
  if ! secret="$("${DC[@]}" exec -T stripe-cli-e2e sh -c 'STRIPE_API_KEY="$STRIPE_SECRET_KEY" stripe listen --print-secret' 2>/dev/null)" \
    || [[ "$secret" != whsec_* ]]; then
    echo "Impossible d'obtenir le secret des webhooks de stripe-cli-e2e (clé Stripe de test valide ?)." >&2
    echo "Logs : docker compose --profile e2e logs stripe-cli-e2e" >&2
    exit 1
  fi
  export E2E_STRIPE_WEBHOOK_SECRET="$secret"
fi

# Recréé automatiquement par Compose si le secret a changé
"${DC[@]}" up -d --build --no-deps php-e2e
"${DC[@]}" up -d --no-deps front-e2e

wait_for() {
  local name="$1" url="$2" timeout="$3" curl_opts="$4" waited=0
  printf 'Attente de %s (%s)' "$name" "$url"
  until curl $curl_opts -o /dev/null "$url"; do
    if [ "$waited" -ge "$timeout" ]; then
      echo " : toujours injoignable après ${timeout} s." >&2
      return 1
    fi
    printf '.'
    sleep 2
    waited=$((waited + 2))
  done
  echo " : prêt."
}

# Back : n'importe quelle réponse HTTP suffit (la base E2E est créée ensuite par le setup Playwright)
wait_for "back E2E" "http://localhost:8001/" 120 -s
# Premier lancement : npm install dans le volume du front E2E (plusieurs minutes)
wait_for "front E2E" "http://localhost:3001/login" 600 -sf
