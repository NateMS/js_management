# Run by the mariadb image on the volume's first boot only: the suite's own
# database beside the development one, so `php artisan test` never truncates
# the data you were looking at. phpunit.xml pins its name.
#
# The image's entrypoint sources this file rather than running it, so no
# `set -e` here: it would carry into the entrypoint and abort the rest of the
# first boot. docker_process_sql is the entrypoint's own, signed in as root.
docker_process_sql --database=mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${MARIADB_DATABASE}_testing\`;
GRANT ALL PRIVILEGES ON \`${MARIADB_DATABASE}_testing\`.* TO '${MARIADB_USER}'@'%';
SQL
