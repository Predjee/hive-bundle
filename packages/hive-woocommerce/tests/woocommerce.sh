#!/bin/sh
# Starts an empty WooCommerce for the tests and prints what to set; `sh woocommerce.sh stop` removes it.
#
#   eval "$(sh packages/hive-woocommerce/tests/woocommerce.sh)"
#   vendor/bin/phpunit --group woocommerce
set -eu
PORT="${HIVE_WOO_PORT:-33080}"
DB="-e WORDPRESS_DB_HOST=hive-woo-db -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=root -e WORDPRESS_DB_NAME=wp"

wp() {
    # shellcheck disable=SC2086
    docker run --rm --user 33:33 --network hive-woo -v hive-woo-html:/var/www/html $DB -e HOME=/tmp wordpress:cli \
        php -d memory_limit=512M /usr/local/bin/wp "$@" >&2
}

if [ "${1:-}" = stop ]; then
    docker rm -f hive-woo hive-woo-db > /dev/null
    docker volume rm hive-woo-html > /dev/null
    docker network rm hive-woo > /dev/null
    exit 0
fi

docker network create hive-woo > /dev/null
docker run -d --name hive-woo-db --network hive-woo -e MARIADB_ROOT_PASSWORD=root -e MARIADB_DATABASE=wp \
    --health-cmd 'healthcheck.sh --connect --innodb_initialized' --health-interval 2s mariadb:10.11 > /dev/null
until [ "$(docker inspect -f '{{.State.Health.Status}}' hive-woo-db)" = healthy ]; do sleep 1; done
# shellcheck disable=SC2086
docker run -d --name hive-woo --network hive-woo -p "127.0.0.1:$PORT:80" -v hive-woo-html:/var/www/html $DB wordpress:latest > /dev/null
until docker exec hive-woo test -f /var/www/html/wp-config.php; do sleep 1; done

wp core install --url="http://127.0.0.1:$PORT" --title=Woo --admin_user=admin --admin_password=admin --admin_email=a@example.test --skip-email
wp rewrite structure '/%postname%/'
wp plugin install woocommerce --activate
wp option update woocommerce_currency EUR
KEY="ck_$(openssl rand -hex 20)"
SECRET="cs_$(openssl rand -hex 20)"
wp eval "global \$wpdb; \$wpdb->insert(\$wpdb->prefix . 'woocommerce_api_keys', ['user_id' => 1, 'description' => 'hive', 'permissions' => 'read_write', 'consumer_key' => wc_api_hash('$KEY'), 'consumer_secret' => '$SECRET', 'truncated_key' => substr('$KEY', -7)]);"

echo "export HIVE_TEST_WOO_URL=http://127.0.0.1:$PORT HIVE_TEST_WOO_KEY=$KEY HIVE_TEST_WOO_SECRET=$SECRET"
