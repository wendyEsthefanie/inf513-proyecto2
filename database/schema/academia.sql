-- Esquema compatible con correo. Solo estructura, sin datos ni credenciales.
-- Recuperacion aditiva de estructura. No contiene datos ni elimina tablas.

CREATE SCHEMA IF NOT EXISTS public;

CREATE OR REPLACE FUNCTION public.proteger_criterio_evaluado() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    IF (NEW.peso<>OLD.peso OR NEW.puntuacion_max<>OLD.puntuacion_max)
       AND EXISTS (SELECT 1 FROM public.evaluaciones WHERE criterio_id=OLD.id) THEN
        RAISE EXCEPTION 'Un criterio evaluado conserva peso y escala' USING ERRCODE='23514';
    END IF;
    RETURN NEW;
END $$;


SET default_tablespace = '';

SET default_table_access_method = heap;

CREATE TABLE IF NOT EXISTS public.asignaciones (
    id bigint NOT NULL,
    instructor_id bigint NOT NULL,
    grupo_id bigint NOT NULL,
    tarifa_hora numeric(12,2) NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.asignaciones_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asignaciones_id_secuencia OWNED BY public.asignaciones.id;

CREATE TABLE IF NOT EXISTS public.asistencias (
    id bigint NOT NULL,
    asignacion_id bigint NOT NULL,
    fecha date NOT NULL,
    entrada time(0) without time zone NOT NULL,
    salida time(0) without time zone NOT NULL,
    minutos integer NOT NULL,
    minutos_programados integer NOT NULL,
    cumple_horario boolean NOT NULL,
    observaciones text,
    liquidacion_id bigint,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.asistencias_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.asistencias_id_secuencia OWNED BY public.asistencias.id;

CREATE TABLE IF NOT EXISTS public.campanas (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    canal character varying(30) NOT NULL,
    inicio date NOT NULL,
    fin date NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.campanas_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.campanas_id_secuencia OWNED BY public.campanas.id;

CREATE TABLE IF NOT EXISTS public.convenios (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    institucion character varying(200) NOT NULL,
    inicio date NOT NULL,
    fin date NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.convenios_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.convenios_id_secuencia OWNED BY public.convenios.id;

CREATE TABLE IF NOT EXISTS public.criterios (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    peso numeric(8,2) NOT NULL,
    puntuacion_max numeric(8,2) NOT NULL,
    activo boolean NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.criterios_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.criterios_id_secuencia OWNED BY public.criterios.id;

CREATE TABLE IF NOT EXISTS public.cursos (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    descripcion text NOT NULL,
    costo numeric(12,2) NOT NULL,
    activo boolean NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.cursos_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.cursos_id_secuencia OWNED BY public.cursos.id;

CREATE TABLE IF NOT EXISTS public.estudiantes (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    correo_electronico character varying(150) NOT NULL,
    telefono character varying(30) NOT NULL,
    prospecto_id bigint,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.estudiantes_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.estudiantes_id_secuencia OWNED BY public.estudiantes.id;

CREATE TABLE IF NOT EXISTS public.evaluaciones (
    id bigint NOT NULL,
    asignacion_id bigint NOT NULL,
    criterio_id bigint NOT NULL,
    evaluador_id bigint NOT NULL,
    fecha date NOT NULL,
    puntuacion numeric(8,2) NOT NULL,
    observaciones text,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.evaluaciones_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.evaluaciones_id_secuencia OWNED BY public.evaluaciones.id;

CREATE TABLE IF NOT EXISTS public.grupos (
    id bigint NOT NULL,
    modulo_id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    inicio date NOT NULL,
    fin date NOT NULL,
    cupo integer NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.grupos_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.grupos_id_secuencia OWNED BY public.grupos.id;

CREATE TABLE IF NOT EXISTS public.historial (
    id bigint NOT NULL,
    usuario_id bigint NOT NULL,
    entidad character varying(40) NOT NULL,
    registro_id bigint NOT NULL,
    accion character varying(40) NOT NULL,
    antes json,
    despues json,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.historial_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.historial_id_secuencia OWNED BY public.historial.id;

CREATE TABLE IF NOT EXISTS public.horarios (
    id bigint NOT NULL,
    asignacion_id bigint NOT NULL,
    dia_semana integer NOT NULL,
    hora_inicio time(0) without time zone NOT NULL,
    hora_fin time(0) without time zone NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.horarios_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.horarios_id_secuencia OWNED BY public.horarios.id;

CREATE TABLE IF NOT EXISTS public.liquidaciones (
    id bigint NOT NULL,
    asignacion_id bigint NOT NULL,
    desde date NOT NULL,
    hasta date NOT NULL,
    horas numeric(10,2) NOT NULL,
    tarifa_hora numeric(12,2) NOT NULL,
    total numeric(14,2) NOT NULL,
    estado character varying(20) DEFAULT 'pendiente'::character varying NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.liquidaciones_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.liquidaciones_id_secuencia OWNED BY public.liquidaciones.id;

CREATE TABLE IF NOT EXISTS public.matriculas (
    id bigint NOT NULL,
    estudiante_id bigint NOT NULL,
    preinscripcion_id bigint NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.matriculas_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.matriculas_id_secuencia OWNED BY public.matriculas.id;

CREATE TABLE IF NOT EXISTS public.migraciones (
    id integer NOT NULL,
    migracion character varying(255) CONSTRAINT migraciones_migration_not_null NOT NULL,
    lote integer CONSTRAINT migraciones_batch_not_null NOT NULL
);

CREATE SEQUENCE IF NOT EXISTS public.migraciones_id_secuencia
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.migraciones_id_secuencia OWNED BY public.migraciones.id;

CREATE TABLE IF NOT EXISTS public.modulos (
    id bigint NOT NULL,
    curso_id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    horas integer NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.modulos_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.modulos_id_secuencia OWNED BY public.modulos.id;

CREATE TABLE IF NOT EXISTS public.oportunidades (
    id bigint NOT NULL,
    prospecto_id bigint NOT NULL,
    curso_id bigint NOT NULL,
    etapa character varying(20) NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.oportunidades_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.oportunidades_id_secuencia OWNED BY public.oportunidades.id;

CREATE TABLE IF NOT EXISTS public.pagos (
    pedido_id character varying(120) CONSTRAINT pagos_checkout_pedido_id_not_null NOT NULL,
    correo_electronico character varying(150) CONSTRAINT pagos_checkout_correo_not_null NOT NULL,
    monto numeric(12,2) CONSTRAINT pagos_checkout_monto_not_null NOT NULL,
    estado character varying(20) DEFAULT 'PENDIENTE'::character varying CONSTRAINT pagos_checkout_estado_not_null NOT NULL,
    confirmacion character varying(20) DEFAULT 'PENDIENTE'::character varying CONSTRAINT pagos_checkout_confirmacion_not_null NOT NULL,
    fecha_creacion timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP CONSTRAINT pagos_checkout_fecha_creacion_not_null NOT NULL,
    fecha_actualizacion timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP CONSTRAINT pagos_checkout_fecha_actualizacion_not_null NOT NULL,
    usuario_id bigint,
    estudiante_id bigint,
    matricula_id bigint,
    tramite_id bigint,
    pendiente_vinculacion boolean DEFAULT false NOT NULL,
    CONSTRAINT pagos_concepto_coherente CHECK (((pendiente_vinculacion AND (matricula_id IS NULL) AND (tramite_id IS NULL) AND (estudiante_id IS NULL)) OR ((NOT pendiente_vinculacion) AND (usuario_id IS NOT NULL) AND (estudiante_id IS NOT NULL) AND (num_nonnulls(matricula_id, tramite_id) = 1))))
);

CREATE TABLE IF NOT EXISTS public.personal (
    id bigint NOT NULL,
    usuario_id bigint NOT NULL,
    ci character varying(30) NOT NULL,
    especialidad character varying(200) NOT NULL,
    documentos text NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.personal_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.personal_id_secuencia OWNED BY public.personal.id;

CREATE TABLE IF NOT EXISTS public.preinscripciones (
    id bigint NOT NULL,
    prospecto_id bigint NOT NULL,
    grupo_id bigint NOT NULL,
    estado character varying(20) NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.preinscripciones_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.preinscripciones_id_secuencia OWNED BY public.preinscripciones.id;

CREATE TABLE IF NOT EXISTS public.prospectos (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    correo_electronico character varying(150) NOT NULL,
    telefono character varying(30) NOT NULL,
    canal character varying(30) NOT NULL,
    campana_id bigint,
    convenio_id bigint,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.prospectos_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.prospectos_id_secuencia OWNED BY public.prospectos.id;

CREATE TABLE IF NOT EXISTS public.seguimientos (
    id bigint NOT NULL,
    prospecto_id bigint NOT NULL,
    fecha date NOT NULL,
    descripcion text NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.seguimientos_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.seguimientos_id_secuencia OWNED BY public.seguimientos.id;

CREATE TABLE IF NOT EXISTS public.solicitudes_correo (
    clave character varying(64) NOT NULL,
    respuesta json NOT NULL,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone,
    usuario_id bigint,
    autoria_pendiente boolean DEFAULT false NOT NULL,
    CONSTRAINT solicitudes_autoria_coherente CHECK ((autoria_pendiente = (usuario_id IS NULL)))
);

CREATE TABLE IF NOT EXISTS public.tramites (
    id bigint NOT NULL,
    estudiante_id bigint NOT NULL,
    tipo character varying(30) NOT NULL,
    estado character varying(30) NOT NULL,
    requisitos text NOT NULL,
    observaciones text,
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.tramites_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.tramites_id_secuencia OWNED BY public.tramites.id;

CREATE TABLE IF NOT EXISTS public.usuarios (
    id bigint NOT NULL,
    nombre character varying(150) NOT NULL,
    correo_electronico character varying(150) NOT NULL,
    contrasena character varying(255) NOT NULL,
    rol character varying(20) NOT NULL,
    activo boolean DEFAULT true NOT NULL,
    token_recordatorio character varying(100),
    fecha_creacion timestamp(0) without time zone,
    fecha_actualizacion timestamp(0) without time zone
);

CREATE SEQUENCE IF NOT EXISTS public.usuarios_id_secuencia
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.usuarios_id_secuencia OWNED BY public.usuarios.id;

ALTER TABLE ONLY public.asignaciones ALTER COLUMN id SET DEFAULT nextval('public.asignaciones_id_secuencia'::regclass);

ALTER TABLE ONLY public.asistencias ALTER COLUMN id SET DEFAULT nextval('public.asistencias_id_secuencia'::regclass);

ALTER TABLE ONLY public.campanas ALTER COLUMN id SET DEFAULT nextval('public.campanas_id_secuencia'::regclass);

ALTER TABLE ONLY public.convenios ALTER COLUMN id SET DEFAULT nextval('public.convenios_id_secuencia'::regclass);

ALTER TABLE ONLY public.criterios ALTER COLUMN id SET DEFAULT nextval('public.criterios_id_secuencia'::regclass);

ALTER TABLE ONLY public.cursos ALTER COLUMN id SET DEFAULT nextval('public.cursos_id_secuencia'::regclass);

ALTER TABLE ONLY public.estudiantes ALTER COLUMN id SET DEFAULT nextval('public.estudiantes_id_secuencia'::regclass);

ALTER TABLE ONLY public.evaluaciones ALTER COLUMN id SET DEFAULT nextval('public.evaluaciones_id_secuencia'::regclass);

ALTER TABLE ONLY public.grupos ALTER COLUMN id SET DEFAULT nextval('public.grupos_id_secuencia'::regclass);

ALTER TABLE ONLY public.historial ALTER COLUMN id SET DEFAULT nextval('public.historial_id_secuencia'::regclass);

ALTER TABLE ONLY public.horarios ALTER COLUMN id SET DEFAULT nextval('public.horarios_id_secuencia'::regclass);

ALTER TABLE ONLY public.liquidaciones ALTER COLUMN id SET DEFAULT nextval('public.liquidaciones_id_secuencia'::regclass);

ALTER TABLE ONLY public.matriculas ALTER COLUMN id SET DEFAULT nextval('public.matriculas_id_secuencia'::regclass);

ALTER TABLE ONLY public.migraciones ALTER COLUMN id SET DEFAULT nextval('public.migraciones_id_secuencia'::regclass);

ALTER TABLE ONLY public.modulos ALTER COLUMN id SET DEFAULT nextval('public.modulos_id_secuencia'::regclass);

ALTER TABLE ONLY public.oportunidades ALTER COLUMN id SET DEFAULT nextval('public.oportunidades_id_secuencia'::regclass);

ALTER TABLE ONLY public.personal ALTER COLUMN id SET DEFAULT nextval('public.personal_id_secuencia'::regclass);

ALTER TABLE ONLY public.preinscripciones ALTER COLUMN id SET DEFAULT nextval('public.preinscripciones_id_secuencia'::regclass);

ALTER TABLE ONLY public.prospectos ALTER COLUMN id SET DEFAULT nextval('public.prospectos_id_secuencia'::regclass);

ALTER TABLE ONLY public.seguimientos ALTER COLUMN id SET DEFAULT nextval('public.seguimientos_id_secuencia'::regclass);

ALTER TABLE ONLY public.tramites ALTER COLUMN id SET DEFAULT nextval('public.tramites_id_secuencia'::regclass);

ALTER TABLE ONLY public.usuarios ALTER COLUMN id SET DEFAULT nextval('public.usuarios_id_secuencia'::regclass);

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asignaciones'::regclass AND conname='asignaciones_clave_primaria') THEN ALTER TABLE ONLY public.asignaciones
    ADD CONSTRAINT asignaciones_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asignaciones'::regclass AND conname='asignaciones_grupo_id_unico') THEN ALTER TABLE ONLY public.asignaciones
    ADD CONSTRAINT asignaciones_grupo_id_unico UNIQUE (grupo_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asistencias'::regclass AND conname='asistencias_asignacion_id_fecha_entrada_unico') THEN ALTER TABLE ONLY public.asistencias
    ADD CONSTRAINT asistencias_asignacion_id_fecha_entrada_unico UNIQUE (asignacion_id, fecha, entrada); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asistencias'::regclass AND conname='asistencias_clave_primaria') THEN ALTER TABLE ONLY public.asistencias
    ADD CONSTRAINT asistencias_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.campanas'::regclass AND conname='campanas_clave_primaria') THEN ALTER TABLE ONLY public.campanas
    ADD CONSTRAINT campanas_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.convenios'::regclass AND conname='convenios_clave_primaria') THEN ALTER TABLE ONLY public.convenios
    ADD CONSTRAINT convenios_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.criterios'::regclass AND conname='criterios_clave_primaria') THEN ALTER TABLE ONLY public.criterios
    ADD CONSTRAINT criterios_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.cursos'::regclass AND conname='cursos_clave_primaria') THEN ALTER TABLE ONLY public.cursos
    ADD CONSTRAINT cursos_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.estudiantes'::regclass AND conname='estudiantes_clave_primaria') THEN ALTER TABLE ONLY public.estudiantes
    ADD CONSTRAINT estudiantes_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.estudiantes'::regclass AND conname='estudiantes_correo_electronico_unico') THEN ALTER TABLE ONLY public.estudiantes
    ADD CONSTRAINT estudiantes_correo_electronico_unico UNIQUE (correo_electronico); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.estudiantes'::regclass AND conname='estudiantes_prospecto_id_unico') THEN ALTER TABLE ONLY public.estudiantes
    ADD CONSTRAINT estudiantes_prospecto_id_unico UNIQUE (prospecto_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.evaluaciones'::regclass AND conname='evaluaciones_asignacion_id_criterio_id_evaluador_id_fecha_unico') THEN ALTER TABLE ONLY public.evaluaciones
    ADD CONSTRAINT evaluaciones_asignacion_id_criterio_id_evaluador_id_fecha_unico UNIQUE (asignacion_id, criterio_id, evaluador_id, fecha); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.evaluaciones'::regclass AND conname='evaluaciones_clave_primaria') THEN ALTER TABLE ONLY public.evaluaciones
    ADD CONSTRAINT evaluaciones_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.grupos'::regclass AND conname='grupos_clave_primaria') THEN ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.historial'::regclass AND conname='historial_clave_primaria') THEN ALTER TABLE ONLY public.historial
    ADD CONSTRAINT historial_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.horarios'::regclass AND conname='horarios_clave_primaria') THEN ALTER TABLE ONLY public.horarios
    ADD CONSTRAINT horarios_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.liquidaciones'::regclass AND conname='liquidaciones_asignacion_id_desde_hasta_unico') THEN ALTER TABLE ONLY public.liquidaciones
    ADD CONSTRAINT liquidaciones_asignacion_id_desde_hasta_unico UNIQUE (asignacion_id, desde, hasta); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.liquidaciones'::regclass AND conname='liquidaciones_clave_primaria') THEN ALTER TABLE ONLY public.liquidaciones
    ADD CONSTRAINT liquidaciones_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.matriculas'::regclass AND conname='matriculas_clave_primaria') THEN ALTER TABLE ONLY public.matriculas
    ADD CONSTRAINT matriculas_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.matriculas'::regclass AND conname='matriculas_id_estudiante_unico') THEN ALTER TABLE ONLY public.matriculas
    ADD CONSTRAINT matriculas_id_estudiante_unico UNIQUE (id, estudiante_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.matriculas'::regclass AND conname='matriculas_preinscripcion_id_unico') THEN ALTER TABLE ONLY public.matriculas
    ADD CONSTRAINT matriculas_preinscripcion_id_unico UNIQUE (preinscripcion_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.migraciones'::regclass AND conname='migraciones_clave_primaria') THEN ALTER TABLE ONLY public.migraciones
    ADD CONSTRAINT migraciones_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.modulos'::regclass AND conname='modulos_clave_primaria') THEN ALTER TABLE ONLY public.modulos
    ADD CONSTRAINT modulos_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.oportunidades'::regclass AND conname='oportunidades_clave_primaria') THEN ALTER TABLE ONLY public.oportunidades
    ADD CONSTRAINT oportunidades_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.oportunidades'::regclass AND conname='oportunidades_prospecto_id_curso_id_unico') THEN ALTER TABLE ONLY public.oportunidades
    ADD CONSTRAINT oportunidades_prospecto_id_curso_id_unico UNIQUE (prospecto_id, curso_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.pagos'::regclass AND contype='p') THEN ALTER TABLE ONLY public.pagos
    ADD CONSTRAINT pagos_checkout_clave_primaria PRIMARY KEY (pedido_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.personal'::regclass AND conname='personal_ci_unico') THEN ALTER TABLE ONLY public.personal
    ADD CONSTRAINT personal_ci_unico UNIQUE (ci); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.personal'::regclass AND conname='personal_clave_primaria') THEN ALTER TABLE ONLY public.personal
    ADD CONSTRAINT personal_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.personal'::regclass AND conname='personal_usuario_id_unico') THEN ALTER TABLE ONLY public.personal
    ADD CONSTRAINT personal_usuario_id_unico UNIQUE (usuario_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.preinscripciones'::regclass AND conname='preinscripciones_clave_primaria') THEN ALTER TABLE ONLY public.preinscripciones
    ADD CONSTRAINT preinscripciones_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.preinscripciones'::regclass AND conname='preinscripciones_prospecto_id_grupo_id_unico') THEN ALTER TABLE ONLY public.preinscripciones
    ADD CONSTRAINT preinscripciones_prospecto_id_grupo_id_unico UNIQUE (prospecto_id, grupo_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.prospectos'::regclass AND conname='prospectos_clave_primaria') THEN ALTER TABLE ONLY public.prospectos
    ADD CONSTRAINT prospectos_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.prospectos'::regclass AND conname='prospectos_correo_electronico_unico') THEN ALTER TABLE ONLY public.prospectos
    ADD CONSTRAINT prospectos_correo_electronico_unico UNIQUE (correo_electronico); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.seguimientos'::regclass AND conname='seguimientos_clave_primaria') THEN ALTER TABLE ONLY public.seguimientos
    ADD CONSTRAINT seguimientos_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.solicitudes_correo'::regclass AND conname='solicitudes_correo_clave_primaria') THEN ALTER TABLE ONLY public.solicitudes_correo
    ADD CONSTRAINT solicitudes_correo_clave_primaria PRIMARY KEY (clave); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.tramites'::regclass AND conname='tramites_clave_primaria') THEN ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.tramites'::regclass AND conname='tramites_id_estudiante_unico') THEN ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_id_estudiante_unico UNIQUE (id, estudiante_id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.usuarios'::regclass AND conname='usuarios_clave_primaria') THEN ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_clave_primaria PRIMARY KEY (id); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.usuarios'::regclass AND conname='usuarios_correo_electronico_unico') THEN ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_correo_electronico_unico UNIQUE (correo_electronico); END IF; END $recuperar$;

CREATE INDEX IF NOT EXISTS pagos_estudiante ON public.pagos USING btree (estudiante_id);

CREATE INDEX IF NOT EXISTS pagos_matricula ON public.pagos USING btree (matricula_id);

CREATE INDEX IF NOT EXISTS pagos_tramite ON public.pagos USING btree (tramite_id);

CREATE INDEX IF NOT EXISTS pagos_usuario ON public.pagos USING btree (usuario_id);

CREATE INDEX IF NOT EXISTS solicitudes_correo_usuario ON public.solicitudes_correo USING btree (usuario_id);

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_trigger WHERE tgrelid='public.criterios'::regclass AND tgname='criterio_evaluado') THEN CREATE TRIGGER criterio_evaluado BEFORE UPDATE ON public.criterios FOR EACH ROW EXECUTE FUNCTION public.proteger_criterio_evaluado(); END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asignaciones'::regclass AND conname='asignaciones_grupo_id_clave_foranea') THEN ALTER TABLE ONLY public.asignaciones
    ADD CONSTRAINT asignaciones_grupo_id_clave_foranea FOREIGN KEY (grupo_id) REFERENCES public.grupos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asignaciones'::regclass AND conname='asignaciones_instructor_id_clave_foranea') THEN ALTER TABLE ONLY public.asignaciones
    ADD CONSTRAINT asignaciones_instructor_id_clave_foranea FOREIGN KEY (instructor_id) REFERENCES public.usuarios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asistencias'::regclass AND conname='asistencias_asignacion_id_clave_foranea') THEN ALTER TABLE ONLY public.asistencias
    ADD CONSTRAINT asistencias_asignacion_id_clave_foranea FOREIGN KEY (asignacion_id) REFERENCES public.asignaciones(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.asistencias'::regclass AND conname='asistencias_liquidacion_id_clave_foranea') THEN ALTER TABLE ONLY public.asistencias
    ADD CONSTRAINT asistencias_liquidacion_id_clave_foranea FOREIGN KEY (liquidacion_id) REFERENCES public.liquidaciones(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.estudiantes'::regclass AND conname='estudiantes_prospecto_id_clave_foranea') THEN ALTER TABLE ONLY public.estudiantes
    ADD CONSTRAINT estudiantes_prospecto_id_clave_foranea FOREIGN KEY (prospecto_id) REFERENCES public.prospectos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.evaluaciones'::regclass AND conname='evaluaciones_asignacion_id_clave_foranea') THEN ALTER TABLE ONLY public.evaluaciones
    ADD CONSTRAINT evaluaciones_asignacion_id_clave_foranea FOREIGN KEY (asignacion_id) REFERENCES public.asignaciones(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.evaluaciones'::regclass AND conname='evaluaciones_criterio_id_clave_foranea') THEN ALTER TABLE ONLY public.evaluaciones
    ADD CONSTRAINT evaluaciones_criterio_id_clave_foranea FOREIGN KEY (criterio_id) REFERENCES public.criterios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.evaluaciones'::regclass AND conname='evaluaciones_evaluador_id_clave_foranea') THEN ALTER TABLE ONLY public.evaluaciones
    ADD CONSTRAINT evaluaciones_evaluador_id_clave_foranea FOREIGN KEY (evaluador_id) REFERENCES public.usuarios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.grupos'::regclass AND conname='grupos_modulo_id_clave_foranea') THEN ALTER TABLE ONLY public.grupos
    ADD CONSTRAINT grupos_modulo_id_clave_foranea FOREIGN KEY (modulo_id) REFERENCES public.modulos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.historial'::regclass AND conname='historial_usuario_id_clave_foranea') THEN ALTER TABLE ONLY public.historial
    ADD CONSTRAINT historial_usuario_id_clave_foranea FOREIGN KEY (usuario_id) REFERENCES public.usuarios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.horarios'::regclass AND conname='horarios_asignacion_id_clave_foranea') THEN ALTER TABLE ONLY public.horarios
    ADD CONSTRAINT horarios_asignacion_id_clave_foranea FOREIGN KEY (asignacion_id) REFERENCES public.asignaciones(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.liquidaciones'::regclass AND conname='liquidaciones_asignacion_id_clave_foranea') THEN ALTER TABLE ONLY public.liquidaciones
    ADD CONSTRAINT liquidaciones_asignacion_id_clave_foranea FOREIGN KEY (asignacion_id) REFERENCES public.asignaciones(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.matriculas'::regclass AND conname='matriculas_estudiante_id_clave_foranea') THEN ALTER TABLE ONLY public.matriculas
    ADD CONSTRAINT matriculas_estudiante_id_clave_foranea FOREIGN KEY (estudiante_id) REFERENCES public.estudiantes(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.matriculas'::regclass AND conname='matriculas_preinscripcion_id_clave_foranea') THEN ALTER TABLE ONLY public.matriculas
    ADD CONSTRAINT matriculas_preinscripcion_id_clave_foranea FOREIGN KEY (preinscripcion_id) REFERENCES public.preinscripciones(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.modulos'::regclass AND conname='modulos_curso_id_clave_foranea') THEN ALTER TABLE ONLY public.modulos
    ADD CONSTRAINT modulos_curso_id_clave_foranea FOREIGN KEY (curso_id) REFERENCES public.cursos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.oportunidades'::regclass AND conname='oportunidades_curso_id_clave_foranea') THEN ALTER TABLE ONLY public.oportunidades
    ADD CONSTRAINT oportunidades_curso_id_clave_foranea FOREIGN KEY (curso_id) REFERENCES public.cursos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.oportunidades'::regclass AND conname='oportunidades_prospecto_id_clave_foranea') THEN ALTER TABLE ONLY public.oportunidades
    ADD CONSTRAINT oportunidades_prospecto_id_clave_foranea FOREIGN KEY (prospecto_id) REFERENCES public.prospectos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.pagos'::regclass AND conname='pagos_estudiante_id_fkey') THEN ALTER TABLE ONLY public.pagos
    ADD CONSTRAINT pagos_estudiante_id_fkey FOREIGN KEY (estudiante_id) REFERENCES public.estudiantes(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.pagos'::regclass AND conname='pagos_matricula_estudiante_relacion') THEN ALTER TABLE ONLY public.pagos
    ADD CONSTRAINT pagos_matricula_estudiante_relacion FOREIGN KEY (matricula_id, estudiante_id) REFERENCES public.matriculas(id, estudiante_id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.pagos'::regclass AND conname='pagos_tramite_estudiante_relacion') THEN ALTER TABLE ONLY public.pagos
    ADD CONSTRAINT pagos_tramite_estudiante_relacion FOREIGN KEY (tramite_id, estudiante_id) REFERENCES public.tramites(id, estudiante_id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.pagos'::regclass AND conname='pagos_usuario_id_fkey') THEN ALTER TABLE ONLY public.pagos
    ADD CONSTRAINT pagos_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES public.usuarios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.personal'::regclass AND conname='personal_usuario_id_clave_foranea') THEN ALTER TABLE ONLY public.personal
    ADD CONSTRAINT personal_usuario_id_clave_foranea FOREIGN KEY (usuario_id) REFERENCES public.usuarios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.preinscripciones'::regclass AND conname='preinscripciones_grupo_id_clave_foranea') THEN ALTER TABLE ONLY public.preinscripciones
    ADD CONSTRAINT preinscripciones_grupo_id_clave_foranea FOREIGN KEY (grupo_id) REFERENCES public.grupos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.preinscripciones'::regclass AND conname='preinscripciones_prospecto_id_clave_foranea') THEN ALTER TABLE ONLY public.preinscripciones
    ADD CONSTRAINT preinscripciones_prospecto_id_clave_foranea FOREIGN KEY (prospecto_id) REFERENCES public.prospectos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.prospectos'::regclass AND conname='prospectos_campana_id_clave_foranea') THEN ALTER TABLE ONLY public.prospectos
    ADD CONSTRAINT prospectos_campana_id_clave_foranea FOREIGN KEY (campana_id) REFERENCES public.campanas(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.prospectos'::regclass AND conname='prospectos_convenio_id_clave_foranea') THEN ALTER TABLE ONLY public.prospectos
    ADD CONSTRAINT prospectos_convenio_id_clave_foranea FOREIGN KEY (convenio_id) REFERENCES public.convenios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.seguimientos'::regclass AND conname='seguimientos_prospecto_id_clave_foranea') THEN ALTER TABLE ONLY public.seguimientos
    ADD CONSTRAINT seguimientos_prospecto_id_clave_foranea FOREIGN KEY (prospecto_id) REFERENCES public.prospectos(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.solicitudes_correo'::regclass AND conname='solicitudes_correo_usuario_id_fkey') THEN ALTER TABLE ONLY public.solicitudes_correo
    ADD CONSTRAINT solicitudes_correo_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES public.usuarios(id) ON DELETE RESTRICT; END IF; END $recuperar$;

DO $recuperar$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid='public.tramites'::regclass AND conname='tramites_estudiante_id_clave_foranea') THEN ALTER TABLE ONLY public.tramites
    ADD CONSTRAINT tramites_estudiante_id_clave_foranea FOREIGN KEY (estudiante_id) REFERENCES public.estudiantes(id) ON DELETE RESTRICT; END IF; END $recuperar$;

