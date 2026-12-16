#!/bin/bash

echo "Starting MariaDB service..."
sudo service mariadb start

echo "Starting Symfony Server..."
symfony server:start -d

echo "Project and database are now running."
