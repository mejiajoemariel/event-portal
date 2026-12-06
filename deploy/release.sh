#!/usr/bin/env bash
# Publishes the site to the "release" branch in the layout Hostinger serves from
# public_html/portal: the contents of public/ plus app/, storage/ and database/ beside them.
# Hostinger pulls that branch into the document root. app/config.php and the uploaded photos
# and receipts in storage/ are not in Git, so a pull never touches them.
set -euo pipefail
cd "$(dirname "$0")/.."
WT=$(mktemp -d)
git fetch -q origin release 2>/dev/null || true
if git show-ref -q --verify refs/remotes/origin/release; then
  git worktree add -q "$WT" -B release origin/release
else
  git worktree add -q --detach "$WT"; (cd "$WT" && git checkout -q --orphan release && git rm -rqf .)
fi
find "$WT" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} +
cp -a public/. "$WT/"
rm -f "$WT/install.php"          # first-time setup is done; keep the installer off the live site
cp -a app database "$WT/"
mkdir -p "$WT/storage" && cp storage/.htaccess "$WT/storage/"
cp .gitignore "$WT/.gitignore"
rm -f "$WT/app/config.php"
(cd "$WT" && git add -A && { git diff --cached --quiet || git commit -qm "Release $(date -u +%Y-%m-%dT%H:%MZ) from $(git -C "$OLDPWD" rev-parse --short HEAD)"; } && git push -q -u origin release)
git worktree remove --force "$WT"
echo "Pushed release branch."
