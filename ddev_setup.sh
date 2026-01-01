#!/usr/bin/env bash
set -Eeuo pipefail

# ddev_setup.sh - verify local prerequisites for a DDEV project and start it.
# This script does NOT install anything; it only checks and guides.

ask_yn() {
  local prompt="${1:-Continue?}"
  local reply=""
  while true; do
    read -r -p "$prompt [y/n]: " reply
    case "${reply,,}" in
      y|yes) return 0 ;;
      n|no)  return 1 ;;
      *) echo "Please answer y or n." ;;
    esac
  done
}

require_cmd() {
  local cmd="$1"
  local hint="$2"
  if ! command -v "$cmd" >/dev/null 2>&1; then
    echo "Missing dependency: '$cmd'"
    echo "Action: $hint"
    return 1
  fi
  return 0
}

die_deps() {
  echo
  echo "Stopping: prerequisites are not satisfied."
  echo "Install/fix the missing items, then rerun: ./ddev_setup.sh"
  exit 1
}

echo "DDEV project setup checks"

# 0) Confirm we're in a DDEV project with config committed
if [[ ! -f ".ddev/config.yaml" ]]; then
  echo "Missing .ddev/config.yaml in the current directory."
  echo "Action: run this script from your project root (where .ddev/config.yaml exists)."
  exit 1
fi

# 0b) Docker credsStore desktop gotcha
# Docker CLI uses $HOME/.docker/config.json; credsStore=desktop means it will try to run
# docker-credential-desktop (must be on PATH). If not present, pulls/builds can fail. [web:209][web:467]
DOCKER_CFG="${HOME}/.docker/config.json"
if [[ -f "$DOCKER_CFG" ]] && grep -qE '"credsStore"\s*:\s*"desktop"' "$DOCKER_CFG"; then
  echo
  echo "Detected Docker CLI config: $DOCKER_CFG contains \"credsStore\": \"desktop\"."
  echo "On systems without Docker Desktop, this can cause errors like:"
  echo "  error getting credentials: exec: \"docker-credential-desktop\": executable file not found"
  echo "Docker docs: credsStore selects an external helper named docker-credential-<value>." # [web:467]
  echo

  if ask_yn "Open the file and remove the line \"credsStore\": \"desktop\" (recommended)?"; then
    echo "Action required:"
    echo "1) Edit: $DOCKER_CFG"
    echo "2) Remove the JSON property line: \"credsStore\": \"desktop\""
    echo "3) Save file, then rerun: ./ddev_setup.sh"
    echo
    die_deps
  else
    echo "Continuing without changing credsStore. If pulls/builds fail, remove it and rerun."
  fi
fi

# 1) Docker CLI installed?
if ! ask_yn "Is Docker installed on this machine?"; then
  echo "Action: Install a Docker provider (Docker Engine / Docker Desktop / etc.) and retry."
  die_deps
fi
require_cmd docker "Install Docker, ensure 'docker' is in PATH." || die_deps

# 2) Docker daemon reachable?
if ! ask_yn "Is the Docker daemon running and accessible (docker ps works without sudo)?"; then
  echo "Action: Start/enable your Docker daemon and ensure your user has access."
  die_deps
fi
if ! docker ps >/dev/null 2>&1; then
  echo "Docker check failed: 'docker ps' did not succeed."
  echo "Action: start Docker daemon and/or fix permissions, then retry."
  die_deps
fi

# 3) Docker Compose available?
if ! ask_yn "Is Docker Compose available (docker compose ... / docker-compose ...)?"; then
  echo "Action: Install Docker Compose (plugin or standalone), then retry."
  die_deps
fi
if ! (docker compose version >/dev/null 2>&1 || command -v docker-compose >/dev/null 2>&1); then
  echo "Compose check failed: neither 'docker compose' nor 'docker-compose' works."
  echo "Action: Install Docker Compose, then retry."
  die_deps
fi

# 4) DDEV installed?
if ! ask_yn "Is DDEV installed (ddev command available)?"; then
  echo "Action: Install DDEV, then retry."
  die_deps
fi
require_cmd ddev "Install DDEV (see DDEV installation docs for your OS) and retry." || die_deps

# 5) mkcert available + one-time init done (recommended by DDEV docs)
if ! ask_yn "Is mkcert installed?"; then
  echo "Action: Install mkcert, then retry."
  die_deps
fi
require_cmd mkcert "Install mkcert (recommended for trusted local HTTPS with DDEV) and retry." || die_deps

if ! ask_yn "Have you already run 'mkcert -install' (one-time) on this machine?"; then
  echo "Action: Run: mkcert -install"
  echo "Then rerun: ./ddev_setup.sh"
  die_deps
fi

echo
echo "All checks passed."
echo "Starting DDEV (using existing .ddev/config.yaml)..."
ddev start

echo
echo "Done. Useful commands:"
echo "  ddev describe"
echo "  ddev logs -f"
