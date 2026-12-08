#!/bin/sh
# Creates the database used only by the test suite, next to the application database.
# Runs once, when the PostgreSQL volume is first created.
set -e

psql --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<SQL
CREATE DATABASE ${POSTGRES_DB}_testing OWNER $POSTGRES_USER;
SQL
