-- Compartida por correo y web. El prefijo web se conserva para no duplicar datos.
CREATE TABLE IF NOT EXISTS public.web_pago_metodos (
 pedido_id varchar(120) CONSTRAINT web_pago_metodos_clave_primaria PRIMARY KEY,
 metodo varchar(10) NOT NULL CONSTRAINT web_pago_metodos_metodo_valido CHECK(metodo IN ('qr','efectivo')),
 detalle varchar(150),
 confirmado_por bigint,
 fecha_confirmacion timestamp,
 CONSTRAINT web_pago_metodos_pedido_clave_foranea FOREIGN KEY(pedido_id) REFERENCES public.pagos(pedido_id) ON DELETE RESTRICT,
 CONSTRAINT web_pago_metodos_confirmador_clave_foranea FOREIGN KEY(confirmado_por) REFERENCES public.usuarios(id) ON DELETE RESTRICT
);
