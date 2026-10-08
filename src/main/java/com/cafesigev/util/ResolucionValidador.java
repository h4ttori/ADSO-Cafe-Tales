package com.cafesigev.util;

import java.time.LocalDate;
import java.util.LinkedHashMap;
import java.util.Map;

/** Validación de servidor de una resolución. El navegador valida también, pero aquí no se confía. */
public final class ResolucionValidador {

    public static final int MAX_NUMERO = 30;
    public static final int MAX_PREFIJO = 10;

    private ResolucionValidador() {
    }

    /**
     * Los números y fechas llegan ya convertidos; {@code null} significa que faltaban o no se pudieron leer.
     *
     * @return errores por campo ({@code vendedor}, {@code numero}, {@code prefijo}, {@code rangoDesde},
     *         {@code rangoHasta}, {@code fechaDesde}, {@code fechaHasta}); vacío si todo es válido
     */
    public static Map<String, String> validar(Integer vendedorId, String numero, String prefijo,
                                              Integer rangoDesde, Integer rangoHasta,
                                              LocalDate fechaDesde, LocalDate fechaHasta) {
        Map<String, String> errores = new LinkedHashMap<>();

        if (vendedorId == null) {
            errores.put("vendedor", "Selecciona el vendedor.");
        }

        if (numero == null || numero.isBlank()) {
            errores.put("numero", "El número de la resolución es obligatorio.");
        } else if (numero.length() > MAX_NUMERO) {
            errores.put("numero", "El número no puede pasar de " + MAX_NUMERO + " caracteres.");
        }

        if (prefijo == null || prefijo.isBlank()) {
            errores.put("prefijo", "El prefijo es obligatorio.");
        } else if (prefijo.length() > MAX_PREFIJO) {
            errores.put("prefijo", "El prefijo no puede pasar de " + MAX_PREFIJO + " caracteres.");
        }

        if (rangoDesde == null) {
            errores.put("rangoDesde", "El rango inicial es obligatorio.");
        } else if (rangoDesde < 1) {
            errores.put("rangoDesde", "El rango inicial debe ser mayor que cero.");
        }

        if (rangoHasta == null) {
            errores.put("rangoHasta", "El rango final es obligatorio.");
        } else if (rangoDesde != null && rangoHasta < rangoDesde) {
            errores.put("rangoHasta", "El rango final no puede ser menor que el inicial.");
        }

        if (fechaDesde == null) {
            errores.put("fechaDesde", "La fecha de inicio de la vigencia es obligatoria.");
        }
        if (fechaHasta == null) {
            errores.put("fechaHasta", "La fecha final de la vigencia es obligatoria.");
        } else if (fechaDesde != null && fechaHasta.isBefore(fechaDesde)) {
            errores.put("fechaHasta", "La fecha final no puede ser anterior a la inicial.");
        }
        return errores;
    }
}
