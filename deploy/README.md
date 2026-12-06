# Releasing the portal

Live site: https://portal.jmtechnologies.net (Hostinger, document root `domains/portal.jmtechnologies.net/public_html`).

1. Commit changes to `main`.
2. Run `deploy/release.sh`. It pushes the served layout to the `release` branch.
3. Through the Hostinger connector: `hosting_git_deploy-website-repository` with branch `release` and
   an empty `directory` (the document root). The first call clones; later calls pull.
4. If the release has a database change, open System upgrade as admin.

Not in Git, kept on the server: `app/config.php` (database password) and `storage/` (photos, receipts).
