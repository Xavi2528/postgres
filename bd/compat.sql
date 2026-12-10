-- fleca360-postgres (10/12/2026): funcions de MariaDB que el programa fa servir i PostgreSQL no té.
-- Van a l'esquema public (la connexió treballa amb search_path = <base de l'empresa>, public), una sola vegada per base.
-- Les que són sintaxi i no funció (IFNULL, IF, INTERVAL 1 DAY, LIMIT a,b, ON DUPLICATE KEY, `noms`...) les tradueix tpvweb/inc/pg.php.
SET search_path TO public;

-- YEAR(), MONTH(), DAY()... de dates i de textos amb data
CREATE OR REPLACE FUNCTION year(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(year FROM d)::integer $f$;
CREATE OR REPLACE FUNCTION month(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(month FROM d)::integer $f$;
CREATE OR REPLACE FUNCTION day(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(day FROM d)::integer $f$;
CREATE OR REPLACE FUNCTION dayofmonth(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(day FROM d)::integer $f$;
CREATE OR REPLACE FUNCTION hour(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(hour FROM d)::integer $f$;
CREATE OR REPLACE FUNCTION minute(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(minute FROM d)::integer $f$;
CREATE OR REPLACE FUNCTION quarter(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(quarter FROM d)::integer $f$;
-- MySQL: DAYOFWEEK diumenge = 1 ... dissabte = 7 · WEEKDAY dilluns = 0 ... diumenge = 6 · WEEK com el mode 3 (ISO)
CREATE OR REPLACE FUNCTION dayofweek(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(dow FROM d)::integer + 1 $f$;
CREATE OR REPLACE FUNCTION weekday(d timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(isodow FROM d)::integer - 1 $f$;
CREATE OR REPLACE FUNCTION week(d timestamp, m integer DEFAULT 3) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(week FROM d)::integer $f$;
CREATE OR REPLACE FUNCTION yearweek(d timestamp, m integer DEFAULT 3) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT (extract(isoyear FROM d)::integer * 100 + extract(week FROM d)::integer) $f$;
CREATE OR REPLACE FUNCTION last_day(d timestamp) RETURNS date LANGUAGE sql IMMUTABLE AS $f$ SELECT (date_trunc('month', d) + interval '1 month - 1 day')::date $f$;
CREATE OR REPLACE FUNCTION datediff(a timestamp, b timestamp) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT (a::date - b::date) $f$;
CREATE OR REPLACE FUNCTION unix_timestamp() RETURNS bigint LANGUAGE sql STABLE AS $f$ SELECT extract(epoch FROM now())::bigint $f$;
CREATE OR REPLACE FUNCTION unix_timestamp(d timestamp) RETURNS bigint LANGUAGE sql STABLE AS $f$ SELECT extract(epoch FROM d AT TIME ZONE current_setting('TimeZone'))::bigint $f$;
CREATE OR REPLACE FUNCTION from_unixtime(n bigint) RETURNS timestamp LANGUAGE sql STABLE AS $f$ SELECT to_timestamp(n)::timestamp $f$;
CREATE OR REPLACE FUNCTION timestampdiff_s(a timestamp, b timestamp) RETURNS bigint LANGUAGE sql IMMUTABLE AS $f$ SELECT extract(epoch FROM (b - a))::bigint $f$;

-- Les mateixes amb data amb zona (NOW()) i amb text ('2026-12-10' o una columna VARCHAR amb data), com fa MySQL
DO $d$ DECLARE f text; BEGIN
  FOREACH f IN ARRAY ARRAY['year', 'month', 'day', 'dayofmonth', 'hour', 'minute', 'quarter', 'dayofweek', 'weekday', 'last_day'] LOOP
    EXECUTE format('CREATE OR REPLACE FUNCTION %I(d timestamptz) RETURNS %s LANGUAGE sql STABLE AS $x$ SELECT %I(d::timestamp) $x$', f, CASE WHEN f = 'last_day' THEN 'date' ELSE 'integer' END, f);
    EXECUTE format('CREATE OR REPLACE FUNCTION %I(d text) RETURNS %s LANGUAGE sql STABLE AS $x$ SELECT %I(NULLIF(d, '''')::timestamp) $x$', f, CASE WHEN f = 'last_day' THEN 'date' ELSE 'integer' END, f);
  END LOOP;
END $d$;
CREATE OR REPLACE FUNCTION datediff(a text, b text) RETURNS integer LANGUAGE sql STABLE AS $f$ SELECT datediff(a::timestamp, b::timestamp) $f$;
CREATE OR REPLACE FUNCTION datediff(a timestamptz, b timestamptz) RETURNS integer LANGUAGE sql STABLE AS $f$ SELECT datediff(a::timestamp, b::timestamp) $f$;

-- DATE_FORMAT(data, '%d/%m/%Y'): els codis que fa servir el programa
CREATE OR REPLACE FUNCTION date_format(d timestamp, f text) RETURNS text LANGUAGE plpgsql IMMUTABLE AS $f$
DECLARE r text := ''; i integer := 1; c text;
BEGIN
  IF d IS NULL THEN RETURN NULL; END IF;
  WHILE i <= length(f) LOOP
    c := substr(f, i, 1);
    IF c = '%' AND i < length(f) THEN
      i := i + 1; c := substr(f, i, 1);
      r := r || CASE c WHEN 'Y' THEN to_char(d, 'YYYY') WHEN 'y' THEN to_char(d, 'YY') WHEN 'm' THEN to_char(d, 'MM') WHEN 'c' THEN extract(month FROM d)::integer::text
        WHEN 'd' THEN to_char(d, 'DD') WHEN 'e' THEN extract(day FROM d)::integer::text WHEN 'H' THEN to_char(d, 'HH24') WHEN 'k' THEN extract(hour FROM d)::integer::text
        WHEN 'i' THEN to_char(d, 'MI') WHEN 's' THEN to_char(d, 'SS') WHEN 'S' THEN to_char(d, 'SS') WHEN 'T' THEN to_char(d, 'HH24:MI:SS')
        WHEN 'u' THEN to_char(d, 'IW') WHEN 'v' THEN to_char(d, 'IW') WHEN 'x' THEN to_char(d, 'IYYY') WHEN 'w' THEN extract(dow FROM d)::integer::text
        WHEN 'j' THEN to_char(d, 'DDD') WHEN '%' THEN '%' ELSE '%' || c END;
    ELSE
      r := r || c;
    END IF;
    i := i + 1;
  END LOOP;
  RETURN r;
END $f$;

CREATE OR REPLACE FUNCTION date_format(d timestamptz, f text) RETURNS text LANGUAGE sql STABLE AS $f$ SELECT date_format(d::timestamp, f) $f$;
CREATE OR REPLACE FUNCTION date_format(d text, f text) RETURNS text LANGUAGE sql STABLE AS $f$ SELECT date_format(NULLIF(d, '')::timestamp, f) $f$;

-- FIND_IN_SET('b', 'a,b,c') = 2 (0 si no hi és)
CREATE OR REPLACE FUNCTION find_in_set(x text, l text) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$
  SELECT COALESCE((SELECT o::integer FROM unnest(string_to_array(l, ',')) WITH ORDINALITY AS t(v, o) WHERE v = x LIMIT 1), 0) $f$;

-- CAST(x AS UNSIGNED / SIGNED): com MySQL, agafa el número del principi i, si no n'hi ha, 0 (PostgreSQL petaria)
CREATE OR REPLACE FUNCTION f360_int(x text) RETURNS bigint LANGUAGE sql IMMUTABLE AS $f$
  SELECT COALESCE(NULLIF(substring(btrim(x) FROM '^[+-]?[0-9]+'), '')::bigint, CASE WHEN x IS NULL THEN NULL ELSE 0 END) $f$;
CREATE OR REPLACE FUNCTION f360_int(x numeric) RETURNS bigint LANGUAGE sql IMMUTABLE AS $f$ SELECT trunc(x)::bigint $f$;
CREATE OR REPLACE FUNCTION f360_int(x double precision) RETURNS bigint LANGUAGE sql IMMUTABLE AS $f$ SELECT trunc(x)::bigint $f$;
CREATE OR REPLACE FUNCTION f360_int(x bigint) RETURNS bigint LANGUAGE sql IMMUTABLE AS $f$ SELECT x $f$;

-- FORMAT(n, 2) de MySQL: 1,234.56
-- (11/12/2026) amb ',' i '.' fixos: G i D depenen de l'idioma del servidor
CREATE OR REPLACE FUNCTION format(n numeric, d integer) RETURNS text LANGUAGE sql IMMUTABLE AS $f$
  SELECT CASE WHEN d > 0 THEN to_char(round(n, d), 'FM999,999,999,990.' || repeat('0', d)) ELSE to_char(round(n, 0), 'FM999,999,999,990') END $f$;
-- FORMAT(n, 2, 'de_DE'): 1.234,56 (el programa només fa servir de_DE i es_ES, que són iguals)
CREATE OR REPLACE FUNCTION format(n numeric, d integer, loc text) RETURNS text LANGUAGE sql IMMUTABLE AS $f$
  SELECT CASE WHEN loc ILIKE 'en%' OR loc IS NULL THEN format(n, d) ELSE translate(format(n, d), ',.', '.,') END $f$;

-- SUM(condició): a MySQL una condició és 0 o 1 i es pot sumar
CREATE OR REPLACE FUNCTION f360_sumb(s bigint, b boolean) RETURNS bigint LANGUAGE sql IMMUTABLE AS $f$ SELECT COALESCE(s, 0) + CASE WHEN b THEN 1 ELSE 0 END $f$;
CREATE OR REPLACE AGGREGATE sum(boolean) (SFUNC = f360_sumb, STYPE = bigint);

-- GET_LOCK / RELEASE_LOCK: bloqueig amb nom (1 = l'ha agafat, 0 = no). El temps d'espera no es fa: o ara o no.
CREATE OR REPLACE FUNCTION get_lock(n text, t integer) RETURNS integer LANGUAGE sql VOLATILE AS $f$ SELECT CASE WHEN pg_try_advisory_lock(hashtext(n)) THEN 1 ELSE 0 END $f$;
CREATE OR REPLACE FUNCTION release_lock(n text) RETURNS integer LANGUAGE sql VOLATILE AS $f$ SELECT CASE WHEN pg_advisory_unlock(hashtext(n)) THEN 1 ELSE 0 END $f$;

-- FROM_BASE64 / TO_BASE64
CREATE OR REPLACE FUNCTION from_base64(x text) RETURNS bytea LANGUAGE sql IMMUTABLE AS $f$ SELECT decode(x, 'base64') $f$;
CREATE OR REPLACE FUNCTION to_base64(x bytea) RETURNS text LANGUAGE sql IMMUTABLE AS $f$ SELECT replace(encode(x, 'base64'), E'\n', '') $f$;
CREATE OR REPLACE FUNCTION to_base64(x text) RETURNS text LANGUAGE sql IMMUTABLE AS $f$ SELECT replace(encode(convert_to(x, 'UTF8'), 'base64'), E'\n', '') $f$;

-- TIME_FORMAT(hora, '%H:%i')
CREATE OR REPLACE FUNCTION time_format(t time, f text) RETURNS text LANGUAGE sql IMMUTABLE AS $f$ SELECT date_format(('2000-01-01'::date + t)::timestamp, f) $f$;
CREATE OR REPLACE FUNCTION time_format(t interval, f text) RETURNS text LANGUAGE sql IMMUTABLE AS $f$ SELECT date_format(('2000-01-01'::date + t)::timestamp, f) $f$;

-- SUBSTRING_INDEX('a/b/c', '/', -1) = 'c' · ('a/b/c', '/', 2) = 'a/b'
CREATE OR REPLACE FUNCTION substring_index(s text, d text, n integer) RETURNS text LANGUAGE sql IMMUTABLE AS $f$
  SELECT CASE WHEN s IS NULL OR d IS NULL OR n IS NULL THEN NULL WHEN n = 0 OR d = '' THEN ''
              WHEN n > 0 THEN array_to_string((string_to_array(s, d))[1:n], d)
              ELSE array_to_string((string_to_array(s, d))[greatest(array_length(string_to_array(s, d), 1) + n + 1, 1):], d) END $f$;

-- @tienda / @any (SET fleca.tienda / fleca.any) també des de l'esquema de les botigues (gir001_tpv), que no és al search_path de gir001
CREATE OR REPLACE FUNCTION tienda_actual() RETURNS smallint LANGUAGE sql STABLE AS $f$ SELECT NULLIF(current_setting('fleca.tienda', true), '')::smallint $f$;
CREATE OR REPLACE FUNCTION any_actual() RETURNS smallint LANGUAGE sql STABLE AS $f$ SELECT NULLIF(current_setting('fleca.any', true), '')::smallint $f$;

-- FIELD(x, 'a', 'b', ...): la posició de x a la llista (0 si no hi és)
CREATE OR REPLACE FUNCTION field(x text, VARIADIC l text[]) RETURNS integer LANGUAGE sql IMMUTABLE AS $f$ SELECT COALESCE(array_position(l, x), 0) $f$;
