-- PRUEBA DEL MECANISMO DE VISTAS POR TIENDA (no toca ninguna tabla real; al final lo borra todo)
-- Pegar entero en phpMyAdmin > base fleca_prueba > pestaña SQL > Continuar.

DROP VIEW IF EXISTS zz_prueba_v;
DROP TABLE IF EXISTS zz_prueba_t;
DROP FUNCTION IF EXISTS zz_tienda_actual;

-- Tabla "de verdad": lleva la columna tienda en la clave
CREATE TABLE zz_prueba_t (
  tienda SMALLINT NOT NULL DEFAULT 0,
  doc INT NOT NULL,
  txt VARCHAR(20) NULL,
  PRIMARY KEY (tienda, doc)
) ENGINE=InnoDB;

-- La tienda de la conexión (la pondrá tpvweb al conectar: SET @tienda = 60)
CREATE FUNCTION zz_tienda_actual() RETURNS SMALLINT NOT DETERMINISTIC NO SQL RETURN @tienda;

-- Al guardar sin tienda, se pone la de la conexión (sin tienda en la conexión: error, no se guarda)
CREATE TRIGGER zz_prueba_t_bi BEFORE INSERT ON zz_prueba_t FOR EACH ROW
  SET NEW.tienda = IF(NEW.tienda = 0, @tienda, NEW.tienda);

-- La vista que usaría tpvweb: sin columna tienda y solo con las filas de la tienda de la conexión
CREATE VIEW zz_prueba_v AS SELECT doc, txt FROM zz_prueba_t WHERE tienda = zz_tienda_actual();

-- Tienda 60 guarda el documento 1; tienda 61 guarda también un documento 1
SET @tienda = 60; INSERT INTO zz_prueba_v (doc, txt) VALUES (1, 'de la 60');
SET @tienda = 61; INSERT INTO zz_prueba_v (doc, txt) VALUES (1, 'de la 61');
-- La 61 cambia "su" documento 1: no debe tocar el de la 60
UPDATE zz_prueba_v SET txt = 'cambiado 61' WHERE doc = 1;
-- La 61 borra todo lo que ve: no debe borrar nada de la 60
INSERT INTO zz_prueba_v (doc, txt) VALUES (2, 'borrar');
DELETE FROM zz_prueba_v WHERE doc = 2;

-- RESULTADO (lo esperado va en el nombre de cada columna)
SET @tienda = 60;
SELECT VERSION() AS version_mariadb,
       (SELECT COUNT(*) FROM zz_prueba_t)                          AS total_debe_ser_2,
       (SELECT COUNT(*) FROM zz_prueba_v)                          AS ve_la_60_debe_ser_1,
       (SELECT txt FROM zz_prueba_v WHERE doc = 1)                 AS la_60_debe_ver_de_la_60,
       (SELECT txt FROM zz_prueba_t WHERE tienda = 61 AND doc = 1) AS la_61_debe_ser_cambiado_61;

-- Limpieza
DROP VIEW zz_prueba_v;
DROP TABLE zz_prueba_t;
DROP FUNCTION zz_tienda_actual;
