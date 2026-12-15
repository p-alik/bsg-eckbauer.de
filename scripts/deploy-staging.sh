#!/usr/bin/env bash
# deploy-staging — put the repo's block theme (and, with `full`, the newest
# production backup) onto a staging WordPress reachable over SSH.
#
#   nix run .#deploy-staging -- theme   # sync themes/$THEME only, activate it
#   nix run .#deploy-staging -- full    # DB + uploads/plugins/themes from the
#                                       # newest UpdraftPlus set, then the theme
#   nix run .#deploy-staging -- auth    # set or change the HTTP basic-auth login
#
# The whole site sits behind HTTP basic auth (set up before the first import).
# Without HTTPS this keeps out visitors and crawlers, but the password still
# crosses the network unencrypted.
#
# Configuration lives in the untracked .deploy.env in the repo root:
#   REMOTE=user@host                 SSH login
#   REMOTE_DIR=path/to/wordpress     relative to the SSH home directory
#   SITE_URL=http://staging.example  public URL of the staging site
#   BACKUP_DIR=~/Downloads           optional, where the UpdraftPlus files are
#
# The SSH password is asked once: all steps share one SSH connection.
# No WordPress user or password is changed; logins are those of the backup.
# WP_CLI_PHAR is set by the flake wrapper.

REPO_ROOT="$(pwd)"
MODE="${1:-}"

if [ -f "$REPO_ROOT/.deploy.env" ]; then
  # shellcheck source=/dev/null
  . "$REPO_ROOT/.deploy.env"
fi
: "${REMOTE:?set REMOTE in .deploy.env}"
: "${REMOTE_DIR:?set REMOTE_DIR in .deploy.env}"
: "${SITE_URL:?set SITE_URL in .deploy.env}"
BACKUP_DIR="${BACKUP_DIR:-$HOME/Downloads}"
BACKUP_DIR="${BACKUP_DIR/#\~/$HOME}"
PROD_URL="${PROD_URL:-https://bsg-eckbauer.de/v2}"
THEME="${THEME:-eckbauer-modern}"
IMPORT_DIR=bsg-import          # on the server, relative to the SSH home

case "$MODE" in
  theme|full|auth) ;;
  *) echo "usage: nix run .#deploy-staging -- theme|full|auth" >&2; exit 1 ;;
esac
[ -d "$REPO_ROOT/themes/$THEME" ] || { echo "ERROR: themes/$THEME not found (run from the repo root)" >&2; exit 1; }

confirm() {
  read -r -p "$1 [y/N] " answer
  case "$answer" in [yY]*) ;; *) echo "Aborted."; exit 0 ;; esac
}

# ── one shared SSH connection ────────────────────────────────────────────────
CTL_DIR="$(mktemp -d)"
CTL="$CTL_DIR/ctl"
cleanup() {
  ssh -o ControlPath="$CTL" -O exit "$REMOTE" 2>/dev/null || true
  rm -rf "$CTL_DIR"
}
trap cleanup EXIT
echo "==> Connecting to $REMOTE..."
ssh -o ControlMaster=yes -o ControlPath="$CTL" -o ControlPersist=60m -fN "$REMOTE"

r()    { ssh -o ControlPath="$CTL" "$REMOTE" "$@"; }
push() { rsync -e "ssh -o ControlPath=$CTL" "$@"; }
rwp()  { r "php bin/wp-cli.phar --path=$REMOTE_DIR$(printf ' %q' "$@")"; }

r "test -f $REMOTE_DIR/wp-config.php" \
  || { echo "ERROR: $REMOTE_DIR/wp-config.php not found on $REMOTE" >&2; exit 1; }
r "mkdir -p bin $IMPORT_DIR"
push -t --chmod=u+rw "$WP_CLI_PHAR" "$REMOTE:bin/wp-cli.phar"

# ── HTTP basic auth for the whole site ───────────────────────────────────────
# The password file sits next to the WordPress directory, outside the web root.
HTPASSWD_SSH="$REMOTE_DIR/../.htpasswd-staging"
auth_configured() { r "grep -q '^# BEGIN staging auth' $REMOTE_DIR/.htaccess 2>/dev/null"; }
setup_auth() {
  echo "==> HTTP basic auth for $SITE_URL"
  local user pass pass2 hash
  read -r -p "    user: " user
  read -r -s -p "    password: " pass; echo
  read -r -s -p "    repeat: " pass2; echo
  [ -n "$user" ] && [ -n "$pass" ] && [ "$pass" = "$pass2" ] \
    || { echo "ERROR: empty user/password or passwords differ" >&2; exit 1; }
  hash="$(printf '%s\n' "$pass" | openssl passwd -apr1 -stdin)"
  printf '%s:%s\n' "$user" "$hash" | r "umask 022 && cat > $HTPASSWD_SSH"

  if ! auth_configured; then
    # Apache may see the files under another path than the SSH login does:
    # ask PHP on the web server where the WordPress directory really is.
    local probe="eb-path-$RANDOM$RANDOM.php" webdir
    r "cat > $REMOTE_DIR/$probe" <<<'<?php echo __DIR__;'
    webdir="$(curl -fsS "$SITE_URL/$probe" || true)"
    r "rm -f $REMOTE_DIR/$probe"
    case "$webdir" in
      /*) ;;
      *) echo "ERROR: could not determine the web server path (got: '$webdir')" >&2; exit 1 ;;
    esac
    r "cd $REMOTE_DIR && { cat - .htaccess 2>/dev/null > .htaccess.new; mv .htaccess.new .htaccess; }" <<EOF
# BEGIN staging auth
AuthType Basic
AuthName "BSG Eckbauer staging"
AuthUserFile ${webdir%/*}/.htpasswd-staging
Require valid-user
# END staging auth

EOF
  fi

  local anon authed
  anon="$(curl -s -o /dev/null -w '%{http_code}' "$SITE_URL/")"
  authed="$(printf 'user = "%s:%s"\n' "$user" "$pass" | curl -s -K - -o /dev/null -w '%{http_code}' "$SITE_URL/")"
  echo "    without login: HTTP $anon, with login: HTTP $authed"
  if [ "$anon" != 401 ] || [ "$authed" = 401 ] || [ "${authed:0:1}" = 5 ]; then
    echo "ERROR: basic auth does not work as expected; check $REMOTE_DIR/.htaccess" >&2
    exit 1
  fi
}

if [ "$MODE" = auth ]; then
  setup_auth
  exit 0
fi

THEME_SRC="$REPO_ROOT/themes/$THEME/"
THEME_DST="$REMOTE:$REMOTE_DIR/wp-content/themes/$THEME/"
RSYNC_THEME=(-rlt --delete --exclude='.*' '--chmod=Du=rwx,Dgo=rx,Fu=rw,Fgo=r')

# ── full: restore the newest production backup ───────────────────────────────
if [ "$MODE" = full ]; then
  cd "$BACKUP_DIR"
  shopt -s nullglob
  db_files=(backup_*-db.gz)
  shopt -u nullglob
  DB_GZ="${db_files[-1]:-}"
  [ -n "$DB_GZ" ] || { echo "ERROR: no backup_*-db.gz in $BACKUP_DIR" >&2; exit 1; }
  SET="${DB_GZ%-db.gz}"
  ARCHIVES=()
  for kind in themes plugins uploads; do
    [ -f "$SET-$kind.zip" ] || { echo "ERROR: $SET-$kind.zip missing" >&2; exit 1; }
    ARCHIVES+=("$SET-$kind.zip")
  done

  echo ""
  echo "    target   : $REMOTE:$REMOTE_DIR  ($SITE_URL)"
  echo "    database : $(r "grep -oE \"DB_(NAME|HOST)'[^)]*\" $REMOTE_DIR/wp-config.php" | tr -d "'" | tr '\n' ' ')"
  echo "    backup   : ${SET#backup_}"
  echo "    theme    : themes/$THEME from this repo"
  echo ""
  echo "WARNING: this replaces the staging site's database, plugins, themes and uploads."
  confirm "Continue?"

  # Lock the site before any production data arrives.
  auth_configured || setup_auth

  STAMP="$(date +%F-%H%M)"
  echo "==> [1/8] Saving the current staging DB to ~/$IMPORT_DIR/pre-import-$STAMP.sql.gz..."
  rwp db export "$IMPORT_DIR/pre-import-$STAMP.sql" --quiet
  r "gzip -f $IMPORT_DIR/pre-import-$STAMP.sql"

  echo "==> [2/8] Uploading backup archives (resumable)..."
  push -t --partial --info=progress2 "$DB_GZ" "${ARCHIVES[@]}" "$REMOTE:$IMPORT_DIR/"

  echo "==> [3/8] Unpacking themes, plugins and uploads..."
  for a in "${ARCHIVES[@]}"; do
    r "cd $REMOTE_DIR/wp-content && unzip -qo ~/$IMPORT_DIR/$a -x 'themes/$THEME/*'"
  done

  echo "==> [4/8] Importing database..."
  r "gunzip -c $IMPORT_DIR/$DB_GZ > $IMPORT_DIR/db.sql"
  rwp db import "$IMPORT_DIR/db.sql"
  r "rm -f $IMPORT_DIR/db.sql"
  # The backup's tables are wp_*, whatever prefix the hosting installer chose.
  rwp config set table_prefix wp_ --type=variable

  echo "==> [5/8] Rewriting URLs: $PROD_URL -> $SITE_URL..."
  for from in "$PROD_URL" "${PROD_URL/#https:/http:}"; do
    rwp search-replace "$from" "$SITE_URL" --all-tables-with-prefix \
      --report-changed-only --skip-plugins --skip-themes
  done

  echo "==> [6/8] Staging safety: no forced SSL, no backups to production storage, no indexing..."
  rwp plugin deactivate better-wp-security updraftplus --skip-plugins --skip-themes || true
  rwp option update blog_public 0 --skip-plugins --skip-themes
fi

# ── theme (both modes) ───────────────────────────────────────────────────────
if [ "$MODE" = theme ]; then
  echo "==> Changes to $THEME on the server:"
  push -n -i "${RSYNC_THEME[@]}" "$THEME_SRC" "$THEME_DST" | grep -v '^\.' || echo "    (none)"
  confirm "Sync?"
fi
echo "==> Syncing themes/$THEME..."
push "${RSYNC_THEME[@]}" "$THEME_SRC" "$THEME_DST"
rwp theme activate "$THEME" --skip-plugins

# The theme creates its Hauptmenü on the first wp-admin visit; do it now so
# visitors see the menu right away. Never overwrites an existing one.
rwp eval-file - --skip-plugins <<'PHP'
<?php
if ( eckbauer_modern_nav_post() ) {
	echo "Hauptmenü exists\n";
	return;
}
$id = wp_insert_post( [
	'post_type'    => 'wp_navigation',
	'post_name'    => ECKBAUER_MODERN_NAV_SLUG,
	'post_title'   => 'Hauptmenü',
	'post_status'  => 'publish',
	'post_content' => serialize_blocks( eckbauer_modern_menu_blocks( eckbauer_modern_menu_definition() ) ),
] );
echo "Hauptmenü created: $id\n";
PHP

if [ "$MODE" = full ]; then
  echo "==> [7/8] Permalinks..."
  # wp-cli cannot write Apache rules itself; add WordPress' standard block once.
  r "cd $REMOTE_DIR && { grep -q '# BEGIN WordPress' .htaccess 2>/dev/null || cat >> .htaccess; }" <<'HTACCESS'

# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
HTACCESS
  rwp rewrite flush --skip-plugins

  echo "==> [8/8] Removing uploaded archives..."
  r "rm -f $IMPORT_DIR/backup_*"
fi
# WP-Optimize (from the backup) serves finished pages from wp-content/cache:
# without clearing it, theme changes stay invisible until the cache expires.
echo "==> Clearing page and object cache..."
r "rm -rf $REMOTE_DIR/wp-content/cache/*"
rwp cache flush --skip-plugins

echo ""
echo "==> Done: $SITE_URL"
