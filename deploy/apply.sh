#!/usr/bin/env bash
set -euo pipefail
umask 077
target=${1:?WordPress directory required}
revision=${2:?Revision required}
[[ "$revision" =~ ^[a-f0-9]{40}$ ]]
target=$(realpath "$target")
[[ "$target" == "$HOME/public_html" || "$target" == "$HOME/public_html/"* ]]
[[ -f "$target/wp-config.php" && -f "$target/wp-load.php" ]]
command -v wp >/dev/null
command -v rsync >/dev/null
command -v flock >/dev/null
exec 9>"$HOME/.hh-deploy.lock"
flock -w 120 9
wp --path="$target" core is-installed
source_dir=$(pwd)
backup="$HOME/hh-backups/$(date -u +%Y%m%dT%H%M%SZ)-$revision"
mkdir -p "$backup"
paths=(wp-content/plugins/hormone-harmonie wp-content/themes/hormone-harmonie)
for path in "${paths[@]}"; do
  [[ -d "$source_dir/$path" && -d "$target/$path" && ! -L "$target/$path" ]]
done
tar -czf "$backup/custom-code.tar.gz" -C "$target" "${paths[@]}"
rollback() {
  result=$?
  trap - EXIT
  if (( result != 0 )); then
    mkdir -p "$backup/restore"
    tar -xzf "$backup/custom-code.tar.gz" -C "$backup/restore"
    for path in "${paths[@]}"; do rsync -a --delete "$backup/restore/$path/" "$target/$path/"; done
    wp --path="$target" cache flush || true
    echo 'Deployment failed; previous custom code restored.' >&2
  fi
  wp --path="$target" maintenance-mode deactivate || true
  exit "$result"
}
wp --path="$target" maintenance-mode activate
trap rollback EXIT
for path in "${paths[@]}"; do
  rsync -a --delete "$source_dir/$path/" "$target/$path/"
done
wp --path="$target" cache flush
wp --path="$target" eval 'if (!function_exists("hh_product_fields") || !class_exists("WooCommerce")) { throw new Exception("Required application not loaded"); }'
printf '%s\n' "$revision" > "$HOME/.hh-deployed-revision"
echo "Custom code deployed: $revision"
