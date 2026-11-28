-- phinx.php llama a CREATE DATABASE IF NOT EXISTS antes de abrir phinxlog.
-- El usuario de la app necesita ese privilegio global aunque la BD ya exista.
GRANT CREATE ON *.* TO 'mis_apuntes_user'@'%';
FLUSH PRIVILEGES;
